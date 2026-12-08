<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Invoice\CreateInvoiceAction;
use App\Actions\Invoice\UpdateInvoiceAction;
use App\Actions\Invoice\UpdateInvoiceStatusAction;
use App\DTOs\InvoiceDTO;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $perPage = min((int) $request->input('per_page', 15), 100);
        $query = Invoice::query()
            ->with('customer:id,company_id,name,email,phone')
            ->select([
                'id', 'uuid', 'number', 'customer_id', 'status',
                'issue_date', 'due_date',
                'subtotal_xof', 'tax_xof', 'discount_xof', 'discount_type',
                'total_xof', 'paid_xof', 'balance_due_xof',
                'created_at', 'updated_at',
            ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($customerId = $request->integer('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($status = $request->input('status')) {
            $statuses = array_values(array_filter(array_map('trim', explode(',', (string) $status))));
            if (! empty($statuses)) {
                $query->whereIn('status', $statuses);
            }
        }

        if ($from = $request->input('date_from')) {
            $query->whereDate('issue_date', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $query->whereDate('issue_date', '<=', $to);
        }

        $sortBy = $request->input('sort_by', 'issue_date');
        $sortOrder = strtolower((string) $request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortable = ['number', 'issue_date', 'due_date', 'total_xof', 'balance_due_xof', 'status', 'created_at'];
        if (! in_array($sortBy, $sortable, true)) {
            $sortBy = 'issue_date';
        }
        if ($sortBy === 'number') {
            $query->orderByRaw('CAST(number AS UNSIGNED) ' . $sortOrder)->orderBy('number', $sortOrder);
        } else {
            $query->orderBy($sortBy, $sortOrder)->orderByDesc('id');
        }

        if ($limit = $request->integer('limit')) {
            $limit = min($limit, 100);

            return response()->json(InvoiceResource::collection($query->limit($limit)->get()), Response::HTTP_OK);
        }

        return InvoiceResource::collection($query->paginate($perPage))->response();
    }

    public function summary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $base = Invoice::query()->where('status', '!=', InvoiceStatus::Cancelled->value);

        $totalInvoiced = (int) (clone $base)->sum('total_xof');
        $totalPaid = (int) (clone $base)->sum('paid_xof');
        $totalDue = (int) (clone $base)->sum('balance_due_xof');
        $overdueCount = (clone $base)->where('status', InvoiceStatus::Overdue->value)->count();
        $overdueAmount = (int) (clone $base)->where('status', InvoiceStatus::Overdue->value)->sum('balance_due_xof');

        return response()->json([
            'total_invoiced_xof' => $totalInvoiced,
            'total_paid_xof' => $totalPaid,
            'total_due_xof' => $totalDue,
            'overdue_count' => $overdueCount,
            'overdue_amount_xof' => $overdueAmount,
        ]);
    }

    public function store(InvoiceRequest $request, CreateInvoiceAction $action): JsonResponse
    {
        $this->authorize('create', Invoice::class);
        $dto = InvoiceDTO::fromArray($request->validated());
        $invoice = $action->execute($dto);
        $invoice->load(['customer', 'items']);

        return response()->json(new InvoiceResource($invoice), Response::HTTP_CREATED);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);
        $invoice->load(['customer', 'items.product.unit', 'payments' => fn ($q) => $q->latest('payment_date')->latest()]);

        return response()->json(new InvoiceResource($invoice), Response::HTTP_OK);
    }

    public function update(InvoiceRequest $request, Invoice $invoice, UpdateInvoiceAction $action): JsonResponse
    {
        $this->authorize('update', $invoice);
        $invoice = $action->execute($invoice, $request->validated());
        $invoice->load(['customer', 'items']);

        return response()->json(new InvoiceResource($invoice), Response::HTTP_OK);
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);

        if ($invoice->status !== InvoiceStatus::Draft->value) {
            return response()->json([
                'message' => 'Une facture émise ne peut pas être supprimée. Annulez-la ou créez un avoir.',
            ], Response::HTTP_CONFLICT);
        }

        $invoice->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Suppression groupée de factures (utilisee par le frontend).
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $this->authorize('delete_invoice');
        $validated = $request->validate(['ids' => 'required|array', 'ids.*' => ['integer', Rule::exists('invoices', 'id')->where('company_id', TenantContext::getCompanyId())]]);

        $invoices = Invoice::whereIn('id', $validated['ids'])->get();
        $deleted = 0;
        $blocked = 0;
        foreach ($invoices as $invoice) {
            if ($invoice->status === InvoiceStatus::Draft->value) {
                $invoice->delete();
                $deleted++;
            } else {
                $blocked++;
            }
        }

        return response()->json(['deleted' => $deleted, 'blocked' => $blocked], Response::HTTP_OK);
    }

    public function markAsSent(Invoice $invoice, UpdateInvoiceStatusAction $action): JsonResponse
    {
        $this->authorize('update', $invoice);
        $this->authorize('send_invoice');
        $invoice = $action->execute($invoice, InvoiceStatus::Sent);
        $invoice->load(['customer', 'items']);

        return response()->json(new InvoiceResource($invoice), Response::HTTP_OK);
    }

    public function markAsCancelled(Request $request, Invoice $invoice, UpdateInvoiceStatusAction $action): JsonResponse
    {
        $this->authorize('update', $invoice);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ((int) $invoice->paid_xof > 0 || $invoice->payments()->exists()) {
            return response()->json([
                'message' => 'Une facture avec des paiements ne peut pas être annulée directement. Créez un avoir.',
            ], Response::HTTP_CONFLICT);
        }

        if ($invoice->status === InvoiceStatus::Cancelled) {
            return response()->json([
                'message' => 'Cette facture est déjà annulée.',
            ], Response::HTTP_CONFLICT);
        }

        $metadata = is_array($invoice->metadata) ? $invoice->metadata : [];
        $metadata['cancellation'] = [
            'reason' => $validated['reason'],
            'cancelled_at' => now()->toIso8601String(),
            'cancelled_by' => $request->user()?->id,
        ];
        $invoice->metadata = $metadata;
        $invoice->save();

        $invoice = $action->execute($invoice, InvoiceStatus::Cancelled);
        $invoice->load(['customer', 'items.product.unit', 'payments' => fn ($q) => $q->latest('payment_date')->latest()]);

        return response()->json(new InvoiceResource($invoice), Response::HTTP_OK);
    }
}
