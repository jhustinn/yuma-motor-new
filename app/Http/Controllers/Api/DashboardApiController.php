<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Service;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'dashboard:read')) {
            return $err;
        }

        $todayDate = now()->toDateString();
        $todayStats = Transaction::whereDate('transaction_date', $todayDate)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthStats = Transaction::whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $lowStockCount = Item::whereColumn('stock', '<=', 'min_stock')->count();

        $balances = DB::table('pos_balances')->pluck('balance', 'pos_type');

        return $this->ok([
            'today' => [
                'date' => $todayDate,
                'transactions' => (int) ($todayStats?->tx_count ?? 0),
                'revenue' => $this->formatCurrency($todayStats?->revenue ?? 0),
            ],
            'this_month' => [
                'month' => now()->format('F Y'),
                'transactions' => (int) ($monthStats?->tx_count ?? 0),
                'revenue' => $this->formatCurrency($monthStats?->revenue ?? 0),
            ],
            'alerts' => [
                'low_stock_count' => $lowStockCount,
            ],
            'pos_balances' => [
                'operasional' => $this->formatCurrency($balances['operasional'] ?? 0),
                'restok' => $this->formatCurrency($balances['restok'] ?? 0),
                'laba' => $this->formatCurrency($balances['laba'] ?? 0),
            ],
        ]);
    }

    public function salesChart(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'dashboard:read')) {
            return $err;
        }

        $days = max(1, min(60, (int) ($request->input('days') ?: 7)));
        $startDate = now()->subDays($days - 1)->toDateString();

        $rows = Transaction::whereDate('transaction_date', '>=', $startDate)
            ->selectRaw('DATE(transaction_date) as trx_date, COUNT(*) as tx_count, COALESCE(SUM(total), 0) as revenue')
            ->groupByRaw('DATE(transaction_date)')
            ->get()
            ->keyBy('trx_date');

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $row = $rows->get($date);
            $data[] = [
                'date' => $date,
                'label' => Carbon::parse($date)->format('d M'),
                'transactions' => (int) ($row?->tx_count ?? 0),
                'revenue' => (float) ($row?->revenue ?? 0),
            ];
        }

        return $this->ok($data);
    }

    public function quickStats(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'dashboard:read')) {
            return $err;
        }

        $todayStats = Transaction::whereDate('transaction_date', now()->toDateString())
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $yesterdayRevenue = (float) (Transaction::whereDate('transaction_date', now()->subDay()->toDateString())
            ->sum('total') ?? 0);

        $todayRevenue = (float) ($todayStats?->revenue ?? 0);
        $growth = $yesterdayRevenue > 0
            ? (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100
            : 0.0;

        return $this->ok([
            'today_revenue' => $this->formatCurrency($todayRevenue),
            'today_transactions' => (int) ($todayStats?->tx_count ?? 0),
            'revenue_growth' => round($growth, 1),
            'total_items' => Item::count(),
            'total_services' => Service::count(),
        ]);
    }
}
