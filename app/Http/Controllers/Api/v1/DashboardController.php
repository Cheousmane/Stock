<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\StockMovement;
use App\Services\CapitalService;
use App\Support\DashboardCache;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('view_dashboard');
        $companyId = TenantContext::getCompanyId();
        $company = TenantContext::get();
        if (!$companyId || !$company) {
            return response()->json(['message' => 'Contexte société introuvable.'], 422);
        }
        $period = $this->normalizePeriod($request->string('period', '30d')->toString());

        $cacheKey = DashboardCache::key($companyId, $period);
        $data = Cache::remember($cacheKey, DashboardCache::TTL, function () use ($companyId, $company, $period) {
            $capitalService = app(CapitalService::class);
            $capital = $capitalService->calculate($company);

            [$start, $prevStart, $prevEnd, $months] = $this->periodBounds($period);

            $driver = DB::connection()->getDriverName();
            $monthExpr = $driver === 'sqlite'
                ? "strftime('%Y-%m', issue_date)"
                : "DATE_FORMAT(issue_date, '%Y-%m')";

            // CA par mois (12 mois glissants pour le graphique principal)
            $sixMonthsAgo = now()->subMonths(11)->startOfMonth();
            $invoiceRevenueByMonth = Invoice::query()
                ->where('status', InvoiceStatus::Paid->value)
                ->where('issue_date', '>=', $sixMonthsAgo)
                ->select(
                    DB::raw("{$monthExpr} as month"),
                    DB::raw('SUM(total_xof) as revenue')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get()
                ->pluck('revenue', 'month')
                ->map(fn ($v) => (int) $v);

            $posMonthExpr = $driver === 'sqlite'
                ? "strftime('%Y-%m', created_at)"
                : "DATE_FORMAT(created_at, '%Y-%m')";
            $posRevenueByMonth = DB::table('pos_sales')
                ->where('company_id', $companyId)
                ->where('status', 'completed')
                ->where('created_at', '>=', $sixMonthsAgo)
                ->select(DB::raw("{$posMonthExpr} as month"), DB::raw('SUM(total_xof) as revenue'))
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('revenue', 'month')
                ->map(fn ($v) => (int) $v);

            $monthsIndex = collect($invoiceRevenueByMonth->keys())
                ->merge($posRevenueByMonth->keys())
                ->unique()
                ->sort()
                ->values();

            $revenueByMonth = $monthsIndex->map(fn ($month) => [
                'month' => $month,
                'revenue' => (int) ($invoiceRevenueByMonth[$month] ?? 0) + (int) ($posRevenueByMonth[$month] ?? 0),
            ])->values();

            // Série achats/dépenses par mois (graphe Ventes vs Achats)
            $expenseMonthExpr = $driver === 'sqlite'
                ? "strftime('%Y-%m', date)"
                : "DATE_FORMAT(date, '%Y-%m')";
            $purchasesByMonth = DB::table('expenses')
                ->where('company_id', $companyId)
                ->where('date', '>=', $sixMonthsAgo)
                ->select(DB::raw("{$expenseMonthExpr} as month"), DB::raw('SUM(amount) as amount'))
                ->groupBy('month')->orderBy('month')->pluck('amount', 'month');

            $chartMonths = $monthsIndex
                ->merge($purchasesByMonth->keys())
                ->unique()
                ->sort()
                ->values();

            $chart = $chartMonths->map(fn ($month) => [
                'month' => $month,
                'sales' => (int) ($invoiceRevenueByMonth[$month] ?? 0) + (int) ($posRevenueByMonth[$month] ?? 0),
                'purchases' => (int) ($purchasesByMonth[$month] ?? 0),
            ])->values();

            $topProducts = DB::table('invoice_items')
                ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                ->join('products', 'invoice_items.product_id', '=', 'products.id')
                ->where('invoices.company_id', $companyId)
                ->where('invoices.status', InvoiceStatus::Paid->value)
                ->select(
                    'products.name',
                    DB::raw('SUM(invoice_items.quantity) as total_quantity'),
                    DB::raw('SUM(invoice_items.total_xof) as total_revenue')
                )
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('total_revenue')
                ->limit(5)
                ->get()
                ->map(fn ($row) => [
                    'name' => $row->name,
                    'total_quantity' => (int) $row->total_quantity,
                    'total_revenue' => (int) $row->total_revenue,
                ]);

            $recentInvoices = Invoice::query()
                ->with('customer:id,name')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn ($inv) => [
                    'id' => $inv->id,
                    'number' => $inv->number,
                    'customer' => $inv->customer ? ['name' => $inv->customer->name] : null,
                    'total_xof' => (int) $inv->total_xof,
                    'status' => $inv->status instanceof InvoiceStatus ? $inv->status->value : $inv->status,
                    'issue_date' => $inv->issue_date?->toDateString(),
                    'due_date' => $inv->due_date?->toDateString(),
                ]);

            $recentPayments = DB::table('payments')
                ->where('company_id', $companyId)
                ->where('created_at', '>=', $start)
                ->count();
            $recentPaymentsPrev = DB::table('payments')
                ->where('company_id', $companyId)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->count();

            $totalExpenses = (int) DB::table('expenses')
                ->where('company_id', $companyId)
                ->where('date', '>=', $start)
                ->sum('amount');
            $totalExpensesPrev = (int) DB::table('expenses')
                ->where('company_id', $companyId)
                ->whereBetween('date', [$prevStart, $prevEnd])
                ->sum('amount');

            $invoiceRevenue = (int) Invoice::query()
                ->where('status', InvoiceStatus::Paid->value)
                ->where('issue_date', '>=', $start)
                ->sum('total_xof');
            $invoiceRevenuePrev = (int) Invoice::query()
                ->where('status', InvoiceStatus::Paid->value)
                ->whereBetween('issue_date', [$prevStart, $prevEnd])
                ->sum('total_xof');

            $posRevenue = (int) DB::table('pos_sales')
                ->where('company_id', $companyId)
                ->where('status', 'completed')
                ->where('created_at', '>=', $start)
                ->sum('total_xof');
            $posRevenuePrev = (int) DB::table('pos_sales')
                ->where('company_id', $companyId)
                ->where('status', 'completed')
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->sum('total_xof');

            $totalRevenue = $invoiceRevenue + $posRevenue;
            $totalRevenuePrev = $invoiceRevenuePrev + $posRevenuePrev;

            $totalInvoices = (int) Invoice::query()->where('created_at', '>=', $start)->count();
            $totalInvoicesPrev = (int) Invoice::query()->whereBetween('created_at', [$prevStart, $prevEnd])->count();

            $outstanding = (int) Invoice::query()
                ->whereIn('status', [InvoiceStatus::Sent->value, InvoiceStatus::Overdue->value, InvoiceStatus::Partial->value])
                ->sum('balance_due_xof');
            $outstandingPrev = (int) Invoice::query()
                ->whereIn('status', [InvoiceStatus::Sent->value, InvoiceStatus::Overdue->value, InvoiceStatus::Partial->value])
                ->whereBetween('issue_date', [$prevStart, $prevEnd])
                ->sum('balance_due_xof');

            $lowStockProducts = (int) DB::table('products')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereColumn('quantity', '<=', 'min_stock')
                ->count();

            // Sparklines (7 derniers jours) pour les KPI
            $sparklines = $this->buildSparklines($companyId);

            // Activités récentes (mouvements, factures, paiements)
            $activities = $this->recentActivities($companyId);

            return [
                'period' => $period,
                'total_revenue_xof' => $totalRevenue,
                'outstanding' => $outstanding,
                'recent_payments' => $recentPayments,
                'total_expenses' => $totalExpenses,
                'total_invoices' => $totalInvoices,
                'total_customers' => (int) DB::table('customers')->where('company_id', $companyId)->whereNull('deleted_at')->count(),
                'total_products' => (int) DB::table('products')->where('company_id', $companyId)->whereNull('deleted_at')->count(),
                'credit_notes_amount' => (int) DB::table('credit_notes')->where('company_id', $companyId)->sum('total_xof'),
                'low_stock_products' => $lowStockProducts,
                'revenue_by_month' => $revenueByMonth,
                'chart' => $chart,
                'top_products' => $topProducts,
                'recent_invoices' => $recentInvoices,
                'sparklines' => $sparklines,
                'deltas' => [
                    'revenue' => $this->delta($totalRevenue, $totalRevenuePrev),
                    'invoices' => $this->delta($totalInvoices, $totalInvoicesPrev),
                    'outstanding' => $this->delta($outstanding, $outstandingPrev),
                    'payments' => $this->delta($recentPayments, $recentPaymentsPrev),
                    'expenses' => $this->delta($totalExpenses, $totalExpensesPrev),
                ],
                'activities' => $activities,
                'capital' => $capital,
                'stock_health' => [
                    'total_products' => (int) DB::table('products')->where('company_id', $companyId)->whereNull('deleted_at')->count(),
                    'low_stock_count' => $lowStockProducts,
                    'out_of_stock_count' => (int) DB::table('products')->where('company_id', $companyId)->whereNull('deleted_at')->where('quantity', '<=', 0)->count(),
                    'total_stock_value_xof' => (int) DB::table('products')->where('company_id', $companyId)->whereNull('deleted_at')->selectRaw('COALESCE(SUM(quantity * COALESCE(cost_price_xof, purchase_price_xof, 0)), 0) as v')->value('v'),
                    'total_retail_value_xof' => (int) DB::table('products')->where('company_id', $companyId)->whereNull('deleted_at')->selectRaw('COALESCE(SUM(quantity * COALESCE(price_xof, 0)), 0) as v')->value('v'),
                    'warehouses_count' => (int) DB::table('warehouses')->where('company_id', $companyId)->whereNull('deleted_at')->count(),
                    'pending_transfers' => (int) DB::table('stock_transfers')->where('company_id', $companyId)->where('status', 'pending')->count(),
                ],
            ];
        });

        return response()->json($data);
    }

    /** Normalise la période demandée. */
    private function normalizePeriod(string $period): string
    {
        return in_array($period, ['30d', '90d', '12m'], true) ? $period : '30d';
    }

    /** Calcule bornes période courante et précédente. */
    private function periodBounds(string $period): array
    {
        $now = now();
        if ($period === '12m') {
            $start = $now->copy()->subMonths(12)->startOfDay();
            $prevStart = $now->copy()->subMonths(24)->startOfDay();
            $prevEnd = $start->copy()->subSecond();

            return [$start, $prevStart, $prevEnd, 12];
        }
        $days = $period === '90d' ? 90 : 30;
        $start = $now->copy()->subDays($days)->startOfDay();
        $prevStart = $now->copy()->subDays($days * 2)->startOfDay();
        $prevEnd = $start->copy()->subSecond();

        return [$start, $prevStart, $prevEnd, $days];
    }

    /** Delta en % entre courant et précédent. */
    private function delta(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    /** Sparklines 7 points (7 derniers jours) pour les KPI. */
    private function buildSparklines(int $companyId): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $rev = Invoice::query()
            ->where('status', InvoiceStatus::Paid->value)
            ->where('issue_date', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(issue_date) as d, SUM(total_xof) as v')
            ->groupBy('d')->pluck('v', 'd');
        $posRev = DB::table('pos_sales')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, SUM(total_xof) as v')
            ->groupBy('d')->pluck('v', 'd');
        $inv = Invoice::query()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as v')
            ->groupBy('d')->pluck('v', 'd');
        $pay = DB::table('payments')
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as v')
            ->groupBy('d')->pluck('v', 'd');
        $out = Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent->value, InvoiceStatus::Overdue->value, InvoiceStatus::Partial->value])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as d, SUM(balance_due_xof) as v')
            ->groupBy('d')->pluck('v', 'd');

        $map = fn ($col) => $days->map(fn ($d) => (int) ($col[$d] ?? 0))->values()->all();
        $mapSum = fn ($a, $b) => $days->map(fn ($d) => (int) ($a[$d] ?? 0) + (int) ($b[$d] ?? 0))->values()->all();

        return [
            'revenue' => $mapSum($rev, $posRev),
            'invoices' => $map($inv),
            'payments' => $map($pay),
            'outstanding' => $map($out),
        ];
    }

    /** Activités récentes pour le panneau dashboard. */
    private function recentActivities(int $companyId): array
    {
        $items = collect();

        $invoices = Invoice::query()->with('customer:id,name')->orderByDesc('created_at')->limit(8)->get();
        foreach ($invoices as $inv) {
            $items->push([
                'id' => 'inv-'.$inv->id,
                'type' => 'invoice',
                'title' => 'Facture '.$inv->number,
                'subtitle' => ($inv->customer?->name ?? 'Client').' · '.number_format((int) $inv->total_xof, 0, ',', ' ').' FCFA',
                'time' => $inv->created_at?->diffForHumans(),
                'date' => $inv->created_at?->toDateString(),
                'color' => '#4A6FD4',
            ]);
        }

        $payments = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->leftJoin('customers', 'invoices.customer_id', '=', 'customers.id')
            ->where('payments.company_id', $companyId)
            ->orderByDesc('payments.created_at')->limit(8)
            ->get(['payments.id', 'payments.amount_xof', 'payments.created_at', 'invoices.number', 'customers.name as customer_name']);
        foreach ($payments as $p) {
            $items->push([
                'id' => 'pay-'.$p->id,
                'type' => 'payment',
                'title' => 'Paiement reçu',
                'subtitle' => ($p->customer_name ?? 'Client').' · '.number_format((int) $p->amount_xof, 0, ',', ' ').' FCFA · '.$p->number,
                'time' => Carbon::parse($p->created_at)->diffForHumans(),
                'date' => Carbon::parse($p->created_at)->toDateString(),
                'color' => '#22a06b',
            ]);
        }

        $posSales = DB::table('pos_sales')
            ->leftJoin('customers', 'pos_sales.customer_id', '=', 'customers.id')
            ->where('pos_sales.company_id', $companyId)
            ->where('pos_sales.status', 'completed')
            ->orderByDesc('pos_sales.created_at')
            ->limit(8)
            ->get(['pos_sales.id', 'pos_sales.receipt_number', 'pos_sales.total_xof', 'pos_sales.created_at', 'customers.name as customer_name']);
        foreach ($posSales as $sale) {
            $items->push([
                'id' => 'pos-'.$sale->id,
                'type' => 'sale',
                'title' => 'Vente POS '.($sale->receipt_number ?? ''),
                'subtitle' => ($sale->customer_name ?? 'Comptoir').' · '.number_format((int) $sale->total_xof, 0, ',', ' ').' FCFA',
                'time' => Carbon::parse($sale->created_at)->diffForHumans(),
                'date' => Carbon::parse($sale->created_at)->toDateString(),
                'color' => '#4A6FD4',
            ]);
        }

        $moves = StockMovement::query()->where('company_id', $companyId)->with('product:id,name')->orderByDesc('created_at')->limit(8)->get();
        foreach ($moves as $m) {
            $items->push([
                'id' => 'stk-'.$m->id,
                'type' => 'stock',
                'title' => ($m->type === 'in' ? 'Entrée stock' : 'Sortie stock').' · '.($m->product?->name ?? 'Produit'),
                'subtitle' => 'Qté: '.$m->quantity,
                'time' => $m->created_at?->diffForHumans(),
                'date' => $m->created_at?->toDateString(),
                'color' => '#F4A9B8',
            ]);
        }

        return $items->sortByDesc('date')->values()->take(15)->all();
    }

    public function capital(): JsonResponse
    {
        $this->authorize('view_capital');
        $company = TenantContext::get();
        $capital = app(CapitalService::class)->calculate($company);

        return response()->json($capital);
    }

    public function stockHealth(): JsonResponse
    {
        $this->authorize('view_dashboard');
        $companyId = TenantContext::getCompanyId();
        if (!$companyId) {
            return response()->json(['message' => 'Contexte société introuvable.'], 422);
        }

        $lowStockCount = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereColumn('quantity', '<=', 'min_stock')
            ->count();

        $totalProducts = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->count();

        $outOfStock = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('quantity', '<=', 0)
            ->count();

        $totalStockValue = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(quantity * cost_price_xof), 0) as total')
            ->value('total');

        $totalRetailValue = (int) DB::table('products')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(quantity * price_xof), 0) as total')
            ->value('total');

        $warehousesCount = (int) DB::table('warehouses')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->count();

        $recentMovements = StockMovement::with('product:id,name,sku')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'product' => $m->product?->name,
                'sku' => $m->product?->sku,
                'type' => $m->type,
                'quantity' => $m->quantity,
                'reason' => $m->reason,
                'created_at' => $m->created_at?->toISOString(),
            ]);

        $pendingTransfers = (int) DB::table('stock_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $stockByWarehouse = DB::table('warehouse_stocks')
            ->join('warehouses', 'warehouse_stocks.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'warehouse_stocks.product_id', '=', 'products.id')
            ->where('warehouses.company_id', $companyId)
            ->whereNull('warehouses.deleted_at')
            ->whereNull('products.deleted_at')
            ->select(
                'warehouses.id',
                'warehouses.name',
                DB::raw('COUNT(DISTINCT warehouse_stocks.product_id) as products_count'),
                DB::raw('COALESCE(SUM(warehouse_stocks.quantity), 0) as total_units'),
                DB::raw('COALESCE(SUM(warehouse_stocks.quantity * products.cost_price_xof), 0) as stock_value_xof')
            )
            ->groupBy('warehouses.id', 'warehouses.name')
            ->get()
            ->map(fn ($w) => [
                'id' => $w->id,
                'name' => $w->name,
                'products_count' => (int) $w->products_count,
                'total_units' => (int) $w->total_units,
                'stock_value_xof' => (int) $w->stock_value_xof,
            ]);

        return response()->json([
            'total_products' => $totalProducts,
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStock,
            'total_stock_value_xof' => $totalStockValue,
            'total_retail_value_xof' => $totalRetailValue,
            'warehouses_count' => $warehousesCount,
            'pending_transfers' => $pendingTransfers,
            'recent_movements' => $recentMovements,
            'stock_by_warehouse' => $stockByWarehouse,
        ]);
    }
}
