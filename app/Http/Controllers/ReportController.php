<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ReportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Reports/Index');
    }

    public function profit(Request $request): Response
    {
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        if ($dateFrom && $dateTo) {
            $filterType = 'range';
        } else {
            $filterType = 'monthly';
            $dateFrom = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
            $dateTo = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();
        }

        $transactions = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->get();

        $txIds = $transactions->pluck('id')->all();
        $txItemsByTx = $txIds
            ? DB::table('transaction_items')->whereIn('transaction_id', $txIds)->get()->groupBy('transaction_id')
            : collect();

        $serviceOrders = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->get();

        $completedSoIds = $serviceOrders->where('status', 'completed')->pluck('id')->all();
        $soItemsBySo = $completedSoIds
            ? DB::table('service_order_items')->whereIn('service_order_id', $completedSoIds)->get()->groupBy('service_order_id')
            : collect();

        $productRevenue = 0.0;
        $productHpp = 0.0;
        $serviceRevenue = 0.0;
        $serviceHpp = 0.0;

        $customerTypeData = [
            'biasa' => ['revenue' => 0.0, 'hpp' => 0.0, 'margin' => 0.0, 'margin_pct' => 0.0, 'transaction_count' => 0, 'service_order_count' => 0],
            'bengkel' => ['revenue' => 0.0, 'hpp' => 0.0, 'margin' => 0.0, 'margin_pct' => 0.0, 'transaction_count' => 0, 'service_order_count' => 0],
        ];

        foreach ($transactions as $tx) {
            $ctype = ($tx->customer_type ?? 'biasa') === 'bengkel' ? 'bengkel' : 'biasa';
            $txRev = 0.0;
            $txHpp = 0.0;

            foreach ($txItemsByTx->get($tx->id, []) as $item) {
                $itemRev = (float) $item->subtotal;
                $itemHpp = (float) $item->hpp * (int) $item->quantity;

                if ($item->item_type === 'item') {
                    $productRevenue += $itemRev;
                    $productHpp += $itemHpp;
                } else {
                    $serviceRevenue += $itemRev;
                    $serviceHpp += $itemHpp;
                }

                $txRev += $itemRev;
                $txHpp += $itemHpp;
            }

            $customerTypeData[$ctype]['revenue'] += $txRev;
            $customerTypeData[$ctype]['hpp'] += $txHpp;
            $customerTypeData[$ctype]['transaction_count']++;
        }

        foreach ($serviceOrders as $order) {
            if ($order->status !== 'completed') {
                continue;
            }

            $ctype = ($order->customer_type ?? 'biasa') === 'bengkel' ? 'bengkel' : 'biasa';
            $orderRev = 0.0;
            $orderHpp = 0.0;

            foreach ($soItemsBySo->get($order->id, []) as $item) {
                $itemRev = (float) $item->subtotal;
                $itemHpp = (float) $item->hpp * (int) $item->quantity;

                if ($item->item_type === 'part') {
                    $productRevenue += $itemRev;
                    $productHpp += $itemHpp;
                } else {
                    $serviceRevenue += $itemRev;
                    $serviceHpp += $itemHpp;
                }

                $orderRev += $itemRev;
                $orderHpp += $itemHpp;
            }

            $customerTypeData[$ctype]['revenue'] += $orderRev;
            $customerTypeData[$ctype]['hpp'] += $orderHpp;
            $customerTypeData[$ctype]['service_order_count']++;
        }

        foreach ($customerTypeData as &$ctypeData) {
            $ctypeData['margin'] = $ctypeData['revenue'] - $ctypeData['hpp'];
            $ctypeData['margin_pct'] = $ctypeData['revenue'] > 0
                ? round(($ctypeData['margin'] / $ctypeData['revenue']) * 100, 2)
                : 0.0;
        }
        unset($ctypeData);

        $productMargin = $productRevenue - $productHpp;
        $serviceMargin = $serviceRevenue - $serviceHpp;
        $totalRevenue = $productRevenue + $serviceRevenue;
        $totalHpp = $productHpp + $serviceHpp;
        $totalMargin = $productMargin + $serviceMargin;

        $refDate = Carbon::parse($dateFrom);
        $mechanicCost = (float) (DB::table('mechanic_costs')
            ->where('month', $refDate->month)
            ->where('year', $refDate->year)
            ->value('total_biaya') ?? 0);

        $currentYear = (int) now()->year;

        return Inertia::render('Reports/Profit', [
            'filters' => [
                'filter_type' => $filterType,
                'month' => $month,
                'year' => $year,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'yearOptions' => range($currentYear - 2, $currentYear + 1),
            'report' => [
                'product_revenue' => $productRevenue,
                'product_hpp' => $productHpp,
                'product_margin' => $productMargin,
                'product_margin_pct' => $productRevenue > 0 ? round(($productMargin / $productRevenue) * 100, 2) : 0.0,
                'service_revenue' => $serviceRevenue,
                'service_hpp' => $serviceHpp,
                'service_margin' => $serviceMargin,
                'service_margin_pct' => $serviceRevenue > 0 ? round(($serviceMargin / $serviceRevenue) * 100, 2) : 0.0,
                'total_revenue' => $totalRevenue,
                'total_hpp' => $totalHpp,
                'total_margin' => $totalMargin,
                'total_margin_pct' => $totalRevenue > 0 ? round(($totalMargin / $totalRevenue) * 100, 2) : 0.0,
                'mechanic_cost' => $mechanicCost,
                'service_health' => $serviceRevenue >= $mechanicCost ? 'healthy' : 'unhealthy',
                'transaction_count' => $transactions->count(),
                'service_order_count' => $serviceOrders->count(),
                'customer_type_data' => $customerTypeData,
            ],
        ]);
    }

    public function stock(Request $request): Response
    {
        $categoryId = $request->input('category_id');
        $movement = $request->string('movement')->toString();
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $posLastSales = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transaction_items.item_type', 'item');
        if ($dateFrom) {
            $posLastSales->whereDate('transactions.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $posLastSales->whereDate('transactions.transaction_date', '<=', $dateTo);
        }
        $posLastSales = $posLastSales
            ->groupBy('transaction_items.item_id')
            ->selectRaw('transaction_items.item_id, MAX(transactions.transaction_date) as last_sale');

        $soLastSales = DB::table('service_order_items')
            ->join('service_orders', 'service_order_items.service_order_id', '=', 'service_orders.id')
            ->where('service_order_items.item_type', 'part')
            ->where('service_orders.status', '!=', 'cancelled');
        if ($dateFrom) {
            $soLastSales->whereDate('service_orders.order_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $soLastSales->whereDate('service_orders.order_date', '<=', $dateTo);
        }
        $soLastSales = $soLastSales
            ->groupBy('service_order_items.item_id')
            ->selectRaw('service_order_items.item_id, MAX(service_orders.order_date) as last_sale');

        $posMap = $posLastSales->pluck('last_sale', 'item_id');
        $soMap = $soLastSales->pluck('last_sale', 'item_id');

        $allItemsRaw = DB::table('items')
            ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
            ->select('items.*', 'categories.name as category_name')
            ->orderBy('items.name')
            ->get();

        $today = now()->startOfDay();
        $distribution = ['fast' => 0, 'medium' => 0, 'slow' => 0];
        $valueByMovement = ['fast' => 0.0, 'medium' => 0.0, 'slow' => 0.0];
        $totalStockValue = 0.0;
        $lowStockItems = [];
        $allItems = [];

        foreach ($allItemsRaw as $item) {
            $posDate = $posMap->get($item->id);
            $soDate = $soMap->get($item->id);
            $lastSale = null;
            if ($posDate && $soDate) {
                $lastSale = $posDate >= $soDate ? $posDate : $soDate;
            } else {
                $lastSale = $posDate ?: $soDate;
            }

            if ($lastSale) {
                $days = Carbon::parse($lastSale)->startOfDay()->diffInDays($today);
                if ($days <= 30) {
                    $mv = 'fast';
                } elseif ($days <= 90) {
                    $mv = 'medium';
                } else {
                    $mv = 'slow';
                }
            } else {
                $mv = 'slow';
            }

            $stock = (int) $item->stock;
            $hpp = (float) $item->hpp;
            $val = $stock * $hpp;

            $distribution[$mv]++;
            $valueByMovement[$mv] += $val;
            $totalStockValue += $val;

            if ($stock <= (int) $item->min_stock) {
                $lowStockItems[] = [
                    'id' => $item->id,
                    'name' => $item->name,
                    'stock' => $stock,
                    'min_stock' => (int) $item->min_stock,
                ];
            }

            $allItems[] = [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'category_name' => $item->category_name,
                'stock' => $stock,
                'min_stock' => (int) $item->min_stock,
                'hpp' => $hpp,
                'movement_category' => $mv,
                'last_sale_date' => $lastSale ? Carbon::parse($lastSale)->toDateString() : null,
            ];
        }

        $filteredItems = array_values(array_filter($allItems, function ($row) use ($categoryId, $movement, $dateFrom, $dateTo) {
            if ($categoryId !== null && $categoryId !== '' && (string) $row['category_id'] !== (string) $categoryId) {
                return false;
            }
            if ($movement !== '' && $row['movement_category'] !== $movement) {
                return false;
            }
            if (($dateFrom !== '' || $dateTo !== '') && ! $row['last_sale_date']) {
                return false;
            }

            return true;
        }));

        $categories = DB::table('categories')->orderBy('name')->select('id', 'name')->get();

        return Inertia::render('Reports/Stock', [
            'filters' => [
                'category_id' => $categoryId ? (string) $categoryId : '',
                'movement' => $movement,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'items' => $filteredItems,
            'distribution' => $distribution,
            'valueByMovement' => $valueByMovement,
            'totalStockValue' => $totalStockValue,
            'lowStockItems' => $lowStockItems,
            'categories' => $categories,
        ]);
    }

    public function category(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $soldItemIds = null;
        if ($dateFrom !== '' || $dateTo !== '') {
            $posIds = DB::table('transaction_items')
                ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
                ->where('transaction_items.item_type', 'item');
            if ($dateFrom !== '') {
                $posIds->whereDate('transactions.transaction_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $posIds->whereDate('transactions.transaction_date', '<=', $dateTo);
            }

            $soIds = DB::table('service_order_items')
                ->join('service_orders', 'service_order_items.service_order_id', '=', 'service_orders.id')
                ->where('service_order_items.item_type', 'part')
                ->where('service_orders.status', '!=', 'cancelled');
            if ($dateFrom !== '') {
                $soIds->whereDate('service_orders.order_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $soIds->whereDate('service_orders.order_date', '<=', $dateTo);
            }

            $soldItemIds = $posIds->pluck('transaction_items.item_id')
                ->merge($soIds->pluck('service_order_items.item_id'))
                ->unique()
                ->flip();
        }

        $categories = DB::table('categories')->orderBy('name')->get();
        $itemsByCat = DB::table('items')->get()->groupBy('category_id');

        $report = [];
        $totals = [
            'total_items' => 0,
            'total_stock' => 0,
            'total_value' => 0.0,
            'total_potential_margin' => 0.0,
        ];

        foreach ($categories as $cat) {
            $items = $itemsByCat->get($cat->id, collect());
            if ($soldItemIds !== null) {
                $items = $items->filter(fn ($i) => $soldItemIds->has($i->id));
            }
            $itemCount = $items->count();
            $totalStock = 0;
            $totalValue = 0.0;
            $potentialMargin = 0.0;

            foreach ($items as $item) {
                $stock = (int) $item->stock;
                $hpp = (float) $item->hpp;
                $sellPrice = (float) ($item->harga_ecer ?? 0);

                $totalStock += $stock;
                $totalValue += $stock * $hpp;
                $potentialMargin += $stock * ($sellPrice - $hpp);
            }

            $avgMarginPct = $totalValue > 0 ? round(($potentialMargin / $totalValue) * 100, 2) : 0.0;

            $report[] = [
                'category_id' => $cat->id,
                'category_name' => $cat->name,
                'item_count' => $itemCount,
                'total_stock' => $totalStock,
                'total_value' => $totalValue,
                'potential_margin' => $potentialMargin,
                'avg_margin_pct' => $avgMarginPct,
            ];

            $totals['total_items'] += $itemCount;
            $totals['total_stock'] += $totalStock;
            $totals['total_value'] += $totalValue;
            $totals['total_potential_margin'] += $potentialMargin;
        }

        return Inertia::render('Reports/Category', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'categoryReport' => $report,
            'totals' => $totals,
        ]);
    }

    public function cashflow(Request $request): Response
    {
        $posType = $request->string('pos_type')->toString();
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        $balancesRaw = DB::table('pos_balances')->pluck('balance', 'pos_type');
        $balances = [
            'operasional' => (float) ($balancesRaw['operasional'] ?? 0),
            'restok' => (float) ($balancesRaw['restok'] ?? 0),
            'laba' => (float) ($balancesRaw['laba'] ?? 0),
        ];

        $txQuery = DB::table('pos_transactions')
            ->leftJoin('users', 'pos_transactions.user_id', '=', 'users.id')
            ->whereDate('pos_transactions.created_at', '>=', $dateFrom)
            ->whereDate('pos_transactions.created_at', '<=', $dateTo);

        if ($posType !== '') {
            $txQuery->where('pos_transactions.pos_type', $posType);
        }

        $transactions = $txQuery
            ->orderByDesc('pos_transactions.created_at')
            ->orderByDesc('pos_transactions.id')
            ->select('pos_transactions.*', 'users.name as user_name')
            ->get();

        $summary = [
            'operasional' => ['credit' => 0.0, 'debit' => 0.0, 'net' => 0.0],
            'restok' => ['credit' => 0.0, 'debit' => 0.0, 'net' => 0.0],
            'laba' => ['credit' => 0.0, 'debit' => 0.0, 'net' => 0.0],
        ];

        foreach ($transactions as $tx) {
            if (! isset($summary[$tx->pos_type])) {
                continue;
            }
            $amount = (float) $tx->amount;
            if ($tx->transaction_type === 'credit') {
                $summary[$tx->pos_type]['credit'] += $amount;
            } else {
                $summary[$tx->pos_type]['debit'] += $amount;
            }
            $summary[$tx->pos_type]['net'] = $summary[$tx->pos_type]['credit'] - $summary[$tx->pos_type]['debit'];
        }

        return Inertia::render('Reports/Cashflow', [
            'filters' => [
                'pos_type' => $posType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'balances' => $balances,
            'summary' => $summary,
            'transactions' => $transactions,
        ]);
    }

    public function serviceOrder(Request $request): Response
    {
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        if (! $dateFrom || ! $dateTo) {
            $dateFrom = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
            $dateTo = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();
        }

        $orders = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total_orders' => $orders->count(),
            'completed' => 0,
            'pending' => 0,
            'cancelled' => 0,
            'total_revenue' => 0.0,
            'total_services' => 0.0,
            'total_parts' => 0.0,
        ];

        $customerStats = [];
        $vehicleStats = [];

        foreach ($orders as $order) {
            switch ($order->status) {
                case 'completed':
                    $summary['completed']++;
                    $summary['total_revenue'] += (float) $order->total;
                    $summary['total_services'] += (float) $order->subtotal_services;
                    $summary['total_parts'] += (float) $order->subtotal_parts;
                    break;
                case 'pending':
                case 'in_progress':
                    $summary['pending']++;
                    break;
                case 'cancelled':
                    $summary['cancelled']++;
                    break;
            }

            $custName = $order->customer_name ?: 'Umum';
            if (! isset($customerStats[$custName])) {
                $customerStats[$custName] = ['name' => $custName, 'count' => 0, 'total' => 0.0];
            }
            $customerStats[$custName]['count']++;
            if ($order->status === 'completed') {
                $customerStats[$custName]['total'] += (float) $order->total;
            }

            $vehicle = $order->vehicle_type ?: 'Unknown';
            $vehicleStats[$vehicle] = ($vehicleStats[$vehicle] ?? 0) + 1;
        }

        usort($customerStats, fn ($a, $b) => $b['count'] <=> $a['count']);
        arsort($vehicleStats);

        $topVehicles = [];
        foreach (array_slice($vehicleStats, 0, 10, true) as $type => $count) {
            $topVehicles[] = ['type' => $type, 'count' => $count];
        }

        $currentYear = (int) now()->year;

        return Inertia::render('Reports/ServiceOrder', [
            'filters' => [
                'month' => $month,
                'year' => $year,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'yearOptions' => range($currentYear - 2, $currentYear + 1),
            'summary' => $summary,
            'customerStats' => array_slice($customerStats, 0, 10),
            'vehicleStats' => $topVehicles,
            'orders' => $orders,
        ]);
    }

    public function budget(Request $request): Response
    {
        $year = (int) ($request->input('year') ?: now()->year);
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        if (! $dateFrom || ! $dateTo) {
            $dateFrom = Carbon::createFromDate($year, 1, 1)->startOfYear()->toDateString();
            $dateTo = Carbon::createFromDate($year, 12, 31)->endOfYear()->toDateString();
        } else {
            $year = Carbon::parse($dateFrom)->year;
        }

        $startMonth = Carbon::parse($dateFrom)->month;
        $endMonth = Carbon::parse($dateTo)->year === $year ? Carbon::parse($dateTo)->month : 12;

        $categories = DB::table('budget_categories')->orderBy('name')->get();
        $budgets = DB::table('budgets')
            ->where('year', $year)
            ->whereBetween('month', [$startMonth, $endMonth])
            ->get();
        $expenses = DB::table('expenses')
            ->whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->get();

        $yearlySummary = [];
        $yearlyTotals = [
            'total_budget' => 0.0,
            'total_realisasi' => 0.0,
            'total_variance' => 0.0,
        ];

        foreach ($categories as $cat) {
            $catBudget = (float) $budgets->where('category_id', $cat->id)->sum('budget_amount');
            $catRealisasi = (float) $expenses->where('category_id', $cat->id)->sum('amount');
            $catVariance = $catBudget - $catRealisasi;

            $yearlySummary[] = [
                'category_id' => $cat->id,
                'category_name' => $cat->name,
                'total_budget' => $catBudget,
                'total_realisasi' => $catRealisasi,
                'total_variance' => $catVariance,
            ];

            $yearlyTotals['total_budget'] += $catBudget;
            $yearlyTotals['total_realisasi'] += $catRealisasi;
            $yearlyTotals['total_variance'] += $catVariance;
        }

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $mBudget = (float) $budgets->where('month', $m)->sum('budget_amount');
            $mRealisasi = (float) $expenses->filter(function ($exp) use ($m) {
                return (int) Carbon::parse($exp->expense_date)->month === $m;
            })->sum('amount');

            $monthlyData[] = [
                'month' => $m,
                'budget_amount' => $mBudget,
                'realisasi' => $mRealisasi,
                'variance' => $mBudget - $mRealisasi,
            ];
        }

        $currentYear = (int) now()->year;

        return Inertia::render('Reports/Budget', [
            'filters' => [
                'year' => $year,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'yearOptions' => range($currentYear - 2, $currentYear + 1),
            'yearlySummary' => $yearlySummary,
            'monthlyData' => $monthlyData,
            'yearlyTotals' => $yearlyTotals,
        ]);
    }

    public function receivablesAging(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        $piutangList = DB::table('piutang')
            ->join('customers', 'piutang.customer_id', '=', 'customers.id')
            ->where('piutang.status', '!=', 'lunas')
            ->whereDate('piutang.transaction_date', '>=', $dateFrom)
            ->whereDate('piutang.transaction_date', '<=', $dateTo)
            ->orderBy('piutang.due_date')
            ->select(
                'piutang.*',
                'customers.name as customer_name',
                'customers.phone as customer_phone'
            )
            ->get();

        $groupedPiutang = [
            'Current' => [],
            '1-30 days' => [],
            '31-60 days' => [],
            '61-90 days' => [],
            'Over 90 days' => [],
        ];

        foreach ($piutangList as $p) {
            $daysOverdue = $this->calculateDaysOverdue($p->due_date);
            $bucket = $this->getAgingBucket($daysOverdue);
            $row = (array) $p;
            $row['days_overdue'] = max(0, $daysOverdue);
            $groupedPiutang[$bucket][] = $row;
        }

        $bucketTotals = [];
        $grandTotal = 0.0;
        $totalCount = 0;

        foreach ($groupedPiutang as $bucket => $items) {
            $sum = array_sum(array_map(fn ($i) => (float) $i['remaining_amount'], $items));
            $cnt = count($items);
            $bucketTotals[$bucket] = [
                'count' => $cnt,
                'total_amount' => $sum,
            ];
            $grandTotal += $sum;
            $totalCount += $cnt;
        }

        return Inertia::render('Reports/ReceivablesAging', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'groupedPiutang' => $groupedPiutang,
            'bucketTotals' => $bucketTotals,
            'grandTotal' => $grandTotal,
            'totalCount' => $totalCount,
        ]);
    }

    public function receivablesCustomer(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();
        $customerType = $request->string('customer_type')->toString();

        $customersQuery = DB::table('customers')->where('total_piutang', '>', 0);
        if ($customerType !== '') {
            $customersQuery->where('customer_type', $customerType);
        }
        $customers = $customersQuery->orderByDesc('total_piutang')->get();

        $customerReceivables = [];
        foreach ($customers as $customer) {
            $allPiutang = DB::table('piutang')
                ->where('customer_id', $customer->id)
                ->where('status', '!=', 'lunas')
                ->orderBy('due_date')
                ->get();

            $filteredPiutang = $allPiutang->filter(function ($p) use ($dateFrom, $dateTo) {
                $txDate = substr((string) $p->transaction_date, 0, 10);

                return $txDate >= $dateFrom && $txDate <= $dateTo;
            })->values();

            if ($filteredPiutang->isEmpty() && $allPiutang->isEmpty()) {
                continue;
            }

            $aging = $this->buildAgingBucketsForList($allPiutang);
            $creditLimit = (float) ($customer->credit_limit ?? 0);
            $totalPiutang = (float) ($customer->total_piutang ?? 0);

            $customerReceivables[] = [
                'customer' => $customer,
                'piutang_list' => $filteredPiutang,
                'aging' => $aging,
                'total_outstanding' => $totalPiutang,
                'piutang_count' => $allPiutang->count(),
                'credit_utilization' => $creditLimit > 0 ? round(($totalPiutang / $creditLimit) * 100, 2) : 0.0,
            ];
        }

        $summary = [
            'total_customers' => count($customerReceivables),
            'total_outstanding' => array_sum(array_column($customerReceivables, 'total_outstanding')),
            'total_piutang_count' => array_sum(array_column($customerReceivables, 'piutang_count')),
        ];

        return Inertia::render('Reports/ReceivablesCustomer', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'customer_type' => $customerType,
            ],
            'customerReceivables' => $customerReceivables,
            'summary' => $summary,
        ]);
    }

    public function receivablesPayments(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();
        $customerId = $request->input('customer_id');

        $payments = $this->queryPaymentHistory($dateFrom, $dateTo, $customerId ? (int) $customerId : null);

        $byMethod = [
            'cash' => ['count' => 0, 'total' => 0.0],
            'transfer' => ['count' => 0, 'total' => 0.0],
            'check' => ['count' => 0, 'total' => 0.0],
        ];
        $totalAmount = 0.0;

        foreach ($payments as $p) {
            $amt = (float) $p->payment_amount;
            $totalAmount += $amt;
            $method = $p->payment_method ?: 'cash';
            if (isset($byMethod[$method])) {
                $byMethod[$method]['count']++;
                $byMethod[$method]['total'] += $amt;
            }
        }

        $customers = DB::table('customers')
            ->where('total_piutang', '>', 0)
            ->orderBy('name')
            ->select('id', 'name')
            ->get();

        return Inertia::render('Reports/ReceivablesPayments', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'customer_id' => $customerId ? (string) $customerId : '',
            ],
            'payments' => $payments,
            'summary' => [
                'total_payments' => $payments->count(),
                'total_amount' => $totalAmount,
                'by_method' => $byMethod,
            ],
            'customers' => $customers,
        ]);
    }

    public function exportReceivables(Request $request): HttpResponse
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();
        $reportType = $request->string('type')->toString() ?: 'all';

        $activePiutang = DB::table('piutang')->where('status', '!=', 'lunas')->get();
        $agingSummary = $this->buildAgingBucketsForList($activePiutang);

        $piutangList = DB::table('piutang')
            ->join('customers', 'piutang.customer_id', '=', 'customers.id')
            ->whereDate('piutang.transaction_date', '>=', $dateFrom)
            ->whereDate('piutang.transaction_date', '<=', $dateTo)
            ->select('piutang.*', 'customers.name as customer_name')
            ->get();

        $customers = DB::table('customers')->where('total_piutang', '>', 0)->get();
        $customerData = [];
        foreach ($customers as $customer) {
            $custPiutang = $activePiutang->where('customer_id', $customer->id);
            $customerData[] = [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_type' => $customer->customer_type,
                'total_piutang' => (float) $customer->total_piutang,
                'credit_limit' => (float) $customer->credit_limit,
                'piutang_count' => $custPiutang->count(),
                'aging' => $this->buildAgingBucketsForList($custPiutang),
            ];
        }

        $payload = [
            'generated_at' => now()->toDateTimeString(),
            'date_range' => ['from' => $dateFrom, 'to' => $dateTo],
            'report_type' => $reportType,
            'aging_summary' => $agingSummary,
            'piutang_list' => $piutangList,
            'customer_breakdown' => $customerData,
            'payment_history' => $this->queryPaymentHistory($dateFrom, $dateTo),
            'totals' => [
                'total_outstanding' => (float) $activePiutang->sum('remaining_amount'),
                'total_overdue' => $activePiutang->filter(fn ($p) => $this->calculateDaysOverdue($p->due_date) > 0)->count(),
                'total_customers_with_piutang' => $customers->count(),
            ],
        ];

        $filename = 'receivables_report_' . now()->toDateString() . '.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function queryPaymentHistory(string $dateFrom, string $dateTo, ?int $customerId = null)
    {
        $query = DB::table('piutang_payments as pp')
            ->leftJoin('piutang as p', 'p.id', '=', 'pp.piutang_id')
            ->leftJoin('customers as c', 'c.id', '=', 'p.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'pp.received_by')
            ->whereDate('pp.payment_date', '>=', $dateFrom)
            ->whereDate('pp.payment_date', '<=', $dateTo);

        if ($customerId) {
            $query->where('p.customer_id', $customerId);
        }

        return $query
            ->orderByDesc('pp.payment_date')
            ->orderByDesc('pp.created_at')
            ->select(
                'pp.*',
                'p.invoice_number',
                'p.total_amount as piutang_total',
                'p.customer_id',
                'c.name as customer_name',
                'c.phone as customer_phone',
                'u.name as received_by_name'
            )
            ->get();
    }

    private function buildAgingBucketsForList($items): array
    {
        $buckets = [
            'Current' => ['count' => 0, 'total_amount' => 0.0],
            '1-30 days' => ['count' => 0, 'total_amount' => 0.0],
            '31-60 days' => ['count' => 0, 'total_amount' => 0.0],
            '61-90 days' => ['count' => 0, 'total_amount' => 0.0],
            'Over 90 days' => ['count' => 0, 'total_amount' => 0.0],
        ];

        foreach ($items as $p) {
            $bucket = $this->getAgingBucket($this->calculateDaysOverdue($p->due_date));
            $buckets[$bucket]['count']++;
            $buckets[$bucket]['total_amount'] += (float) $p->remaining_amount;
        }

        return $buckets;
    }

    private function calculateDaysOverdue(?string $dueDate): int
    {
        if (! $dueDate) {
            return 0;
        }

        return (int) Carbon::parse($dueDate)->startOfDay()->diffInDays(now()->startOfDay(), false);
    }

    private function getAgingBucket(int $daysOverdue): string
    {
        if ($daysOverdue <= 0) {
            return 'Current';
        }
        if ($daysOverdue <= 30) {
            return '1-30 days';
        }
        if ($daysOverdue <= 60) {
            return '31-60 days';
        }
        if ($daysOverdue <= 90) {
            return '61-90 days';
        }

        return 'Over 90 days';
    }
}
