<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PayableController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $supplierId = $request->input('supplier_id');
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        // Mark overdue payables automatically
        SupplierPayable::where('status', 'belum_lunas')
            ->whereDate('due_date', '<', now()->toDateString())
            ->where('remaining_amount', '>', 0)
            ->update(['status' => 'overdue']);

        $query = SupplierPayable::with(['supplier:id,name,phone', 'purchaseOrder:id,po_number'])
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 0 WHEN status = 'belum_lunas' THEN 1 ELSE 2 END")
            ->orderBy('due_date');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }
        if ($dateFrom !== '') {
            $query->whereDate('payable_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('payable_date', '<=', $dateTo);
        }

        $payables = $query->paginate(20)->withQueryString();

        return Inertia::render('Payables/Index', [
            'payables' => $payables,
            'summary' => function () {
                $activeAll = SupplierPayable::where('status', '!=', 'lunas')->get();
                $today = now()->toDateString();
                $overdue = $activeAll->filter(fn ($p) => $p->due_date && $p->due_date->toDateString() < $today);

                return [
                    'total_outstanding' => (float) $activeAll->sum('remaining_amount'),
                    'count_unpaid' => $activeAll->count(),
                    'total_overdue' => (float) $overdue->sum('remaining_amount'),
                    'count_overdue' => $overdue->count(),
                ];
            },
            'suppliers' => fn () => Supplier::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $status,
                'supplier_id' => $supplierId ? (string) $supplierId : '',
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoice_number' => ['required', 'string', 'max:60'],
            'payable_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:payable_date'],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $payable = SupplierPayable::create([
            'supplier_id' => $validated['supplier_id'],
            'invoice_number' => $validated['invoice_number'],
            'payable_date' => $validated['payable_date'],
            'due_date' => $validated['due_date'],
            'total_amount' => $validated['total_amount'],
            'paid_amount' => 0,
            'remaining_amount' => $validated['total_amount'],
            'status' => Carbon::parse($validated['due_date'])->isPast() ? 'overdue' : 'belum_lunas',
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        $inventoryId = $this->accountingService->accountId('1-1301');
        $apId = $this->accountingService->accountId('2-1101');
        if ($inventoryId && $apId) {
            $this->accountingService->createJournal(
                $validated['payable_date'],
                "Tagihan Supplier {$payable->invoice_number}",
                [
                    ['account_id' => $inventoryId, 'debit' => (float) $validated['total_amount'], 'credit' => 0, 'memo' => 'Pembelian supplier'],
                    ['account_id' => $apId, 'debit' => 0, 'credit' => (float) $validated['total_amount'], 'memo' => 'Utang usaha'],
                ],
                'supplier_payable',
                $payable->id,
                $request->user()?->id
            );
        }

        return back()->with('success', "Utang supplier {$payable->invoice_number} berhasil dicatat.");
    }

    public function recordPayment(Request $request, SupplierPayable $payable): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'payment_amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            DB::transaction(function () use ($request, $payable, $validated) {
                $locked = SupplierPayable::lockForUpdate()->findOrFail($payable->id);
                $payAmount = min((float) $validated['payment_amount'], (float) $locked->remaining_amount);

                if ($payAmount <= 0) {
                    throw new \RuntimeException('Utang supplier ini sudah lunas.');
                }

                $newPaid = round((float) $locked->paid_amount + $payAmount, 2);
                $newRemaining = round(max(0, (float) $locked->remaining_amount - $payAmount), 2);
                $newStatus = $newRemaining <= 0
                    ? 'lunas'
                    : ($locked->due_date && $locked->due_date->isPast() ? 'overdue' : 'belum_lunas');

                $locked->update([
                    'paid_amount' => $newPaid,
                    'remaining_amount' => $newRemaining,
                    'status' => $newStatus,
                ]);

                $paymentId = DB::table('supplier_payable_payments')->insertGetId([
                    'supplier_payable_id' => $locked->id,
                    'payment_date' => $validated['payment_date'],
                    'payment_amount' => $payAmount,
                    'payment_method' => $validated['payment_method'],
                    'remaining_after_payment' => $newRemaining,
                    'notes' => $validated['notes'] ?? null,
                    'paid_by' => $request->user()?->id,
                    'created_at' => now(),
                ]);

                $this->accountingService->recordSupplierPayment($paymentId);
            });

            return back()->with('success', 'Pembayaran utang supplier berhasil dicatat & dijurnal otomatis.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
