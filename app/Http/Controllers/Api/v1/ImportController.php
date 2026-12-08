<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôleur d'import CSV/XLSX.
 *
 * Permet d'importer des produits et des clients en masse dans le tenant courant.
 * Les lignes valides sont créées ou mises à jour ; les erreurs sont retournées ligne par ligne.
 */
class ImportController extends Controller
{
    /**
     * Importe des produits depuis un fichier CSV/XLSX.
     * Upsert par SKU dans l'entreprise courante.
     */
    public function importProducts(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $rows = $this->readRows($request->file('file'));
        $companyId = TenantContext::getCompanyId();

        $created = 0;
        $updated = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $payload = $this->normalizeProductRow($row, $companyId);

                if ($payload['name'] === '' || $payload['sku'] === '') {
                    $errors[] = ['line' => $line, 'message' => 'Nom et SKU requis.'];

                    continue;
                }

                $validator = Validator::make($payload, [
                    'name' => ['required', 'string', 'max:255'],
                    'sku' => ['required', 'string', 'max:100'],
                    'price_xof' => ['nullable', 'integer', 'min:0'],
                    'purchase_price_xof' => ['nullable', 'integer', 'min:0'],
                    'wholesale_price_xof' => ['nullable', 'integer', 'min:0'],
                    'quantity' => ['nullable', 'integer', 'min:0'],
                    'min_stock' => ['nullable', 'integer', 'min:0'],
                    'barcode' => ['nullable', 'string', 'max:100'],
                    'description' => ['nullable', 'string'],
                    'category_id' => ['nullable', 'integer', 'exists:categories,id'],
                    'is_active' => ['nullable', 'boolean'],
                ]);

                if ($validator->fails()) {
                    $errors[] = ['line' => $line, 'message' => $validator->errors()->first()];

                    continue;
                }

                $existing = Product::query()
                    ->where('company_id', $companyId)
                    ->where('sku', $payload['sku'])
                    ->first();

                // Les valeurs absentes du fichier ne doivent pas écraser les données existantes
                // (ni violer les contraintes NOT NULL lors d'une création).
                $data = collect($payload)
                    ->except(['sku'])
                    ->reject(fn ($value) => $value === null)
                    ->all();
                $data['sku'] = $payload['sku'];

                if ($existing) {
                    $existing->fill($data);
                    $existing->save();
                    $updated++;
                } else {
                    Product::create($data + ['price' => 0, 'price_xof' => 0, 'quantity' => 0, 'min_stock' => 0, 'is_active' => true]);
                    $created++;
                }
            }

            if (count($errors) > 50) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Trop d’erreurs d’import. Corrigez le fichier et réessayez.',
                    'errors' => array_slice($errors, 0, 50),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json([
            'message' => 'Import produits terminé.',
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ]);
    }

    /**
     * Importe des clients depuis un fichier CSV/XLSX.
     * Upsert par email puis téléphone dans l'entreprise courante.
     */
    public function importCustomers(Request $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $rows = $this->readRows($request->file('file'));
        $companyId = TenantContext::getCompanyId();

        $created = 0;
        $updated = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $payload = $this->normalizeCustomerRow($row);

                if ($payload['name'] === '') {
                    $errors[] = ['line' => $line, 'message' => 'Nom requis.'];

                    continue;
                }

                $validator = Validator::make($payload, [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'phone' => ['nullable', 'string', 'max:50'],
                    'address' => ['nullable', 'string', 'max:255'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'country' => ['nullable', 'string', 'max:100'],
                    'tax_number' => ['nullable', 'string', 'max:100'],
                    'notes' => ['nullable', 'string'],
                ]);

                if ($validator->fails()) {
                    $errors[] = ['line' => $line, 'message' => $validator->errors()->first()];

                    continue;
                }

                $existing = null;
                if (! empty($payload['email'])) {
                    $existing = Customer::query()
                        ->where('company_id', $companyId)
                        ->where('email', $payload['email'])
                        ->first();
                }
                if (! $existing && ! empty($payload['phone'])) {
                    $existing = Customer::query()
                        ->where('company_id', $companyId)
                        ->where('phone', $payload['phone'])
                        ->first();
                }

                if ($existing) {
                    $existing->fill($payload);
                    $existing->save();
                    $updated++;
                } else {
                    Customer::create($payload);
                    $created++;
                }
            }

            if (count($errors) > 50) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Trop d’erreurs d’import. Corrigez le fichier et réessayez.',
                    'errors' => array_slice($errors, 0, 50),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return response()->json([
            'message' => 'Import clients terminé.',
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function readRows($file): array
    {
        $import = new class implements ToArray, WithHeadingRow
        {
            public function array(array $array): array
            {
                return $array;
            }
        };

        $sheets = Excel::toArray($import, $file);
        $rows = $sheets[0] ?? [];

        return collect($rows)
            ->map(fn ($row) => collect((array) $row)
                ->map(fn ($value) => is_string($value) ? trim($value) : $value)
                ->all())
            ->filter(fn ($row) => collect($row)->some(fn ($value) => $value !== null && $value !== ''))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function normalizeProductRow(array $row, ?int $companyId): array
    {
        $row = $this->normalizeKeys($row);
        $categoryId = $this->resolveCategoryId($row['category'] ?? $row['category_name'] ?? $row['category_id'] ?? null, $companyId);

        $price = $this->nullableInt($row['price_xof'] ?? $row['price_(xof)'] ?? $row['price'] ?? $row['prix'] ?? null);
        $isActive = $row['is_active'] ?? $row['status'] ?? $row['actif'] ?? null;

        return [
            'name' => (string) ($row['name'] ?? $row['nom'] ?? ''),
            'sku' => (string) ($row['sku'] ?? $row['reference'] ?? ''),
            'price' => $price,
            'price_xof' => $price,
            'purchase_price_xof' => $this->nullableInt($row['purchase_price_xof'] ?? $row['purchase_price'] ?? $row['prix_achat'] ?? null),
            'wholesale_price_xof' => $this->nullableInt($row['wholesale_price_xof'] ?? $row['wholesale_price'] ?? null),
            'quantity' => $this->nullableInt($row['quantity'] ?? $row['stock'] ?? $row['quantite'] ?? null),
            'min_stock' => $this->nullableInt($row['min_stock'] ?? $row['stock_min'] ?? null),
            'barcode' => $this->nullableString($row['barcode'] ?? $row['code_barre'] ?? null),
            'description' => $this->nullableString($row['description'] ?? null),
            'category_id' => $categoryId,
            'is_active' => $isActive === null || $isActive === '' ? null : $this->toBool($isActive),
        ];
    }

    /** @return array<string, mixed> */
    private function normalizeCustomerRow(array $row): array
    {
        $row = $this->normalizeKeys($row);

        return [
            'name' => (string) ($row['name'] ?? $row['nom'] ?? ''),
            'email' => $this->nullableString($row['email'] ?? null),
            'phone' => $this->nullableString($row['phone'] ?? $row['telephone'] ?? $row['tel'] ?? null),
            'address' => $this->nullableString($row['address'] ?? $row['adresse'] ?? null),
            'city' => $this->nullableString($row['city'] ?? $row['ville'] ?? null),
            'country' => $this->nullableString($row['country'] ?? $row['pays'] ?? null),
            'tax_number' => $this->nullableString($row['tax_number'] ?? $row['nif'] ?? $row['ifu'] ?? null),
            'notes' => $this->nullableString($row['notes'] ?? null),
        ];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function normalizeKeys(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            $k = is_string($key) ? str_replace("\u{FEFF}", '', strtolower(trim($key))) : $key;
            $k = is_string($k) ? str_replace([' ', '-'], '_', $k) : $k;
            $normalized[$k] = is_string($value) ? trim($value) : $value;
        }

        return $normalized;
    }

    private function resolveCategoryId(mixed $value, ?int $companyId): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $id = (int) $value;
            $exists = Category::query()->where('company_id', $companyId)->whereKey($id)->exists();

            return $exists ? $id : null;
        }
        $name = trim((string) $value);
        if ($name === '') {
            return null;
        }

        return Category::query()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');
    }

    private function toInt(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        $clean = preg_replace('/[^\d\-]/', '', (string) $value);

        return (int) ($clean ?? 0);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->toInt($value);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $str = strtolower(trim((string) $value));

        return in_array($str, ['1', 'true', 'yes', 'oui', 'actif', 'active'], true);
    }
}
