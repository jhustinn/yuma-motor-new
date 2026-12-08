<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Piutang;
use App\Services\AccountingService;
use App\Services\CashflowService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReceivablesApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $this->refreshOverdueStatus();

        $status = $request->string('status')->toString();
        $customerId = $request->integer('customer_id');
        $limit = max(1, min(200, (int) ($request->input('limit') ?: 50)));

        $rows = Piutang::query()
            ->with('customer:id,name,phone')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($customerId > 0, fn ($q) => $q->where('customer_id', $customerId))
            ->orderBy('due_date')
            ->limit($limit)
            ->get();

        $formatted = $rows->map(fn (Piutang $p) => $this->formatPiutang($p))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function summary(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $this->refreshOverdueStatus();

        $unpaid = Piutang::where('status', '!=', 'lunas')->get(['remaining_amount', 'due_date']);
        $aging = [
            'current' => ['count' => 0, 'amount' => 0.0],
            '1_30_days' => ['count' => 0, 'amount' => 0.0],
            '31_60_days' => ['count' => 0, 'amount' => 0.0],
            '61_90_days' => ['count' => 0, 'amount' => 0.0],
            'over_90_days' => ['count' => 0, 'amount' => 0.0],
        ];

        $totalAmount = 0.0;
        $overdueCount = 0;

        foreach ($unpaid as $row) {
            $amt = (float) $row->remaining_amount;
            $totalAmount += $amt;
            $daysOver = $this->daysOverdue($row->due_date);

            if ($daysOver <= 0) {
                $aging['current']['count']++;
                $aging['current']['amount'] += $amt;
            } else {
                $overdueCount++;
                if ($daysOver <= 30) {
                    $aging['1_30_days']['count']++;
                    $aging['1_30_days']['amount'] += $amt;
                } elseif ($daysOver <= 60) {
                    $aging['31_60_days']['count']++;
                    $aging['31_60_days']['amount'] += $amt;
                } elseif ($daysOver <= 90) {
                    $aging['61_90_days']['count']++;
                    $aging['61_90_days']['amount'] += $amt;
                } else {
                    $aging['over_90_days']['count']++;
                    $aging['over_90_days']['amount'] += $amt;
                }
            }
        }

        return $this->ok([
            'total_amount' => $this->formatCurrency($totalAmount),
            'total_count' => $unpaid->count(),
            'overdue_count' => $overdueCount,
            'aging' => [
                'current' => ['count' => $aging['current']['count'], 'amount' => $this->formatCurrency($aging['current']['amount'])],
                '1_30_days' => ['count' => $aging['1_30_days']['count'], 'amount' => $this->formatCurrency($aging['1_30_days']['amount'])],
                '31_60_days' => ['count' => $aging['31_60_days']['count'], 'amount' => $this->formatCurrency($aging['31_60_days']['amount'])],
                '61_90_days' => ['count' => $aging['61_90_days']['count'], 'amount' => $this->formatCurrency($aging['61_90_days']['amount'])],
                'over_90_days' => ['count' => $aging['over_90_days']['count'], 'amount' => $this->formatCurrency($aging['over_90_days']['amount'])],
            ],
        ]);
    }

    public function overdue(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $this->refreshOverdueStatus();

        $rows = Piutang::with('customer:id,name,phone')
            ->where('status', '!=', 'lunas')
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get();

        $formatted = $rows->map(fn (Piutang $p) => $this->formatPiutang($p))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $piutang = Piutang::with('customer:id,name,phone')->find($id);
        if (! $piutang) {
            return $this->fail('Piutang tidak ditemukan', 404);
        }

        return $this->ok($this->formatPiutang($piutang, true));
    }

    public function byCustomer(Request $request, int $customerId): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $customer = Customer::find($customerId);
        if (! $customer) {
            return $this->fail('Customer tidak ditemukan', 404);
        }

        $outstandingOnly = $request->boolean('outstanding_only');

        $list = Piutang::with('customer:id,name,phone')
            ->where('customer_id', $customerId)
            ->when($outstandingOnly, fn ($q) => $q->where('status', '!=', 'lunas'))
            ->orderBy('due_date')
            ->get();

        $allCustomer = Piutang::where('customer_id', $customerId)->get();

        $formatted = $list->map(fn (Piutang $p) => $this->formatPiutang($p))->values();

        return $this->ok([
            'customer' => [
                'id' => (int) $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'credit_limit' => $this->formatCurrency($customer->credit_limit),
                'total_piutang' => $this->formatCurrency($customer->total_piutang),
            ],
            'summary' => [
                'total_count' => $allCustomer->count(),
                'outstanding_count' => $allCustomer->where('status', '!=', 'lunas')->count(),
                'paid_count' => $allCustomer->where('status', 'lunas')->count(),
                'total_amount' => $this->formatCurrency($allCustomer->sum('total_amount')),
                'total_paid' => $this->formatCurrency($allCustomer->sum('paid_amount')),
                'total_remaining' => $this->formatCurrency($allCustomer->sum('remaining_amount')),
            ],
            'piutang_list' => $formatted,
        ], '', 200, ['total' => $formatted->count()]);
    }

    public function recordPayment(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:write')) {
            return $err;
        }

        $piutang = Piutang::find($id);
        if (! $piutang) {
            return $this->fail('Piutang tidak ditemukan', 404);
        }

        if ($piutang->status === 'lunas') {
            return $this->fail('Piutang sudah lunas', 400);
        }

        $paymentAmount = (float) $request->input('payment_amount', 0);
        if ($paymentAmount <= 0) {
            return $this->fail('Jumlah pembayaran harus lebih dari 0', 400);
        }

        if ($paymentAmount > (float) $piutang->remaining_amount) {
            return $this->fail('Jumlah pembayaran melebihi sisa piutang (Rp ' . number_format((float) $piutang->remaining_amount, 0, ',', '.') . ')', 400);
        }

        $paymentDate = (string) ($request->input('payment_date') ?: now()->toDateString());
        $paymentMethod = in_array($request->input('payment_method'), ['cash', 'transfer'], true)
            ? (string) $request->input('payment_method')
            : 'cash';

        try {
            $updated = DB::transaction(function () use ($request, $piutang, $paymentAmount, $paymentDate, $paymentMethod) {
                $locked = Piutang::whereKey($piutang->id)->lockForUpdate()->firstOrFail();
                $newPaid = round((float) $locked->paid_amount + $paymentAmount, 2);
                $newRemaining = round(max(0.0, (float) $locked->remaining_amount - $paymentAmount), 2);
                $newStatus = $newRemaining <= 0 ? 'lunas' : 'belum_lunas';

                $locked->update([
                    'paid_amount' => $newPaid,
                    'remaining_amount' => $newRemaining,
                    'status' => $newStatus,
                ]);

                $paymentId = DB::table('piutang_payments')->insertGetId([
                    'piutang_id' => $locked->id,
                    'payment_date' => $paymentDate,
                    'payment_amount' => $paymentAmount,
                    'payment_method' => $paymentMethod,
                    'remaining_after_payment' => $newRemaining,
                    'notes' => $request->input('notes') ?: null,
                    'received_by' => $request->user()?->id,
                    'created_at' => now(),
                ]);

                Customer::whereKey($locked->customer_id)->decrement('total_piutang', $paymentAmount);

                $this->cashflowService->addBalance(
                    posType: 'operasional',
                    amount: $paymentAmount,
                    description: "Pembayaran piutang {$locked->invoice_number}",
                    referenceType: 'piutang_payment',
                    referenceId: $locked->id,
                    userId: $request->user()?->id
                );

                app(AccountingService::class)->recordPiutangPayment($paymentId);

                return $locked->fresh();
            });

            $this->logApiActivity($request, 'payment', 'piutang', "Pembayaran {$updated->invoice_number}: Rp " . number_format($paymentAmount, 0, ',', '.'));

            app(\App\Services\NotificationService::class)->notify(
                title: "Bayar Piutang Mobile: {$updated->invoice_number}",
                message: 'Pembayaran Rp ' . number_format($paymentAmount, 0, ',', '.') . ' dicatat via Mobile App.',
                type: 'success',
                category: 'receivable',
                url: '/receivables',
                referenceType: 'piutang',
                referenceId: $updated->id,
                actorId: $request->user()?->id
            );

            return $this->ok([
                'piutang_id' => (int) $updated->id,
                'payment_amount' => $this->formatCurrency($paymentAmount),
                'remaining_amount' => $this->formatCurrency($updated->remaining_amount),
                'new_status' => $updated->status,
                'is_paid_off' => $updated->status === 'lunas',
            ], 'Pembayaran piutang berhasil dicatat');
        } catch (Throwable $e) {
            return $this->fail($e->getMessage(), 400);
        }
    }

    public function paymentHistory(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'receivables:read')) {
            return $err;
        }

        $piutang = Piutang::with('customer:id,name,phone')->find($id);
        if (! $piutang) {
            return $this->fail('Piutang tidak ditemukan', 404);
        }

        $payments = $this->loadPayments($id);

        return $this->ok([
            'piutang' => $this->formatPiutang($piutang),
            'payments' => $payments,
        ], '', 200, ['total' => count($payments)]);
    }

    private function refreshOverdueStatus(): void
    {
        Piutang::where('status', 'belum_lunas')
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);
    }

    private function daysOverdue(mixed $dueDate): int
    {
        if (! $dueDate) {
            return 0;
        }

        return (int) (now()->startOfDay()->diffInDays(Carbon::parse($dueDate)->startOfDay(), false) * -1);
    }

    private function loadPayments(int $piutangId): array
    {
        return DB::table('piutang_payments as pp')
            ->leftJoin('users as u', 'u.id', '=', 'pp.received_by')
            ->where('pp.piutang_id', $piutangId)
            ->orderByDesc('pp.payment_date')
            ->orderByDesc('pp.id')
            ->select('pp.*', 'u.name as received_by_name')
            ->get()
            ->map(fn ($payment) => [
                'id' => (int) $payment->id,
                'payment_date' => $payment->payment_date,
                'payment_amount' => $this->formatCurrency($payment->payment_amount),
                'payment_method' => $payment->payment_method,
                'remaining_after' => $this->formatCurrency($payment->remaining_after_payment),
                'notes' => $payment->notes,
                'received_by' => $payment->received_by_name,
                'created_at' => $payment->created_at,
            ])
            ->values()
            ->all();
    }

    private function formatPiutang(Piutang $p, bool $detailed = false): array
    {
        $daysOver = $p->status === 'lunas' ? 0 : max(0, $this->daysOverdue($p->due_date));
        $bucket = $daysOver === 0
            ? 'Current'
            : ($daysOver <= 30 ? '1-30 days' : ($daysOver <= 60 ? '31-60 days' : ($daysOver <= 90 ? '61-90 days' : 'Over 90 days')));

        $labels = [
            'belum_lunas' => 'Belum Lunas',
            'overdue' => 'Jatuh Tempo',
            'lunas' => 'Lunas',
        ];

        $data = [
            'id' => (int) $p->id,
            'invoice_number' => $p->invoice_number,
            'customer_name' => $p->customer?->name,
            'customer_phone' => $p->customer?->phone,
            'transaction_date' => $p->transaction_date?->toDateString(),
            'due_date' => $p->due_date?->toDateString(),
            'total_amount' => $this->formatCurrency($p->total_amount),
            'paid_amount' => $this->formatCurrency($p->paid_amount),
            'remaining_amount' => $this->formatCurrency($p->remaining_amount),
            'status' => $p->status,
            'status_label' => $labels[$p->status] ?? $p->status,
            'days_overdue' => $daysOver,
            'aging_bucket' => $bucket,
            'is_overdue' => $daysOver > 0 && $p->status !== 'lunas',
        ];

        if ($detailed) {
            $data['customer_id'] = (int) $p->customer_id;
            $data['reference_type'] = $p->reference_type;
            $data['reference_id'] = (int) $p->reference_id;
            $data['down_payment'] = $this->formatCurrency($p->down_payment);
            $data['created_at'] = $p->created_at?->toDateTimeString();
            $data['updated_at'] = $p->updated_at?->toDateTimeString();
            $data['payments'] = $this->loadPayments($p->id);
        }

        return $data;
    }
}
