<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Piutang;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\CashflowService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TransactionController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString() ?: 'all'; // all | pos | service_order
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();
        $search = $request->string('search')->toString();
        $paymentStatus = $request->string('payment_status')->toString();

        $posQuery = DB::table('transactions')
            ->selectRaw("id, 'pos' as source, invoice_number, transaction_date, customer_name, customer_type, vehicle_info, subtotal_items as parts_total, subtotal_services, total, payment_method, payment_status")
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->when($paymentStatus !== '', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'ilike', "%{$search}%")
                        ->orWhere('customer_name', 'ilike', "%{$search}%")
                        ->orWhere('vehicle_info', 'ilike', "%{$search}%");
                });
            });

        $soQuery = DB::table('service_orders')
            ->selectRaw("id, 'service_order' as source, wo_number as invoice_number, order_date as transaction_date, customer_name, customer_type, CONCAT(vehicle_plate, CASE WHEN vehicle_type IS NOT NULL AND vehicle_type != '' THEN CONCAT(' - ', vehicle_type) ELSE '' END) as vehicle_info, subtotal_parts as parts_total, subtotal_services, total, payment_method, payment_status")
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->when($paymentStatus !== '', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('wo_number', 'ilike', "%{$search}%")
                        ->orWhere('customer_name', 'ilike', "%{$search}%")
                        ->orWhere('vehicle_plate', 'ilike', "%{$search}%");
                });
            });

        if ($type === 'pos') {
            $unionQuery = $posQuery;
        } elseif ($type === 'service_order') {
            $unionQuery = $soQuery;
        } else {
            $unionQuery = $posQuery->unionAll($soQuery);
        }

        $transactions = DB::query()
            ->fromSub($unionQuery, 'combined')
            ->orderByDesc('transaction_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => [
                'type' => $type,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'search' => $search,
                'payment_status' => $paymentStatus,
            ],
        ]);
    }

    public function pos(): Response
    {
        return Inertia::render('Transactions/Pos', [
            'items' => Item::orderBy('name')->get([
                'id', 'code', 'name', 'unit', 'hpp', 'harga_ecer', 'harga_bengkel', 'stock',
            ]),
            'services' => Service::orderBy('name')->get([
                'id', 'code', 'name', 'hpp_per_jam', 'harga_jual',
            ]),
            'customers' => Customer::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'customer_type', 'vehicle_info', 'credit_limit', 'total_piutang']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'customer_type' => ['required', 'in:biasa,bengkel'],
            'vehicle_info' => ['nullable', 'string', 'max:100'],
            'discount_type' => ['required', 'in:none,rupiah,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'payment_status' => ['required', 'in:lunas,kredit'],
            'payment_amount' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:item,service'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($validated['payment_status'] === 'kredit' && empty($validated['customer_id'])) {
            return back()->withErrors(['customer_id' => 'Transaksi kredit wajib memilih pelanggan terdaftar.']);
        }

        try {
            $transaction = DB::transaction(function () use ($validated, $request) {
                $subtotalItems = 0.0;
                $subtotalServices = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $line) {
                    $qty = (int) $line['quantity'];
                    if ($line['item_type'] === 'item') {
                        $item = Item::findOrFail($line['item_id']);
                        $price = $validated['customer_type'] === 'bengkel' ? $item->harga_bengkel : $item->harga_ecer;
                        $lineSubtotal = $price * $qty;
                        $subtotalItems += $lineSubtotal;
                        $preparedItems[] = [
                            'item_type' => 'item',
                            'item_id' => $item->id,
                            'item_code' => $item->code,
                            'item_name' => $item->name,
                            'quantity' => $qty,
                            'hpp' => $item->hpp,
                            'price' => $price,
                            'subtotal' => $lineSubtotal,
                        ];
                    } else {
                        $service = Service::findOrFail($line['item_id']);
                        $price = $service->harga_jual;
                        $lineSubtotal = $price * $qty;
                        $subtotalServices += $lineSubtotal;
                        $preparedItems[] = [
                            'item_type' => 'service',
                            'item_id' => $service->id,
                            'item_code' => $service->code,
                            'item_name' => $service->name,
                            'quantity' => $qty,
                            'hpp' => $service->hpp_per_jam,
                            'price' => $price,
                            'subtotal' => $lineSubtotal,
                        ];
                    }
                }

                $subtotal = $subtotalItems + $subtotalServices;
                $discountValue = (float) ($validated['discount_value'] ?? 0);
                $discountAmount = match ($validated['discount_type']) {
                    'rupiah' => min($subtotal, $discountValue),
                    'percent' => min($subtotal, $subtotal * ($discountValue / 100)),
                    default => 0.0,
                };
                $total = max(0, $subtotal - $discountAmount);

                $isCredit = $validated['payment_status'] === 'kredit';
                $dp = $isCredit ? min($total, (float) ($validated['down_payment'] ?? 0)) : 0.0;
                $paymentAmount = $isCredit ? $dp : (float) $validated['payment_amount'];
                $paymentChange = $isCredit ? 0.0 : max(0, $paymentAmount - $total);

                $invoiceNumber = $this->generateInvoiceNumber();
                $userId = $request->user()?->id;

                $trx = Transaction::create([
                    'invoice_number' => $invoiceNumber,
                    'transaction_date' => now(),
                    'customer_id' => $validated['customer_id'] ?? null,
                    'customer_name' => $validated['customer_name'] ?: 'Umum',
                    'customer_phone' => $validated['customer_phone'] ?? null,
                    'customer_type' => $validated['customer_type'],
                    'vehicle_info' => $validated['vehicle_info'] ?? null,
                    'subtotal_items' => $subtotalItems,
                    'subtotal_services' => $subtotalServices,
                    'subtotal' => $subtotal,
                    'discount_type' => $validated['discount_type'],
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'total' => $total,
                    'payment_amount' => $paymentAmount,
                    'payment_change' => $paymentChange,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $validated['payment_status'],
                    'down_payment' => $dp,
                    'due_date' => $isCredit ? ($validated['due_date'] ?? now()->addDays(30)->toDateString()) : null,
                    'user_id' => $userId,
                ]);

                foreach ($preparedItems as $itemData) {
                    TransactionItem::create([
                        'transaction_id' => $trx->id,
                        ...$itemData,
                    ]);

                    if ($itemData['item_type'] === 'item') {
                        $this->inventoryService->adjustStock(
                            itemId: $itemData['item_id'],
                            movementType: 'out',
                            quantity: $itemData['quantity'],
                            referenceType: 'transaction',
                            referenceId: $trx->id,
                            notes: "Penjualan POS {$invoiceNumber}",
                            userId: $userId,
                            updateLastSaleDate: true
                        );
                    }
                }

                $this->cashflowService->allocateRevenue(
                    referenceType: 'transaction',
                    referenceId: $trx->id,
                    paymentStatus: $trx->payment_status,
                    paidAmount: $dp,
                    items: $preparedItems,
                    userId: $userId
                );

                if ($isCredit) {
                    $remaining = max(0, $total - $dp);
                    Piutang::create([
                        'customer_id' => $trx->customer_id,
                        'reference_type' => 'transaction',
                        'reference_id' => $trx->id,
                        'invoice_number' => $invoiceNumber,
                        'transaction_date' => now()->toDateString(),
                        'due_date' => $trx->due_date,
                        'total_amount' => $total,
                        'down_payment' => $dp,
                        'paid_amount' => $dp,
                        'remaining_amount' => $remaining,
                        'status' => $remaining <= 0 ? 'lunas' : 'belum_lunas',
                        'created_by' => $userId,
                    ]);

                    Customer::whereKey($trx->customer_id)->increment('total_piutang', $remaining);
                }

                return $trx;
            });

            app(\App\Services\AccountingService::class)->recordPosTransaction($transaction->id);

            app(\App\Services\NotificationService::class)->notify(
                title: "Transaksi Baru: {$transaction->invoice_number}",
                message: 'Total Rp ' . number_format((float) $transaction->total, 0, ',', '.') . ($transaction->customer_name ? " • {$transaction->customer_name}" : ''),
                type: 'success',
                category: 'transaction',
                url: "/transactions/{$transaction->id}",
                referenceType: 'transaction',
                referenceId: $transaction->id,
                actorId: $request->user()?->id
            );

            return redirect()->route('transactions.show', $transaction->id)
                ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show(Transaction $transaction): Response
    {
        $transaction->load(['items', 'customer', 'user:id,name']);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction,
        ]);
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV'.now()->format('Ymd');
        $count = Transaction::whereDate('transaction_date', now()->toDateString())->count() + 1;

        return sprintf('%s-%04d', $prefix, $count);
    }
}
