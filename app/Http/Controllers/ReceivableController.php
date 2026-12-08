<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Piutang;
use App\Services\CashflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ReceivableController extends Controller
{
    public function __construct(
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $receivables = Piutang::query()
            ->with('customer:id,name,phone,customer_type')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where('invoice_number', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'ilike', "%{$search}%"));
            })
            ->orderByRaw("CASE WHEN status = 'lunas' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Receivables/Index', [
            'receivables' => $receivables,
            'summary' => function () {
                $unpaidRows = Piutang::where('status', '!=', 'lunas')->get(['remaining_amount', 'due_date']);
                $aging = [
                    'Current' => ['count' => 0, 'total_amount' => 0.0],
                    '1-30 days' => ['count' => 0, 'total_amount' => 0.0],
                    '31-60 days' => ['count' => 0, 'total_amount' => 0.0],
                    '61-90 days' => ['count' => 0, 'total_amount' => 0.0],
                    'Over 90 days' => ['count' => 0, 'total_amount' => 0.0],
                ];
                $overdueCount = 0;
                $totalUnpaid = 0.0;

                foreach ($unpaidRows as $row) {
                    $amt = (float) $row->remaining_amount;
                    $totalUnpaid += $amt;
                    $daysOver = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($row->due_date)->startOfDay(), false) * -1;
                    if ($daysOver <= 0) {
                        $aging['Current']['count']++;
                        $aging['Current']['total_amount'] += $amt;
                    } else {
                        $overdueCount++;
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

                return [
                    'total_unpaid' => $totalUnpaid,
                    'overdue_count' => $overdueCount,
                    'active_count' => $unpaidRows->count(),
                    'aging' => $aging,
                ];
            },
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function recordPayment(Request $request, Piutang $piutang): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'payment_amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            DB::transaction(function () use ($piutang, $validated, $request) {
                $locked = Piutang::whereKey($piutang->id)->lockForUpdate()->firstOrFail();
                $payAmount = min((float) $validated['payment_amount'], (float) $locked->remaining_amount);

                if ($payAmount <= 0) {
                    throw new \RuntimeException('Piutang ini sudah lunas.');
                }

                $newPaid = round((float) $locked->paid_amount + $payAmount, 2);
                $newRemaining = round(max(0, (float) $locked->remaining_amount - $payAmount), 2);
                $newStatus = $newRemaining <= 0 ? 'lunas' : 'belum_lunas';

                $locked->update([
                    'paid_amount' => $newPaid,
                    'remaining_amount' => $newRemaining,
                    'status' => $newStatus,
                ]);

                $paymentId = DB::table('piutang_payments')->insertGetId([
                    'piutang_id' => $locked->id,
                    'payment_date' => $validated['payment_date'],
                    'payment_amount' => $payAmount,
                    'payment_method' => $validated['payment_method'],
                    'remaining_after_payment' => $newRemaining,
                    'notes' => $validated['notes'] ?? null,
                    'received_by' => $request->user()?->id,
                    'created_at' => now(),
                ]);

                Customer::whereKey($locked->customer_id)->decrement('total_piutang', $payAmount);

                $this->cashflowService->addBalance(
                    posType: 'operasional',
                    amount: $payAmount,
                    description: "Pembayaran piutang {$locked->invoice_number}",
                    referenceType: 'piutang_payment',
                    referenceId: $locked->id,
                    userId: $request->user()?->id
                );

                app(\App\Services\AccountingService::class)->recordPiutangPayment($paymentId);
            });

            app(\App\Services\NotificationService::class)->notify(
                title: "Pembayaran Piutang: {$piutang->invoice_number}",
                message: 'Pembayaran Rp ' . number_format((float) $validated['payment_amount'], 0, ',', '.') . ' dicatat.',
                type: 'success',
                category: 'receivable',
                url: '/receivables',
                referenceType: 'piutang',
                referenceId: $piutang->id,
                actorId: $request->user()?->id
            );

            return back()->with('success', 'Pembayaran piutang berhasil dicatat.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
