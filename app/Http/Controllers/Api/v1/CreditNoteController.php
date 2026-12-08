<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Sales\CreateCreditNoteAction;
use App\Actions\Sales\UpdateCreditNoteAction;
use App\Actions\Sales\ValidateCreditNoteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreditNoteRequest;
use App\Http\Resources\CreditNoteResource;
use App\Models\CreditNote;
use App\Support\CreditNoteQuantities;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CreditNoteController extends Controller
{
    public function creditableQuantities(Request $request): JsonResponse
    {
        $customerId = (int) $request->input('customer_id');
        $invoiceId = $request->input('invoice_id') ? (int) $request->input('invoice_id') : null;

        if ($customerId <= 0) {
            return response()->json(['message' => 'customer_id is required.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $available = CreditNoteQuantities::available(
            TenantContext::getCompanyId(),
            $customerId,
            $invoiceId,
            $request->integer('exclude_credit_note_id') ?: null
        );

        return response()->json($available);
    }

    public function summary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CreditNote::class);
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $base = CreditNote::query()->where('status', '!=', 'draft');
        $monthTotal = (int) (clone $base)->whereDate('issue_date', '>=', $monthStart)->whereDate('issue_date', '<=', $monthEnd)->sum('total_xof');
        $refunded = (int) (clone $base)->where('status', 'refunded')->sum('total_xof');
        $outstanding = (int) (clone $base)->where('status', 'validated')->sum('total_xof');
        return response()->json(['month_total_xof' => $monthTotal, 'refunded_xof' => $refunded, 'outstanding_xof' => $outstanding]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CreditNote::class);
        $creditNotes = CreditNote::with(['customer:id,name,company_id', 'invoice:id,number,company_id,customer_id'])
            ->latest('issue_date')
            ->latest('id')
            ->when($search = $request->input('search'), function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('invoice', fn ($iq) => $iq->where('number', 'like', "%{$search}%"));
                });
            })
            ->when($status = $request->input('status'), fn ($q) => $q->where('status', $status))
            ->when($request->integer('customer_id'), fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->input('date_from'), fn ($q, $d) => $q->whereDate('issue_date', '>=', $d))
            ->when($request->input('date_to'), fn ($q, $d) => $q->whereDate('issue_date', '<=', $d))
            ->paginate(min($request->integer('per_page', 15), 100));

        return CreditNoteResource::collection($creditNotes)->response();
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $this->authorize('delete_credit_note');
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => ['integer', Rule::exists('credit_notes', 'id')->where('company_id', TenantContext::getCompanyId())],
        ]);
        $count = CreditNote::whereIn('id', $validated['ids'])->delete();

        return response()->json(['deleted' => $count], Response::HTTP_OK);
    }

    public function store(CreditNoteRequest $request, CreateCreditNoteAction $action): JsonResponse
    {
        $this->authorize('create', CreditNote::class);

        $creditNote = $action->execute($request->validated());

        return response()->json(new CreditNoteResource($creditNote->load('items', 'customer', 'invoice')), Response::HTTP_CREATED);
    }

    public function show(CreditNote $creditNote): JsonResponse
    {
        $this->authorize('view', $creditNote);

        return response()->json(new CreditNoteResource($creditNote->load('items', 'customer', 'invoice')));
    }

    public function update(CreditNoteRequest $request, CreditNote $creditNote, UpdateCreditNoteAction $action): JsonResponse
    {
        $this->authorize('update', $creditNote);
        $creditNote = $action->execute($creditNote, $request->validated());

        return response()->json(new CreditNoteResource($creditNote->load('items', 'customer', 'invoice')), Response::HTTP_OK);
    }

    public function validateCreditNote(Request $request, CreditNote $creditNote, ValidateCreditNoteAction $action): JsonResponse
    {
        $this->authorize('update', $creditNote);

        $request->validate([
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('company_id', TenantContext::getCompanyId())],
        ]);

        try {
            $cn = $action->execute($creditNote, $request->input('warehouse_id') ? (int) $request->input('warehouse_id') : null);

            return response()->json([
                'message' => 'Credit note validated.',
                'credit_note' => new CreditNoteResource($cn->load('items', 'customer', 'invoice')),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    public function destroy(CreditNote $creditNote): JsonResponse
    {
        $this->authorize('delete', $creditNote);
        $creditNote->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
