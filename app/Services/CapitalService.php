<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\PosSale;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CapitalService
{
    public function calculate(Company $company, ?string $from = null, ?string $to = null): array
    {
        $key = "capital.{$company->id}.v5." . md5(($from ?? '') . '|' . ($to ?? ''));
        return Cache::remember($key, 120, function () use ($company, $from, $to) {
            $breakdown = $this->breakdown($company->id, $from, $to);
            $initialCapital = (int) ($company->manual_capital ?? 0);
            $revenue = $breakdown['pos_sales_total'] + $breakdown['invoice_payments_total'];
            $outflows = $breakdown['expenses_total'] + $breakdown['supplier_payments_total'] + $breakdown['credit_notes_refunded_total'];
            $calculated = $initialCapital + $revenue - $outflows;
            $variation = $revenue - $outflows;

            return [
                'initial_capital' => $initialCapital,
                'revenue' => (int) $revenue,
                'outflows' => (int) $outflows,
                'variation' => (int) $variation,
                'calculated' => (int) $calculated,
                'is_manual' => $company->manual_capital !== null,
                'capital_updated_at' => $company->capital_updated_at?->toIso8601String(),
                'breakdown' => $breakdown,
                'as_of' => now()->toIso8601String(),
                'period' => ['from' => $from, 'to' => $to],
            ];
        });
    }

    private function breakdown(int $companyId, ?string $from = null, ?string $to = null): array
    {
        $paymentsQuery = DB::table('payments')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereNull('pos_sale_id');
        if ($from) $paymentsQuery->whereDate('payment_date', '>=', $from);
        if ($to) $paymentsQuery->whereDate('payment_date', '<=', $to);

        $invoicePayments = (int) (clone $paymentsQuery)->sum('amount_xof');
        $invoicePaymentsCount = (int) (clone $paymentsQuery)->count();

        $posQuery = PosSale::where('company_id', $companyId)->where('status', 'completed');
        if ($from) $posQuery->whereDate('created_at', '>=', $from);
        if ($to) $posQuery->whereDate('created_at', '<=', $to);
        $posSales = (int) (clone $posQuery)->sum('total_xof');
        $posCount = (int) (clone $posQuery)->count();

        $expensesQuery = Expense::where('company_id', $companyId);
        if ($from) $expensesQuery->whereDate('date', '>=', $from);
        if ($to) $expensesQuery->whereDate('date', '<=', $to);
        $expenses = (int) (clone $expensesQuery)->sum('amount');
        $expensesCount = (int) (clone $expensesQuery)->count();
        $recentExpenses = (clone $expensesQuery)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'description', 'category', 'amount', 'date'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'description' => $e->description,
                'category' => $e->category,
                'amount' => (int) $e->amount,
                'date' => $e->date?->toDateString(),
            ])->values()->all();

        // Actual cash out to suppliers = supplier payments recorded.
        $supplierPaymentsQuery = DB::table('supplier_payments')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at');
        if ($from) $supplierPaymentsQuery->whereDate('payment_date', '>=', $from);
        if ($to) $supplierPaymentsQuery->whereDate('payment_date', '<=', $to);
        $supplierPayments = (int) (clone $supplierPaymentsQuery)->sum('amount_xof');
        $supplierPaymentsCount = (int) (clone $supplierPaymentsQuery)->count();

        // Received purchase orders (for debt indicator, not cash-out).
        $purchasesQuery = PurchaseOrder::where('company_id', $companyId)->where('status', 'received');
        if ($from) $purchasesQuery->whereDate('order_date', '>=', $from);
        if ($to) $purchasesQuery->whereDate('order_date', '<=', $to);
        $purchasesReceived = (int) (clone $purchasesQuery)->sum('total_xof');

        $supplierDebts = max(0, $purchasesReceived - $supplierPayments);

        // Only refunded credit notes are actual cash out. Draft/validated are accounting adjustments.
        $cnRefundedQuery = CreditNote::where('company_id', $companyId)->where('status', 'refunded');
        if ($from) $cnRefundedQuery->whereDate('issue_date', '>=', $from);
        if ($to) $cnRefundedQuery->whereDate('issue_date', '<=', $to);
        $creditNotesRefunded = (int) (clone $cnRefundedQuery)->sum('total_xof');
        $creditNotesRefundedCount = (int) (clone $cnRefundedQuery)->count();

        // Validated (non-refunded) credit notes = customer credit / amount to refund or apply.
        $cnOutstandingQuery = CreditNote::where('company_id', $companyId)->where('status', 'validated');
        if ($from) $cnOutstandingQuery->whereDate('issue_date', '>=', $from);
        if ($to) $cnOutstandingQuery->whereDate('issue_date', '<=', $to);
        $customerCreditOutstanding = (int) (clone $cnOutstandingQuery)->sum('total_xof');
        $customerCreditOutstandingCount = (int) (clone $cnOutstandingQuery)->count();

        $receivables = (int) DB::table('invoices')
            ->where('company_id', $companyId)
            ->whereNotIn('status', ['cancelled', 'paid'])
            ->sum('balance_due_xof');

        $stockValue = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(cost_price_xof, purchase_price_xof, 0)), 0) as v')
            ->value('v');

        $methodRows = DB::table('payments')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->selectRaw("COALESCE(NULLIF(method, ''), 'unknown') as method, COALESCE(SUM(amount_xof), 0) as total, COUNT(*) as count")
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        $payment_methods = $methodRows->map(fn ($r) => [
            'method' => (string) $r->method,
            'total' => (int) $r->total,
            'count' => (int) $r->count,
        ])->values()->all();

        return [
            'invoice_payments_total' => $invoicePayments,
            'invoice_payments_count' => $invoicePaymentsCount,
            'pos_sales_total' => $posSales,
            'pos_sales_count' => $posCount,
            'expenses_total' => $expenses,
            'expenses_count' => $expensesCount,
            'recent_expenses' => $recentExpenses,
            // Cash out for purchases = actual supplier payments.
            'supplier_payments_total' => $supplierPayments,
            'supplier_payments_count' => $supplierPaymentsCount,
            // Backward-compatible aliases used by existing frontend.
            'purchases_received_total' => $supplierPayments,
            'purchases_received_count' => $supplierPaymentsCount,
            'supplier_debts_total' => $supplierDebts,
            'credit_notes_refunded_total' => $creditNotesRefunded,
            'credit_notes_refunded_count' => $creditNotesRefundedCount,
            'customer_credit_outstanding_xof' => $customerCreditOutstanding,
            'customer_credit_outstanding_count' => $customerCreditOutstandingCount,
            'receivables_total' => $receivables,
            'stock_value_total' => $stockValue,
            'payment_methods' => $payment_methods,
        ];
    }
}
