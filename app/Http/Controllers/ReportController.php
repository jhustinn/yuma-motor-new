<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        $salesSummary = DB::table('transactions')
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total, COALESCE(SUM(subtotal_items), 0) as total_items, COALESCE(SUM(subtotal_services), 0) as total_services')
            ->first();

        $soSummary = DB::table('service_orders')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->first();

        $hppPos = DB::table('transaction_items')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->whereDate('transactions.transaction_date', '>=', $dateFrom)
            ->whereDate('transactions.transaction_date', '<=', $dateTo)
            ->selectRaw('COALESCE(SUM(transaction_items.hpp * transaction_items.quantity), 0) as total_hpp')
            ->value('total_hpp');

        $totalExpenses = DB::table('expenses')
            ->whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->sum('amount');

        $stockValuation = DB::table('items')
            ->selectRaw('COALESCE(SUM(stock * hpp), 0) as hpp_value, COALESCE(SUM(stock * harga_ecer), 0) as retail_value, COALESCE(SUM(stock), 0) as total_qty')
            ->first();

        $piutangAging = DB::table('piutang')
            ->join('customers', 'piutang.customer_id', '=', 'customers.id')
            ->where('piutang.status', '!=', 'lunas')
            ->orderBy('piutang.due_date')
            ->select('piutang.id', 'piutang.invoice_number', 'piutang.due_date', 'piutang.remaining_amount', 'customers.name as customer_name')
            ->get();

        $grossRevenue = (float) ($salesSummary->total ?? 0) + (float) ($soSummary->total ?? 0);
        $grossProfit = $grossRevenue - (float) $hppPos;
        $netProfit = $grossProfit - (float) $totalExpenses;

        return Inertia::render('Reports/Index', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'summary' => [
                'pos_count' => (int) ($salesSummary->count ?? 0),
                'pos_total' => (float) ($salesSummary->total ?? 0),
                'so_count' => (int) ($soSummary->count ?? 0),
                'so_total' => (float) ($soSummary->total ?? 0),
                'gross_revenue' => $grossRevenue,
                'total_hpp' => (float) $hppPos,
                'gross_profit' => $grossProfit,
                'total_expenses' => (float) $totalExpenses,
                'net_profit' => $netProfit,
            ],
            'stockValuation' => [
                'hpp_value' => (float) ($stockValuation->hpp_value ?? 0),
                'retail_value' => (float) ($stockValuation->retail_value ?? 0),
                'total_qty' => (int) ($stockValuation->total_qty ?? 0),
            ],
            'piutangAging' => $piutangAging,
        ]);
    }
}
