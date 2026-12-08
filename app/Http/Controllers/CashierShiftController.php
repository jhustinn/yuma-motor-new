<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashierShiftController extends Controller
{
    public function index(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $activeShift = CashierShift::with('user:id,name')
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $liveSummary = null;
        if ($activeShift) {
            $liveSummary = $this->calculateShiftTotals($activeShift->opened_at, now(), (float) $activeShift->opening_cash);
        }

        $query = CashierShift::with('user:id,name')->orderByDesc('opened_at');
        if ($dateFrom !== '') {
            $query->whereDate('opened_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('opened_at', '<=', $dateTo);
        }

        $shifts = $query->paginate(20)->withQueryString();

        return Inertia::render('CashierShifts/Index', [
            'activeShift' => $activeShift,
            'liveSummary' => $liveSummary,
            'shifts' => $shifts,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        if (CashierShift::where('status', 'open')->exists()) {
            return back()->with('error', 'Masih ada shift kasir yang aktif. Tutup shift tersebut terlebih dahulu.');
        }

        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $prefix = 'SHF-' . now()->format('Ymd') . '-';
        $lastNum = CashierShift::where('shift_number', 'like', $prefix . '%')->orderByDesc('shift_number')->value('shift_number');
        $seq = $lastNum ? ((int) substr($lastNum, -3)) + 1 : 1;
        $shiftNumber = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        CashierShift::create([
            'shift_number' => $shiftNumber,
            'user_id' => $request->user()->id,
            'opened_at' => now(),
            'opening_cash' => $validated['opening_cash'],
            'expected_cash' => $validated['opening_cash'],
            'expected_transfer' => 0,
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Shift kasir {$shiftNumber} berhasil dibuka.");
    }

    public function close(Request $request, CashierShift $shift): RedirectResponse
    {
        if ($shift->status !== 'open') {
            return back()->with('error', 'Shift ini sudah ditutup.');
        }

        $validated = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $closedAt = now();
        $totals = $this->calculateShiftTotals($shift->opened_at, $closedAt, (float) $shift->opening_cash);
        $actualCash = round((float) $validated['actual_cash'], 2);
        $diff = round($actualCash - $totals['expected_cash'], 2);

        $shift->update([
            'closed_at' => $closedAt,
            'expected_cash' => $totals['expected_cash'],
            'expected_transfer' => $totals['expected_transfer'],
            'actual_cash' => $actualCash,
            'cash_difference' => $diff,
            'status' => 'closed',
            'notes' => $validated['notes'] ?: $shift->notes,
        ]);

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => 'close_cashier_shift',
            'module' => 'cashier_shifts',
            'description' => "Tutup shift {$shift->shift_number} — Ekspektasi Kas: {$totals['expected_cash']}, Fisik: {$actualCash}, Selisih: {$diff}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Shift {$shift->shift_number} berhasil ditutup.");
    }

    private function calculateShiftTotals(Carbon $start, Carbon $end, float $openingCash): array
    {
        $posCash = (float) DB::table('transactions')
            ->whereBetween('transaction_date', [$start, $end])
            ->where('payment_method', 'cash')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'kredit' THEN down_payment ELSE total END), 0) as amt")
            ->value('amt');

        $posTransfer = (float) DB::table('transactions')
            ->whereBetween('transaction_date', [$start, $end])
            ->where('payment_method', '!=', 'cash')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'kredit' THEN down_payment ELSE total END), 0) as amt")
            ->value('amt');

        $soCash = (float) DB::table('service_orders')
            ->whereBetween('order_date', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->where('payment_method', 'cash')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'kredit' THEN down_payment ELSE total END), 0) as amt")
            ->value('amt');

        $soTransfer = (float) DB::table('service_orders')
            ->whereBetween('order_date', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->where('payment_method', '!=', 'cash')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'kredit' THEN down_payment ELSE total END), 0) as amt")
            ->value('amt');

        $piutangCash = (float) DB::table('piutang_payments')
            ->whereBetween('created_at', [$start, $end])
            ->where('payment_method', 'cash')
            ->sum('payment_amount');

        $piutangTransfer = (float) DB::table('piutang_payments')
            ->whereBetween('created_at', [$start, $end])
            ->where('payment_method', '!=', 'cash')
            ->sum('payment_amount');

        $cashIn = $posCash + $soCash + $piutangCash;
        $transferIn = $posTransfer + $soTransfer + $piutangTransfer;

        return [
            'opening_cash' => $openingCash,
            'cash_in' => $cashIn,
            'expected_cash' => round($openingCash + $cashIn, 2),
            'expected_transfer' => round($transferIn, 2),
        ];
    }
}
