<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Piutang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AiAnalyticsController extends Controller
{
    public function index(): Response
    {
        $lowStock = Item::whereColumn('stock', '<=', 'min_stock')->count();
        $unpaidPiutang = (float) Piutang::where('status', '!=', 'lunas')->sum('remaining_amount');
        $monthlyRevenue = (float) DB::table('transactions')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('total');

        $topItems = DB::table('transaction_items')
            ->where('item_type', 'item')
            ->selectRaw('item_name, SUM(quantity) as qty_sold, SUM(subtotal) as revenue')
            ->groupBy('item_name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $insights = [
            [
                'type' => $lowStock > 0 ? 'warning' : 'success',
                'title' => $lowStock > 0 ? "{$lowStock} Sparepart Stok Menipis" : 'Stok Sparepart Aman',
                'message' => $lowStock > 0
                    ? 'Segera lakukan Purchase Order atau restok untuk menghindari kehabisan barang.'
                    : 'Semua sparepart berada di atas batas minimum stok.',
            ],
            [
                'type' => $unpaidPiutang > 0 ? 'info' : 'success',
                'title' => 'Status Piutang Pelanggan',
                'message' => 'Total piutang belum lunas saat ini sebesar Rp '.number_format($unpaidPiutang, 0, ',', '.').'.',
            ],
            [
                'type' => 'success',
                'title' => 'Omzet Bulan Berjalan',
                'message' => 'Total penjualan POS bulan ini mencapai Rp '.number_format($monthlyRevenue, 0, ',', '.').'.',
            ],
        ];

        return Inertia::render('AiAnalytics/Index', [
            'insights' => $insights,
            'topItems' => $topItems,
        ]);
    }

    public function prediction(): Response
    {
        $daily = DB::table('transactions')
            ->where('transaction_date', '>=', now()->subDays(30))
            ->selectRaw('DATE(transaction_date) as date, SUM(total) as total')
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('date')
            ->get();

        $avgDaily = $daily->count() > 0 ? (float) $daily->avg('total') : 0.0;

        return Inertia::render('AiAnalytics/Prediction', [
            'dailyHistory' => $daily,
            'avgDaily' => round($avgDaily, 0),
            'projectedNext30Days' => round($avgDaily * 30, 0),
        ]);
    }

    public function chat(): Response
    {
        return Inertia::render('AiAnalytics/Chat');
    }

    public function ask(Request $request): JsonResponse
    {
        $q = strtolower($request->string('question')->toString());

        $todaySales = (float) DB::table('transactions')->whereDate('transaction_date', now()->toDateString())->sum('total');
        $lowStockCount = Item::whereColumn('stock', '<=', 'min_stock')->count();
        $unpaidPiutang = (float) Piutang::where('status', '!=', 'lunas')->sum('remaining_amount');

        if (str_contains($q, 'stok') || str_contains($q, 'habis')) {
            $answer = "Saat ini terdapat {$lowStockCount} item dengan stok di bawah atau sama dengan batas minimum.";
        } elseif (str_contains($q, 'piutang') || str_contains($q, 'kredit')) {
            $answer = 'Total piutang aktif yang belum lunas saat ini adalah Rp '.number_format($unpaidPiutang, 0, ',', '.').'.';
        } else {
            $answer = 'Ringkasan saat ini: Penjualan POS hari ini Rp '.number_format($todaySales, 0, ',', '.').", stok menipis {$lowStockCount} item, dan piutang aktif Rp ".number_format($unpaidPiutang, 0, ',', '.').'.';
        }

        return response()->json(['answer' => $answer]);
    }
}
