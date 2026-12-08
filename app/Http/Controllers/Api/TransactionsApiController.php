<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\AccountingService;
use App\Services\CashflowService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionsApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'transactions:read')) {
            return $err;
        }

        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();
        $limit = max(1, min(200, (int) ($request->input('limit') ?: 50)));

        $transactions = Transaction::query()
            ->with('user:id,name')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $formatted = $transactions->map(fn (Transaction $trx) => $this->formatTransaction($trx))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function today(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'transactions:read')) {
            return $err;
        }

        $today = now()->toDateString();
        $summary = Transaction::whereDate('transaction_date', $today)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(subtotal_items), 0) as total_items, COALESCE(SUM(subtotal_services), 0) as total_services, COALESCE(SUM(total), 0) as total_revenue')
            ->first();

        return $this->ok([
            'date' => $today,
            'transaction_count' => (int) ($summary?->tx_count ?? 0),
            'total_items' => $this->formatCurrency($summary?->total_items ?? 0),
            'total_services' => $this->formatCurrency($summary?->total_services ?? 0),
            'total_revenue' => $this->formatCurrency($summary?->total_revenue ?? 0),
        ]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'transactions:read')) {
            return $err;
        }

        $trx = Transaction::with(['items', 'user:id,name'])->find($id);
        if (! $trx) {
            return $this->fail('Transaksi tidak ditemukan', 404);
        }

        return $this->ok($this->formatTransaction($trx, true));
    }

    public function store(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'transactions:write')) {
            return $err;
        }

        $itemsInput = $request->input('items');
        $paymentAmount = $request->input('payment_amount');
        $paymentMethod = $request->input('payment_method');

        if (! is_array($itemsInput) || empty($itemsInput) || $paymentAmount === null || ! $paymentMethod) {
            return $this->fail('Field wajib diisi: items, payment_amount, payment_method', 400);
        }

        try {
            $result = DB::transaction(function () use ($request, $itemsInput, $paymentAmount, $paymentMethod) {
                $prefix = 'INV-' . now()->format('Ymd') . '-';
                $lastInv = Transaction::where('invoice_number', 'like', $prefix . '%')
                    ->orderByDesc('invoice_number')
                    ->value('invoice_number');
                $nextNum = $lastInv ? ((int) substr($lastInv, -4)) + 1 : 1;
                $invoiceNumber = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

                $prepared = [];
                $subtotalItems = 0.0;
                $subtotalServices = 0.0;

                foreach ($itemsInput as $row) {
                    if (! isset($row['item_id'], $row['quantity'], $row['item_type'])) {
                        throw new \InvalidArgumentException('Format item tidak valid');
                    }

                    $type = (string) $row['item_type'];
                    $id = (int) $row['item_id'];
                    $qty = max(1, (int) $row['quantity']);

                    if ($type === 'item') {
                        $item = Item::whereKey($id)->lockForUpdate()->first();
                        if (! $item) {
                            throw new \InvalidArgumentException("Item dengan ID {$id} tidak ditemukan");
                        }
                        if ((int) $item->stock < $qty) {
                            throw new \InvalidArgumentException("Stok {$item->name} tidak mencukupi (tersedia: {$item->stock})");
                        }

                        $price = isset($row['price']) ? (float) $row['price'] : (float) $item->harga_ecer;
                        $lineSubtotal = $price * $qty;
                        $subtotalItems += $lineSubtotal;

                        $prepared[] = [
                            'item_type' => 'item',
                            'item_id' => $item->id,
                            'item_code' => $item->code,
                            'item_name' => $item->name,
                            'quantity' => $qty,
                            'hpp' => (float) $item->hpp,
                            'price' => $price,
                            'subtotal' => $lineSubtotal,
                        ];
                    } else {
                        $service = Service::find($id);
                        if (! $service) {
                            throw new \InvalidArgumentException("Jasa dengan ID {$id} tidak ditemukan");
                        }

                        $price = isset($row['price']) ? (float) $row['price'] : (float) $service->harga_jual;
                        $lineSubtotal = $price * $qty;
                        $subtotalServices += $lineSubtotal;

                        $prepared[] = [
                            'item_type' => 'service',
                            'item_id' => $service->id,
                            'item_code' => $service->code,
                            'item_name' => $service->name,
                            'quantity' => $qty,
                            'hpp' => (float) ($service->hpp_per_jam ?? 0),
                            'price' => $price,
                            'subtotal' => $lineSubtotal,
                        ];
                    }
                }

                $subtotal = $subtotalItems + $subtotalServices;
                $discountAmount = max(0.0, (float) ($request->input('discount_amount') ?? 0));
                $total = max(0.0, $subtotal - $discountAmount);
                $paid = (float) $paymentAmount;

                if ($paid < $total) {
                    throw new \InvalidArgumentException('Pembayaran kurang dari total');
                }

                $trx = Transaction::create([
                    'invoice_number' => $invoiceNumber,
                    'transaction_date' => now(),
                    'customer_name' => $request->input('customer_name') ?: null,
                    'customer_phone' => $request->input('customer_phone') ?: null,
                    'customer_id' => $request->input('customer_id') ?: null,
                    'customer_type' => $request->input('customer_type') ?: 'regular',
                    'vehicle_info' => $request->input('vehicle_info') ?: null,
                    'subtotal_items' => $subtotalItems,
                    'subtotal_services' => $subtotalServices,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? 'nominal' : null,
                    'discount_value' => $discountAmount,
                    'discount_amount' => $discountAmount,
                    'total' => $total,
                    'payment_amount' => $paid,
                    'payment_change' => max(0, $paid - $total),
                    'payment_method' => (string) $paymentMethod,
                    'payment_status' => 'lunas',
                    'user_id' => $request->user()?->id,
                ]);

                foreach ($prepared as $line) {
                    TransactionItem::create([
                        'transaction_id' => $trx->id,
                        ...$line,
                    ]);

                    if ($line['item_type'] === 'item') {
                        $this->inventoryService->adjustStock(
                            itemId: $line['item_id'],
                            movementType: 'out',
                            quantity: $line['quantity'],
                            referenceType: 'transaction',
                            referenceId: $trx->id,
                            notes: "Penjualan {$invoiceNumber}",
                            userId: $request->user()?->id,
                            updateLastSaleDate: true
                        );
                    }
                }

                $this->cashflowService->allocateRevenue(
                    referenceType: 'transaction',
                    referenceId: $trx->id,
                    paymentStatus: 'lunas',
                    paidAmount: $total,
                    items: $prepared,
                    userId: $request->user()?->id
                );

                return $trx;
            });

            app(AccountingService::class)->recordPosTransaction($result->id);
            $this->logApiActivity($request, 'create', 'transactions', "Transaksi {$result->invoice_number} (Rp " . number_format((float) $result->total, 0, ',', '.') . ')');

            app(\App\Services\NotificationService::class)->notify(
                title: "Transaksi Mobile: {$result->invoice_number}",
                message: 'Total Rp ' . number_format((float) $result->total, 0, ',', '.') . ($result->customer_name ? " • {$result->customer_name}" : ''),
                type: 'success',
                category: 'transaction',
                url: "/transactions/{$result->id}",
                referenceType: 'transaction',
                referenceId: $result->id,
                actorId: $request->user()?->id
            );

            return $this->ok([
                'id' => (int) $result->id,
                'invoice_number' => $result->invoice_number,
                'total' => $this->formatCurrency($result->total),
                'payment_change' => $this->formatCurrency($result->payment_change),
            ], 'Transaksi berhasil disimpan', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 400);
        } catch (Throwable $e) {
            return $this->fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    private function formatTransaction(Transaction $trx, bool $detailed = false): array
    {
        $data = [
            'id' => (int) $trx->id,
            'invoice_number' => $trx->invoice_number,
            'date' => $trx->transaction_date?->toDateTimeString(),
            'customer_name' => $trx->customer_name,
            'total' => $this->formatCurrency($trx->total),
            'payment_method' => $trx->payment_method,
            'user_name' => $trx->user?->name,
        ];

        if ($detailed) {
            $data['customer_phone'] = $trx->customer_phone;
            $data['vehicle_info'] = $trx->vehicle_info;
            $data['subtotal_items'] = $this->formatCurrency($trx->subtotal_items);
            $data['subtotal_services'] = $this->formatCurrency($trx->subtotal_services);
            $data['payment_amount'] = $this->formatCurrency($trx->payment_amount);
            $data['payment_change'] = $this->formatCurrency($trx->payment_change);
            $data['items'] = $trx->items->map(fn (TransactionItem $item) => [
                'type' => $item->item_type,
                'code' => $item->item_code,
                'name' => $item->item_name,
                'quantity' => (int) $item->quantity,
                'price' => $this->formatCurrency($item->price),
                'subtotal' => $this->formatCurrency($item->subtotal),
            ])->values();
        }

        return $data;
    }
}
