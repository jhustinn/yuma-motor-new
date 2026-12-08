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

        // 1. Revenue Breakdown: POS vs Service Orders
        $posSummary = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(subtotal_items), 0) as items_rev, COALESCE(SUM(subtotal_services), 0) as services_rev')
            ->first();

        $soSummary = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->where('status', '!=', 'cancelled')
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(subtotal_parts), 0) as parts_rev, COALESCE(SUM(subtotal_services), 0) as services_rev')
            ->first();

        $posRevenue = (float) ($posSummary->revenue ?? 0);
        $soRevenue = (float) ($soSummary->revenue ?? 0);
        $totalRevenue = $posRevenue + $soRevenue;
        $totalOrders = (int) ($posSummary->count ?? 0) + (int) ($soSummary->count ?? 0);
        $avgOrderValue = $totalOrders > 0 ? round($totalRevenue / $totalOrders, 0) : 0.0;

        // 2. Accurate COGS (POS items HPP + Service Order parts HPP)
        $posHpp = (float) DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transaction_items.item_type', 'item')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('transactions.customer_type', $customerType))
            ->selectRaw('COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as total_hpp')
            ->value('total_hpp');

        $soPartsHpp = (float) DB::table('service_order_items')
            ->join('service_orders', 'service_order_items.service_order_id', '=', 'service_orders.id')
            ->where('service_order_items.item_type', 'part')
            ->where('service_orders.status', '!=', 'cancelled')
            ->whereDate('service_orders.order_date', '>=', $dateFrom)
            ->whereDate('service_orders.order_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('service_orders.customer_type', $customerType))
            ->selectRaw('COALESCE(SUM(service_order_items.hpp * service_order_items.quantity), 0) as total_hpp')
            ->value('total_hpp');

        $totalHpp = $posHpp + $soPartsHpp;
        $grossProfit = $totalRevenue - $totalHpp;
        $profitMargin = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;

        // Operating Expenses & Estimated Net Profit
        $operatingExpenses = (float) DB::table('expenses')
            ->whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->sum('amount');

        $netProfit = $grossProfit - $operatingExpenses;
        $netMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0.0;

        // Period comparison
        $fromCarbon = Carbon::parse($dateFrom);
        $toCarbon = Carbon::parse($dateTo);
        $daysDiff = max(1, $fromCarbon->diffInDays($toCarbon) + 1);
        $prevFrom = $fromCarbon->copy()->subDays($daysDiff)->toDateString();
        $prevTo = $fromCarbon->copy()->subDay()->toDateString();

        $prevRevenue = $this->sumRevenueBetween($prevFrom, $prevTo, $customerType);
        $changePercent = $prevRevenue > 0
            ? round((($totalRevenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : ($totalRevenue > 0 ? 100.0 : 0.0);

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
            $this->buildComparison('daily', 'Harian', 'Hari ini vs Kemarin', $today, $today, $yesterday, $yesterday, $customerType),
            $this->buildComparison('weekly', 'Mingguan', 'Minggu ini vs Minggu lalu', $weekStart, $weekEnd, $prevWeekStart, $prevWeekEnd, $customerType),
            $this->buildComparison('monthly', 'Bulanan', 'Bulan ini vs Bulan lalu', $monthStart, $monthEnd, $prevMonthStart, $prevMonthEnd, $customerType),
            $this->buildComparison('yearly', 'Tahunan', 'Tahun ini vs Tahun lalu', $yearStart, $yearEnd, $prevYearStart, $prevYearEnd, $customerType),
        ];

        // 3. Merged Daily Trend Chart (POS + Service Orders + HPP + Profit)
        $posDaily = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->groupByRaw('DATE(transaction_date)')
            ->get()
            ->keyBy('date');

        $soDaily = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->where('status', '!=', 'cancelled')
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw('DATE(order_date) as date, COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->groupByRaw('DATE(order_date)')
            ->get()
            ->keyBy('date');

        $posHppDaily = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transaction_items.item_type', 'item')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('transactions.customer_type', $customerType))
            ->selectRaw('DATE(transactions.transaction_date) as date, COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as hpp')
            ->groupByRaw('DATE(transactions.transaction_date)')
            ->get()
            ->keyBy('date');

        $soHppDaily = DB::table('service_order_items')
            ->join('service_orders', 'service_order_items.service_order_id', '=', 'service_orders.id')
            ->where('service_order_items.item_type', 'part')
            ->where('service_orders.status', '!=', 'cancelled')
            ->whereDate('service_orders.order_date', '>=', $dateFrom)
            ->whereDate('service_orders.order_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('service_orders.customer_type', $customerType))
            ->selectRaw('DATE(service_orders.order_date) as date, COALESCE(SUM(service_order_items.hpp * service_order_items.quantity), 0) as hpp')
            ->groupByRaw('DATE(service_orders.order_date)')
            ->get()
            ->keyBy('date');

        $allDates = collect()
            ->merge($posDaily->keys())
            ->merge($soDaily->keys())
            ->unique()
            ->sort()
            ->values();

        $dailySales = $allDates->map(function (string $d) use ($posDaily, $soDaily, $posHppDaily, $soHppDaily) {
            $posVal = (float) ($posDaily->get($d)->total ?? 0);
            $soVal = (float) ($soDaily->get($d)->total ?? 0);
            $total = $posVal + $soVal;
            $hpp = (float) ($posHppDaily->get($d)->hpp ?? 0) + (float) ($soHppDaily->get($d)->hpp ?? 0);
            $count = (int) ($posDaily->get($d)->count ?? 0) + (int) ($soDaily->get($d)->count ?? 0);

            return [
                'date' => $d,
                'pos_total' => $posVal,
                'so_total' => $soVal,
                'total' => $total,
                'hpp' => $hpp,
                'profit' => $total - $hpp,
                'count' => $count,
            ];
        })->values();

        // 4. Revenue Mix (Parts vs Services, Retail vs Bengkel, Payment Methods)
        $partsRevenue = (float) ($posSummary->items_rev ?? 0) + (float) ($soSummary->parts_rev ?? 0);
        $servicesRevenue = (float) ($posSummary->services_rev ?? 0) + (float) ($soSummary->services_rev ?? 0);

        $retailRev = (float) DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->where('customer_type', '!=', 'bengkel')
            ->sum('total')
            + (float) DB::table('service_orders')
                ->whereDate('order_date', '>=', $dateFrom)
                ->whereDate('order_date', '<=', $dateTo)
                ->where('status', '!=', 'cancelled')
                ->where('customer_type', '!=', 'bengkel')
                ->sum('total');

        $bengkelRev = (float) DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->where('customer_type', 'bengkel')
            ->sum('total')
            + (float) DB::table('service_orders')
                ->whereDate('order_date', '>=', $dateFrom)
                ->whereDate('order_date', '<=', $dateTo)
                ->where('status', '!=', 'cancelled')
                ->where('customer_type', 'bengkel')
                ->sum('total');

        $paymentMethods = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('customer_type', $customerType))
            ->selectRaw("COALESCE(payment_method, 'cash') as method, COUNT(*) as count, COALESCE(SUM(total), 0) as total")
            ->groupByRaw("COALESCE(payment_method, 'cash')")
            ->orderByDesc('total')
            ->get();

        // 5. Category Profitability (Revenue + HPP + Margin %)
        $categoryDistribution = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->join('items', 'transaction_items.item_id', '=', 'items.id')
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->where('transaction_items.item_type', 'item')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->when($customerType !== 'all', fn ($q) => $q->where('transactions.customer_type', $customerType))
            ->selectRaw("COALESCE(categories.name, 'Lainnya') as category, COALESCE(SUM(transaction_items.subtotal), 0) as total, COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as total_hpp")
            ->groupByRaw("COALESCE(categories.name, 'Lainnya')")
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $rev = (float) $row->total;
                $profit = $rev - (float) $row->total_hpp;

                return [
                    'category' => $row->category,
                    'total' => $rev,
                    'profit' => $profit,
                    'margin_pct' => $rev > 0 ? round(($profit / $rev) * 100, 1) : 0.0,
                ];
            });

        // 6. Mechanic Performance & Top Services
        $mechanicPerformance = DB::table('mechanics as m')
            ->leftJoin('service_orders as so', function ($join) use ($dateFrom, $dateTo) {
                $join->on('so.mechanic_id', '=', 'm.id')
                    ->where('so.status', '!=', 'cancelled')
                    ->whereDate('so.order_date', '>=', $dateFrom)
                    ->whereDate('so.order_date', '<=', $dateTo);
            })
            ->where('m.is_active', true)
            ->groupBy('m.id', 'm.name', 'm.specialty', 'm.commission_rate')
            ->selectRaw('m.id, m.name, m.specialty, m.commission_rate, COUNT(so.id) as wo_count, COALESCE(SUM(so.subtotal_services), 0) as services_revenue, COALESCE(SUM(so.total), 0) as total_revenue')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(function ($m) {
                $srvRev = (float) $m->services_revenue;
                $rate = (float) $m->commission_rate;

                return [
                    'id' => (int) $m->id,
                    'name' => $m->name,
                    'specialty' => $m->specialty ?: 'Mekanik Umum',
                    'wo_count' => (int) $m->wo_count,
                    'services_revenue' => $srvRev,
                    'total_revenue' => (float) $m->total_revenue,
                    'commission' => round(($srvRev * $rate) / 100, 0),
                ];
            });

        $topServices = DB::table('service_order_items as soi')
            ->join('service_orders as so', 'soi.service_order_id', '=', 'so.id')
            ->where('soi.item_type', 'service')
            ->where('so.status', '!=', 'cancelled')
            ->whereDate('so.order_date', '>=', $dateFrom)
            ->whereDate('so.order_date', '<=', $dateTo)
            ->selectRaw('soi.item_name, SUM(soi.quantity) as qty_sold, COALESCE(SUM(soi.subtotal), 0) as revenue')
            ->groupBy('soi.item_name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        // 7. Inventory Valuation & Dead Stock (> 90 hari tidak terjual)
        $inventoryValuation = DB::table('items')
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->selectRaw('COUNT(*) as sku_count, COALESCE(SUM(stock), 0) as total_units, COALESCE(SUM(stock * hpp), 0) as capital_value, COALESCE(SUM(stock * harga_ecer), 0) as retail_value')
            ->first();

        $deadCutoff = now()->subDays(90)->toDateString();
        $deadStockSummary = DB::table('items')
            ->where('stock', '>', 0)
            ->where(fn ($q) => $q->whereNull('last_sale_date')->orWhereDate('last_sale_date', '<', $deadCutoff))
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(stock * hpp), 0) as tied_capital')
            ->first();

        $deadStockItems = Item::with('category:id,name')
            ->where('stock', '>', 0)
            ->where(fn ($q) => $q->whereNull('last_sale_date')->orWhereDate('last_sale_date', '<', $deadCutoff))
            ->orderByRaw('(stock * hpp) DESC')
            ->limit(5)
            ->get(['id', 'code', 'name', 'category_id', 'stock', 'unit', 'hpp', 'last_sale_date'])
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'category' => $item->category?->name ?? '-',
                'stock' => (int) $item->stock,
                'unit' => $item->unit,
                'tied_capital' => round((float) $item->stock * (float) $item->hpp, 0),
                'last_sale_date' => $item->last_sale_date?->toDateString(),
            ]);

        // 8. POS Balances & Receivables & Supplier Payables
        $posBalances = DB::table('pos_balances')->pluck('balance', 'pos_type');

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

        // Supplier Payables (AP)
        $unpaidPayables = DB::table('supplier_payables as sp')
            ->join('suppliers as s', 'sp.supplier_id', '=', 's.id')
            ->where('sp.status', '!=', 'lunas')
            ->orderBy('sp.due_date')
            ->select('sp.id', 'sp.invoice_number', 'sp.due_date', 'sp.remaining_amount', 's.name as supplier_name')
            ->get();

        $dueSoonDate = now()->addDays(7)->toDateString();
        $overduePayables = $unpaidPayables->filter(fn ($sp) => $sp->due_date < $today);
        $dueSoonPayables = $unpaidPayables->filter(fn ($sp) => $sp->due_date <= $dueSoonDate)->take(5)->values();

        // Operations Pulse
        $activeSoCount = DB::table('service_orders')->whereIn('status', ['pending', 'in_progress'])->count();
        $pendingPoSummary = DB::table('purchase_orders')
            ->whereIn('status', ['draft', 'pending', 'approved', 'partial'])
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')
            ->first();
        $openShiftSummary = DB::table('cashier_shifts')
            ->where('status', 'open')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(opening_cash + expected_cash), 0) as running_cash')
            ->first();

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
            ->selectRaw('transaction_items.item_name, SUM(transaction_items.quantity) as qty_sold, COALESCE(SUM(transaction_items.subtotal), 0) as revenue, COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as total_hpp')
            ->groupBy('transaction_items.item_name')
            ->orderByDesc('qty_sold')
            ->limit(5)
            ->get()
            ->map(function ($p) {
                $rev = (float) $p->revenue;
                $profit = $rev - (float) $p->total_hpp;

                return [
                    'item_name' => $p->item_name,
                    'qty_sold' => (int) $p->qty_sold,
                    'revenue' => $rev,
                    'profit' => $profit,
                    'margin_pct' => $rev > 0 ? round(($profit / $rev) * 100, 1) : 0.0,
                ];
            });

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
        $outOfStockCount = Item::where('stock', '<=', 0)->count();

        // Business Analyst Executive Insights
        $insights = [];
        if ($outOfStockCount > 0 || $lowStockCount > 0) {
            $insights[] = [
                'type' => $outOfStockCount > 0 ? 'danger' : 'warning',
                'title' => "{$lowStockCount} Barang Perlu Restok" . ($outOfStockCount > 0 ? " ({$outOfStockCount} Habis)" : ''),
                'message' => 'Segera buat PO agar penjualan dan servis mekanik tidak tertunda.',
                'url' => '/purchase-orders/reorder-alerts',
            ];
        }
        if (count($overdueList) > 0) {
            $insights[] = [
                'type' => 'danger',
                'title' => count($overdueList) . ' Piutang Jatuh Tempo',
                'message' => 'Total tagihan overdue Rp ' . number_format(array_sum(array_column($overdueList, 'remaining_amount')), 0, ',', '.') . '. Segera kirim pengingat WA.',
                'url' => '/receivables?status=overdue',
            ];
        }
        if ($overduePayables->count() > 0) {
            $insights[] = [
                'type' => 'warning',
                'title' => $overduePayables->count() . ' Utang Supplier Lewat Tempo',
                'message' => 'Total Rp ' . number_format((float) $overduePayables->sum('remaining_amount'), 0, ',', '.') . ' perlu segera dijadwalkan pembayaran.',
                'url' => '/payables',
            ];
        }
        if ((float) ($deadStockSummary->tied_capital ?? 0) > 0) {
            $insights[] = [
                'type' => 'info',
                'title' => ($deadStockSummary->count ?? 0) . ' SKU Dead Stock (>90 Hari)',
                'message' => 'Modal Rp ' . number_format((float) $deadStockSummary->tied_capital, 0, ',', '.') . ' mengendap. Pertimbangkan promo bundling servis.',
                'url' => '/items?movement=slow',
            ];
        }
        if (empty($insights)) {
            $insights[] = [
                'type' => 'success',
                'title' => 'Operasional & Arus Kas Sehat',
                'message' => 'Stok aman, tidak ada piutang/utang menunggak, dan performa bisnis terkendali.',
                'url' => '/accounting/reports',
            ];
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
            'categories' => fn () => Category::orderBy('name')->get(['id', 'name']),
            'kpi' => [
                'total_revenue' => $totalRevenue,
                'pos_revenue' => $posRevenue,
                'so_revenue' => $soRevenue,
                'prev_revenue' => $prevRevenue,
                'change_percent' => $changePercent,
                'total_orders' => $totalOrders,
                'pos_count' => (int) ($posSummary->count ?? 0),
                'so_count' => (int) ($soSummary->count ?? 0),
                'avg_order_value' => $avgOrderValue,
                'total_hpp' => $totalHpp,
                'gross_profit' => $grossProfit,
                'profit_margin' => $profitMargin,
                'operating_expenses' => $operatingExpenses,
                'net_profit' => $netProfit,
                'net_margin' => $netMargin,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
            ],
            'operations' => [
                'active_so_count' => $activeSoCount,
                'pending_po_count' => (int) ($pendingPoSummary->count ?? 0),
                'pending_po_total' => (float) ($pendingPoSummary->total ?? 0),
                'open_shift_count' => (int) ($openShiftSummary->count ?? 0),
                'open_shift_cash' => (float) ($openShiftSummary->running_cash ?? 0),
            ],
            'inventoryMetrics' => [
                'sku_count' => (int) ($inventoryValuation->sku_count ?? 0),
                'total_units' => (int) ($inventoryValuation->total_units ?? 0),
                'capital_value' => (float) ($inventoryValuation->capital_value ?? 0),
                'retail_value' => (float) ($inventoryValuation->retail_value ?? 0),
                'dead_stock_count' => (int) ($deadStockSummary->count ?? 0),
                'dead_stock_capital' => (float) ($deadStockSummary->tied_capital ?? 0),
            ],
            'payablesSummary' => [
                'total_amount' => (float) $unpaidPayables->sum('remaining_amount'),
                'total_count' => $unpaidPayables->count(),
                'overdue_count' => $overduePayables->count(),
                'overdue_amount' => (float) $overduePayables->sum('remaining_amount'),
                'due_soon_list' => $dueSoonPayables,
            ],
            'periodComparison' => $periodComparison,
            'insights' => $insights,
            'charts' => [
                'daily_sales' => $dailySales,
                'category_distribution' => $categoryDistribution,
                'revenue_mix' => [
                    'parts_revenue' => $partsRevenue,
                    'services_revenue' => $servicesRevenue,
                    'retail_revenue' => $retailRev,
                    'bengkel_revenue' => $bengkelRev,
                    'payment_methods' => $paymentMethods,
                ],
                'mechanic_performance' => $mechanicPerformance,
                'top_services' => $topServices,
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
            'deadStockItems' => $deadStockItems,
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

    private function buildComparison(string $key, string $title, string $subtitle, string $curFrom, string $curTo, string $prevFrom, string $prevTo, string $customerType = 'all'): array
    {
        $current = $this->sumRevenueBetween($curFrom, $curTo, $customerType);
        $previous = $this->sumRevenueBetween($prevFrom, $prevTo, $customerType);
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
