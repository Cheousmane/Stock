<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Product\CreateProductAction;
use App\DTOs\ProductDTO;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Expense;
use App\Models\Category;
use App\Models\InvoiceItem;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class ProductController
 * Handles CRUD for products within the active tenant.
 */
class ProductController extends Controller
{
    /**
     * List all products for the current tenant.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        $perPage = min((int) $request->input('per_page', 15), 100);
        $query = Product::with(['category', 'unit']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($isActive = $request->input('is_active')) {
            $query->where('is_active', $isActive === '1');
        }

        $sortBy = (string) $request->input('sort_by', 'name');
        $sortOrder = strtolower((string) $request->input('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'sku', 'price_xof', 'quantity', 'is_active', 'created_at'];

        if ($sortBy === 'category_name') {
            $query->orderBy(
                Category::select('name')->whereColumn('categories.id', 'products.category_id'),
                $sortOrder
            );
        } elseif (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('name');
        }

        $products = $query->paginate($perPage);

        return ProductResource::collection($products)->response();
    }

    /**
     * Store a new product.
     */
    public function store(ProductRequest $request, CreateProductAction $action): JsonResponse
    {
        $this->authorize('create', Product::class);
        $dto = ProductDTO::fromArray($request->validated());
        $product = $action->execute($dto);

        if ($request->hasFile('image')) {
            $product->update(['image' => $request->file('image')->store('products', 'public')]);
        }

        Cache::forget('dashboard.aggregates.v2.'.TenantContext::getCompanyId());

        return response()->json(new ProductResource($product->fresh()), Response::HTTP_CREATED);
    }

    /**
     * Show a specific product.
     */
    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);
        $product->load(['category', 'unit', 'stock.warehouse']);

        $movements = StockMovement::query()
            ->where('product_id', $product->id)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $supplierName = PurchaseOrderItem::query()
            ->where('product_id', $product->id)
            ->with('purchaseOrder.supplier')
            ->latest('id')
            ->first()
            ?->purchaseOrder
            ?->supplier
            ?->name;

        $since = now()->subDays(30);

        $invoiceSales = (int) InvoiceItem::query()
            ->where('product_id', $product->id)
            ->whereHas('invoice', fn ($query) => $query
                ->where('created_at', '>=', $since)
                ->where('status', '!=', 'cancelled'))
            ->sum('quantity');

        $posSales = (int) PosSaleItem::query()
            ->where('product_id', $product->id)
            ->whereHas('sale', fn ($query) => $query
                ->where('company_id', TenantContext::getCompanyId())
                ->where('created_at', '>=', $since)
                ->where('status', 'completed'))
            ->sum('quantity');

        $data = (new ProductResource($product))->resolve();
        $data['stocks'] = $product->stock->map(fn (WarehouseStock $stock) => [
            'id' => $stock->id,
            'warehouse_id' => $stock->warehouse_id,
            'warehouse_name' => $stock->warehouse?->name,
            'quantity' => $stock->quantity,
            'available_quantity' => $stock->available_quantity,
        ])->values();
        $data['stock_movements'] = StockMovementResource::collection($movements)->resolve();
        $data['supplier_name'] = $supplierName;
        $data['sales_last_30_days'] = $invoiceSales + $posSales;

        return response()->json(['data' => $data], Response::HTTP_OK);
    }

    /**
     * Update an existing product.
     * Si la quantite change, un mouvement de stock est automatiquement consigne.
     */
    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $oldQuantity = $product->quantity;
        $data = $request->validated();

        DB::transaction(function () use ($product, $data, $request, $oldQuantity) {
            $product->update($data);

            // Si la quantite a change, creer un mouvement de stock d'ajustement
            $newQuantity = isset($data['quantity']) ? (int) $data['quantity'] : $oldQuantity;
            if ($newQuantity !== $oldQuantity) {
                $this->recordStockAdjustment($product, $oldQuantity, $newQuantity);
            }

            if ($request->hasFile('image')) {
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
                $product->update(['image' => $request->file('image')->store('products', 'public')]);
            }
        });

        Cache::forget('dashboard.aggregates.v2.'.TenantContext::getCompanyId());

        return response()->json(new ProductResource($product->fresh()), Response::HTTP_OK);
    }

    /**
     * Enregistre un mouvement de stock lors d'un changement de quantite manuelle.
     */
    private function recordStockAdjustment(Product $product, int $oldQty, int $newQty): void
    {
        $companyId = TenantContext::getCompanyId();
        $difference = $newQty - $oldQty;
        $type = $difference > 0 ? StockMovementType::In : StockMovementType::Out;
        $absQty = abs($difference);

        // Recupere ou cree l'entrepot par defaut
        $warehouse = Warehouse::where('company_id', $companyId)
            ->orderBy('id')
            ->firstOrCreate([
                'company_id' => $companyId,
                'code' => 'PRINCIPAL',
            ], [
                'name' => 'Entrepôt principal',
                'is_active' => true,
            ]);

        // Met a jour le stock dans l'entrepot
        $stock = WarehouseStock::firstOrCreate([
            'company_id' => $companyId,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
        ], [
            'quantity' => 0,
            'reserved_quantity' => 0,
            'available_quantity' => 0,
        ]);

        $beforeQty = $stock->quantity;
        $stock->quantity += $difference;
        $stock->available_quantity = max(0, $stock->available_quantity + $difference);
        $stock->save();

        $unitCost = $product->purchase_price_xof ?? $product->cost_price_xof ?? 0;

        StockMovement::create([
            'company_id' => $companyId,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'type' => $type,
            'quantity' => $absQty,
            'before_quantity' => $beforeQty,
            'after_quantity' => $stock->quantity,
            'unit_cost' => $type === StockMovementType::In ? $unitCost : null,
            'total_cost' => $type === StockMovementType::In ? $absQty * $unitCost : null,
            'reason' => 'Ajustement manuel de quantite',
            'reference_type' => Product::class,
            'reference_id' => $product->id,
            'created_by' => auth()->id(),
        ]);

        if ($difference > 0) {
            Expense::create([
                'company_id' => $companyId,
                'description' => 'Ajustement stock : '.$product->name.' (+'.$absQty.')',
                'category' => 'stock',
                'amount' => $absQty * $unitCost,
                'date' => now(),
                'created_by' => auth()->id(),
            ]);
        }
    }

    /**
     * Delete a product (soft delete), or archive it when it is already used
     * in commercial documents so the history stays intact.
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        if ($this->isProductInUse($product)) {
            $product->update(['is_active' => false]);

            return response()->json(['archived' => true], Response::HTTP_OK);
        }

        $product->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Suppression groupée de produits (utilisee par le frontend).
     * Les produits déjà utilisés sont désactivés au lieu d'être supprimés.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $this->authorize('delete_product');
        $validated = $request->validate(['ids' => 'required|array', 'ids.*' => ['integer', Rule::exists('products', 'id')->where('company_id', TenantContext::getCompanyId())]]);

        $deleted = 0;
        $archived = 0;

        foreach (Product::whereIn('id', $validated['ids'])->get() as $product) {
            if ($this->isProductInUse($product)) {
                $product->update(['is_active' => false]);
                $archived++;
            } else {
                $product->delete();
                $deleted++;
            }
        }

        return response()->json(['deleted' => $deleted, 'archived' => $archived], Response::HTTP_OK);
    }

    /**
     * Mise à jour groupée (statut, catégorie) depuis la barre d'actions.
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => ['integer', Rule::exists('products', 'id')->where('company_id', TenantContext::getCompanyId())],
            'is_active' => ['sometimes', 'boolean'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')->where('company_id', TenantContext::getCompanyId())],
        ]);

        $products = Product::whereIn('id', $validated['ids'])->get();

        foreach ($products as $product) {
            $this->authorize('update', $product);
        }

        $data = [];
        if (array_key_exists('is_active', $validated)) {
            $data['is_active'] = (bool) $validated['is_active'];
        }
        if (array_key_exists('category_id', $validated)) {
            $data['category_id'] = $validated['category_id'];
        }

        if ($data === []) {
            return response()->json(['message' => 'Aucune modification fournie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        Product::whereIn('id', $products->pluck('id'))->update($data);

        return response()->json(['updated' => $products->count()], Response::HTTP_OK);
    }

    /**
     * Un produit est considéré comme utilisé dès qu'il apparaît dans un
     * document commercial (facture, devis, vente POS, etc.).
     */
    private function isProductInUse(Product $product): bool
    {
        foreach ([
            'invoice_items',
            'quote_items',
            'delivery_note_items',
            'credit_note_items',
            'purchase_order_items',
            'pos_sale_items',
        ] as $table) {
            if (DB::table($table)->where('product_id', $product->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dupliquer un produit avec un nouveau SKU unique.
     * Le stock initial est egalement duplique dans WarehouseStock et StockMovement.
     * On exclut l'uuid pour eviter un conflit de contrainte unique.
     */
    public function duplicate(Product $product): JsonResponse
    {
        $this->authorize('create', Product::class);

        $newProduct = DB::transaction(function () use ($product) {
            $copy = $product->replicate(['uuid', 'created_at', 'updated_at']);
            $copy->name = $product->name.' (copie)';
            $copy->sku = $product->sku.'-COPY-'.strtoupper(Str::random(4));
            // L'uuid sera automatiquement regenere par le hook creating du modele
            $copy->push();

            // Duplique le stock si le produit original a une quantite
            $originalQty = $product->quantity ?? 0;
            if ($originalQty > 0) {
                $this->recordStockAdjustment($copy, 0, $originalQty);
            }

            return $copy;
        });

        return response()->json(new ProductResource($newProduct->fresh()), Response::HTTP_CREATED);
    }
}
