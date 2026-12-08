<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Payment\CreatePaymentAction;
use App\DTOs\PaymentDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function summary(): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $base = Payment::query()->where('status', 'completed');
        $todayTotal = (int) (clone $base)->whereDate('payment_date', $today)->sum('amount_xof');
        $monthTotal = (int) (clone $base)->whereDate('payment_date', '>=', $monthStart)->whereDate('payment_date', '<=', $monthEnd)->sum('amount_xof');
        $count = (int) (clone $base)->count();

        return response()->json([
            'today_total_xof' => $todayTotal,
            'month_total_xof' => $monthTotal,
            'count' => $count,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);
        $payments = Payment::with(['invoice.customer:id,name,company_id', 'posSale:id,number,company_id', 'creator:id,name'])
            ->when($search = $request->input('search'), function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('invoice', fn ($iq) => $iq->where('number', 'like', "%{$search}%"))
                        ->orWhereHas('invoice.customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status = $request->input('status'), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('payment_date')
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return PaymentResource::collection($payments)->response();
    }

    public function store(PaymentRequest $request, CreatePaymentAction $action): JsonResponse
    {
        $this->authorize('create', Payment::class);
        $dto = PaymentDTO::fromArray($request->validated());
        $payment = $action->execute($dto);

        return response()->json(new PaymentResource($payment->load('invoice')), Response::HTTP_CREATED);
    }

    public function show(Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);
        $payment->load('invoice');

        return response()->json(new PaymentResource($payment), Response::HTTP_OK);
    }

    public function destroy(Payment $payment): JsonResponse
    {
        $this->authorize('delete', $payment);
        $payment->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
