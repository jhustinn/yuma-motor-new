<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $period = $request->string('period')->toString() ?: 'month';
        $customerType = $request->string('customer_type')->toString() ?: 'all';
        $categoryId = $request->integer('category_id');
        $selectedDate = $request->string('selected_date')->toString() ?: now()->toDateString();
        $selectedMonth = $request->string('selected_month')->toString() ?: now()->format('Y-m');
        $selectedYear = $request->string('selected_year')->toString() ?: now()->format('Y');

        [$dateFrom, $dateTo] = match ($period) {
            'daily', 'today' => [$selectedDate, $selectedDate],
            'weekly', 'week' => [
                Carbon::parse($selectedDate)->startOfWeek()->toDateString(),
                Carbon::parse($selectedDate)->endOfWeek()->toDateString(),
            ],
            'year' => ["{$selectedYear}-01-01", "{$selectedYear}-12-31"],
            'all' => ['2020-01-01', now()->toDateString()],
            'custom' => [
                $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString(),
                $request->string('date_to')->toString() ?: now()->toDateString(),
            ],
            default => [
                Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->toDateString(),
                Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth()->toDateString(),
            ],
        };

        $posSummary = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $soSummary = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->where('status', '!=', 'cancelled')
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $totalRevenue = (float) ($posSummary->revenue ?? 0) + (float) ($soSummary->revenue ?? 0);
        $totalOrders = (int) ($posSummary->count ?? 0) + (int) ($soSummary->count ?? 0);

        $posHpp = (float) DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('transactions.customer_type', $customerType))
            ->selectRaw('COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as total_hpp')
            ->value('total_hpp');

        $grossProfit = $totalRevenue - $posHpp;
        $profitMargin = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;

        // Period comparison for selected period
        $fromCarbon = Carbon::parse($dateFrom);
        $toCarbon = Carbon::parse($dateTo);
        $daysDiff = max(1, $fromCarbon->diffInDays($toCarbon) + 1);
        $prevFrom = $fromCarbon->copy()->subDays($daysDiff)->toDateString();
        $prevTo = $fromCarbon->copy()->subDay()->toDateString();

        $prevRevenue = $this->sumRevenueBetween($prevFrom, $prevTo, $customerType);
        $changePercent = $prevRevenue > 0
            ? round((($totalRevenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : ($totalRevenue > 0 ? 100.0 : 0.0);

        // 4 Period Comparison cards (Harian, Mingguan, Bulanan, Tahunan)
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->endOfWeek()->toDateString();
        $prevWeekStart = now()->subWeek()->startOfWeek()->toDateString();
        $prevWeekEnd = now()->subWeek()->endOfWeek()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $prevMonthStart = now()->subMonth()->startOfMonth()->toDateString();
        $prevMonthEnd = now()->subMonth()->endOfMonth()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();
        $yearEnd = now()->endOfYear()->toDateString();
        $prevYearStart = now()->subYear()->startOfYear()->toDateString();
        $prevYearEnd = now()->subYear()->endOfYear()->toDateString();

        $periodComparison = [
            $this->buildComparison('daily', 'Harian', 'Hari ini vs Kemarin', $today, $today, $yesterday, $yesterday),
            $this->buildComparison('weekly', 'Mingguan', 'Minggu ini vs Minggu lalu', $weekStart, $weekEnd, $prevWeekStart, $prevWeekEnd),
            $this->buildComparison('monthly', 'Bulanan', 'Bulan ini vs Bulan lalu', $monthStart, $monthEnd, $prevMonthStart, $prevMonthEnd),
            $this->buildComparison('yearly', 'Tahunan', 'Tahun ini vs Tahun lalu', $yearStart, $yearEnd, $prevYearStart, $prevYearEnd),
        ];

        // Charts: sales trend & category distribution
        $dailySales = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('date')
            ->get();

        $categoryDistribution = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->join('items', 'transaction_items.item_id', '=', 'items.id')
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->where('transaction_items.item_type', 'item')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->selectRaw("COALESCE(categories.name, 'Lainnya') as category, COALESCE(SUM(transaction_items.subtotal), 0) as total")
            ->groupByRaw("COALESCE(categories.name, 'Lainnya')")
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $posBalances = DB::table('pos_balances')->pluck('balance', 'pos_type');

        // Receivables + Aging + Overdue Alerts
        $unpaidPiutangRows = DB::table('piutang')
            ->join('customers', 'piutang.customer_id', '=', 'customers.id')
            ->where('piutang.status', '!=', 'lunas')
            ->select('piutang.id', 'piutang.invoice_number', 'piutang.due_date', 'piutang.remaining_amount', 'customers.name as customer_name', 'customers.phone as customer_phone')
            ->orderBy('piutang.due_date')
            ->get();

        $aging = [
            'Current' => ['count' => 0, 'total_amount' => 0.0],
            '1-30 days' => ['count' => 0, 'total_amount' => 0.0],
            '31-60 days' => ['count' => 0, 'total_amount' => 0.0],
            '61-90 days' => ['count' => 0, 'total_amount' => 0.0],
            'Over 90 days' => ['count' => 0, 'total_amount' => 0.0],
        ];
        $overdueList = [];
        $totalPiutang = 0.0;

        foreach ($unpaidPiutangRows as $row) {
            $amt = (float) $row->remaining_amount;
            $totalPiutang += $amt;
            $daysOver = now()->startOfDay()->diffInDays(Carbon::parse($row->due_date)->startOfDay(), false) * -1;

            if ($daysOver <= 0) {
                $aging['Current']['count']++;
                $aging['Current']['total_amount'] += $amt;
            } else {
                $overdueList[] = [
                    'id' => $row->id,
                    'invoice_number' => $row->invoice_number,
                    'customer_name' => $row->customer_name,
                    'customer_phone' => $row->customer_phone,
                    'due_date' => $row->due_date,
                    'days_overdue' => $daysOver,
                    'remaining_amount' => $amt,
                ];
                if ($daysOver <= 30) {
                    $aging['1-30 days']['count']++;
                    $aging['1-30 days']['total_amount'] += $amt;
                } elseif ($daysOver <= 60) {
                    $aging['31-60 days']['count']++;
                    $aging['31-60 days']['total_amount'] += $amt;
                } elseif ($daysOver <= 90) {
                    $aging['61-90 days']['count']++;
                    $aging['61-90 days']['total_amount'] += $amt;
                } else {
                    $aging['Over 90 days']['count']++;
                    $aging['Over 90 days']['total_amount'] += $amt;
                }
            }
        }

        $lowStockItems = Item::query()
            ->with('category:id,name')
            ->whereColumn('stock', '<=', 'min_stock')
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('stock')
            ->limit(10)
            ->get();

        $topProducts = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transaction_items.item_type', 'item')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->selectRaw('transaction_items.item_name, SUM(transaction_items.quantity) as qty_sold, SUM(transaction_items.subtotal) as revenue')
            ->groupBy('transaction_items.item_name')
            ->orderByDesc('qty_sold')
            ->limit(5)
            ->get();

        $topCustomers = DB::table('customers')
            ->where('total_piutang', '>', 0)
            ->orderByDesc('total_piutang')
            ->limit(5)
            ->get(['id', 'name', 'phone', 'customer_type', 'total_piutang']);

        $recentTransactions = DB::table('transactions')
            ->orderByDesc('transaction_date')
            ->limit(5)
            ->get(['id', 'invoice_number', 'transaction_date', 'customer_name', 'customer_type', 'total', 'payment_method', 'payment_status']);

        $lowStockCount = Item::whereColumn('stock', '<=', 'min_stock')->count();
        $insights = [];
        if ($lowStockCount > 0) {
            $insights[] = ['type' => 'warning', 'title' => "{$lowStockCount} Barang Perlu Restok", 'message' => 'Stok berada di bawah atau sama dengan batas minimum.'];
        }
        if (count($overdueList) > 0) {
            $insights[] = ['type' => 'danger', 'title' => count($overdueList).' Piutang Jatuh Tempo', 'message' => 'Segera lakukan penagihan kepada customer terkait.'];
        }
        if (empty($insights)) {
            $insights[] = ['type' => 'success', 'title' => 'Operasional Sehat', 'message' => 'Stok barang aman dan tidak ada piutang yang melewati jatuh tempo.'];
        }

        return Inertia::render('Dashboard', [
            'filters' => [
                'period' => $period,
                'selected_date' => $selectedDate,
                'selected_month' => $selectedMonth,
                'selected_year' => $selectedYear,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'category_id' => $categoryId ?: '',
                'customer_type' => $customerType,
            ],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'kpi' => [
                'total_revenue' => $totalRevenue,
                'prev_revenue' => $prevRevenue,
                'change_percent' => $changePercent,
                'total_orders' => $totalOrders,
                'pos_count' => (int) ($posSummary->count ?? 0),
                'so_count' => (int) ($soSummary->count ?? 0),
                'gross_profit' => $grossProfit,
                'profit_margin' => $profitMargin,
                'low_stock_count' => $lowStockCount,
            ],
            'periodComparison' => $periodComparison,
            'insights' => $insights,
            'charts' => [
                'daily_sales' => $dailySales,
                'category_distribution' => $categoryDistribution,
            ],
            'posBalances' => [
                'operasional' => (float) ($posBalances['operasional'] ?? 0),
                'restok' => (float) ($posBalances['restok'] ?? 0),
                'laba' => (float) ($posBalances['laba'] ?? 0),
            ],
            'receivablesSummary' => [
                'total_amount' => $totalPiutang,
                'total_count' => $unpaidPiutangRows->count(),
                'overdue_count' => count($overdueList),
                'aging' => $aging,
            ],
            'lowStockItems' => $lowStockItems,
            'overduePiutang' => array_slice($overdueList, 0, 5),
            'overdueTotalCount' => count($overdueList),
            'topProducts' => $topProducts,
            'topCustomers' => $topCustomers,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    private function sumRevenueBetween(string $from, string $to, string $customerType = 'all'): float
    {
        $pos = (float) DB::table('transactions')
            ->whereDate('transaction_date', '>=', $from)
            ->whereDate('transaction_date', '<=', $to)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->sum('total');

        $so = (float) DB::table('service_orders')
            ->whereDate('order_date', '>=', $from)
            ->whereDate('order_date', '<=', $to)
            ->where('status', '!=', 'cancelled')
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->sum('total');

        return $pos + $so;
    }

    private function buildComparison(string $key, string $title, string $subtitle, string $curFrom, string $curTo, string $prevFrom, string $prevTo): array
    {
        $current = $this->sumRevenueBetween($curFrom, $curTo);
        $previous = $this->sumRevenueBetween($prevFrom, $prevTo);
        $pct = $previous > 0 ? round((($current - $previous) / $previous) * 100, 1) : ($current > 0 ? 100.0 : 0.0);

        return [
            'key' => $key,
            'title' => $title,
            'subtitle' => $subtitle,
            'current' => $current,
            'previous' => $previous,
            'change_percent' => $pct,
        ];
    }
}
