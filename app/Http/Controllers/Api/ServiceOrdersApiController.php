<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\StockMovement;
use App\Services\AccountingService;
use App\Services\CashflowService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ServiceOrdersApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'service-orders:read')) {
            return $err;
        }

        $status = $request->string('status')->toString();
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();
        $limit = max(1, min(200, (int) ($request->input('limit') ?: 50)));

        $orders = ServiceOrder::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $formatted = $orders->map(fn (ServiceOrder $order) => $this->formatOrder($order))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function active(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'service-orders:read')) {
            return $err;
        }

        $orders = ServiceOrder::whereIn('status', ['pending', 'in_progress'])
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $formatted = $orders->map(fn (ServiceOrder $order) => $this->formatOrder($order))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'service-orders:read')) {
            return $err;
        }

        $order = ServiceOrder::with('items')->find($id);
        if (! $order) {
            return $this->fail('Work order tidak ditemukan', 404);
        }

        return $this->ok($this->formatOrder($order, true));
    }

    public function store(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'service-orders:write')) {
            return $err;
        }

        $customerName = trim((string) $request->input('customer_name', ''));
        $vehiclePlate = strtoupper(trim((string) $request->input('vehicle_plate', '')));
        $itemsInput = $request->input('items');

        if ($customerName === '' || $vehiclePlate === '' || ! is_array($itemsInput) || empty($itemsInput)) {
            return $this->fail('Field wajib diisi: customer_name, vehicle_plate, items', 400);
        }

        try {
            $order = DB::transaction(function () use ($request, $customerName, $vehiclePlate, $itemsInput) {
                $prefix = 'WO-' . now()->format('Ymd') . '-';
                $lastWo = ServiceOrder::where('wo_number', 'like', $prefix . '%')
                    ->orderByDesc('wo_number')
                    ->value('wo_number');
                $nextNum = $lastWo ? ((int) substr($lastWo, -4)) + 1 : 1;
                $woNumber = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

                $prepared = [];
                $subtotalServices = 0.0;
                $subtotalParts = 0.0;

                foreach ($itemsInput as $row) {
                    if (! isset($row['item_id'], $row['quantity'], $row['item_type'])) {
                        throw new \InvalidArgumentException('Format item tidak valid');
                    }

                    $type = (string) $row['item_type'];
                    $id = (int) $row['item_id'];
                    $qty = max(1, (int) $row['quantity']);

                    if ($type === 'part' || $type === 'item') {
                        $item = Item::find($id);
                        if (! $item) {
                            throw new \InvalidArgumentException("Part dengan ID {$id} tidak ditemukan");
                        }
                        if ((int) $item->stock < $qty) {
                            throw new \InvalidArgumentException("Stok {$item->name} tidak mencukupi (tersedia: {$item->stock})");
                        }

                        $price = isset($row['price']) ? (float) $row['price'] : (float) $item->harga_ecer;
                        $lineSubtotal = $price * $qty;
                        $subtotalParts += $lineSubtotal;

                        $prepared[] = [
                            'item_type' => 'part',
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

                $total = $subtotalServices + $subtotalParts;

                $order = ServiceOrder::create([
                    'wo_number' => $woNumber,
                    'order_date' => now(),
                    'customer_name' => $customerName,
                    'customer_phone' => $request->input('customer_phone') ?: null,
                    'customer_id' => $request->input('customer_id') ?: null,
                    'customer_type' => $request->input('customer_type') ?: 'regular',
                    'vehicle_plate' => $vehiclePlate,
                    'vehicle_type' => $request->input('vehicle_type') ?: null,
                    'odometer_km' => $request->input('odometer_km') ?: null,
                    'keluhan' => $request->input('keluhan') ?: null,
                    'subtotal_services' => $subtotalServices,
                    'subtotal_parts' => $subtotalParts,
                    'subtotal' => $total,
                    'total' => $total,
                    'payment_amount' => 0,
                    'payment_change' => 0,
                    'status' => 'pending',
                    'user_id' => $request->user()?->id,
                ]);

                foreach ($prepared as $line) {
                    ServiceOrderItem::create([
                        'service_order_id' => $order->id,
                        ...$line,
                    ]);
                }

                return $order;
            });

            $this->logApiActivity($request, 'create', 'service_orders', "Work order {$order->wo_number}");

            app(\App\Services\NotificationService::class)->notify(
                title: "Work Order Mobile: {$order->wo_number}",
                message: "{$order->customer_name} ({$order->vehicle_plate}) • Rp " . number_format((float) $order->total, 0, ',', '.'),
                type: 'info',
                category: 'service_order',
                url: "/service-orders/{$order->id}",
                referenceType: 'service_order',
                referenceId: $order->id,
                actorId: $request->user()?->id
            );

            return $this->ok([
                'id' => (int) $order->id,
                'wo_number' => $order->wo_number,
                'total' => $this->formatCurrency($order->total),
                'status' => $order->status,
            ], 'Work order berhasil dibuat', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 400);
        } catch (Throwable $e) {
            return $this->fail('Gagal menyimpan work order: ' . $e->getMessage(), 500);
        }
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'service-orders:write')) {
            return $err;
        }

        $newStatus = (string) $request->input('status', '');
        $validStatuses = ['pending', 'in_progress', 'completed', 'cancelled'];
        if (! in_array($newStatus, $validStatuses, true)) {
            return $this->fail('Status tidak valid. Pilih: ' . implode(', ', $validStatuses), 400);
        }

        $order = ServiceOrder::with('items')->find($id);
        if (! $order) {
            return $this->fail('Work order tidak ditemukan', 404);
        }

        $oldStatus = $order->status;

        try {
            DB::transaction(function () use ($request, $order, $oldStatus, $newStatus) {
                $order->update(['status' => $newStatus]);

                if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                    $alreadyMoved = StockMovement::where('reference_type', 'service_order')
                        ->where('reference_id', $order->id)
                        ->exists();

                    if (! $alreadyMoved) {
                        foreach ($order->items as $item) {
                            if ($item->item_type === 'part') {
                                $this->inventoryService->adjustStock(
                                    itemId: (int) $item->item_id,
                                    movementType: 'out',
                                    quantity: (int) $item->quantity,
                                    referenceType: 'service_order',
                                    referenceId: $order->id,
                                    notes: "Service Order {$order->wo_number}",
                                    userId: $request->user()?->id,
                                    updateLastSaleDate: true
                                );
                            }
                        }
                    }

                    $allocatedItems = $order->items->map(fn (ServiceOrderItem $i) => [
                        'item_type' => $i->item_type,
                        'hpp' => (float) $i->hpp,
                        'quantity' => (int) $i->quantity,
                        'subtotal' => (float) $i->subtotal,
                    ])->all();

                    $this->cashflowService->allocateRevenue(
                        referenceType: 'service_order',
                        referenceId: $order->id,
                        paymentStatus: $order->payment_status ?: 'lunas',
                        paidAmount: (float) $order->total,
                        items: $allocatedItems,
                        userId: $request->user()?->id
                    );
                }
            });

            if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                app(AccountingService::class)->recordServiceOrder($order->id);
            }

            $this->logApiActivity($request, 'update_status', 'service_orders', "{$order->wo_number}: {$oldStatus} -> {$newStatus}");

            return $this->ok([
                'id' => (int) $order->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ], 'Status berhasil diupdate');
        } catch (Throwable $e) {
            return $this->fail($e->getMessage(), 400);
        }
    }

    private function formatOrder(ServiceOrder $order, bool $detailed = false): array
    {
        $labels = [
            'pending' => 'Menunggu',
            'in_progress' => 'Dikerjakan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $data = [
            'id' => (int) $order->id,
            'wo_number' => $order->wo_number,
            'date' => $order->order_date?->toDateTimeString(),
            'customer_name' => $order->customer_name,
            'vehicle_plate' => $order->vehicle_plate,
            'vehicle_type' => $order->vehicle_type,
            'status' => $order->status,
            'status_label' => $labels[$order->status] ?? $order->status,
            'total' => $this->formatCurrency($order->total),
        ];

        if ($detailed) {
            $data['customer_phone'] = $order->customer_phone;
            $data['keluhan'] = $order->keluhan;
            $data['subtotal_services'] = $this->formatCurrency($order->subtotal_services);
            $data['subtotal_parts'] = $this->formatCurrency($order->subtotal_parts);
            $data['payment_amount'] = $this->formatCurrency($order->payment_amount);
            $data['payment_change'] = $this->formatCurrency($order->payment_change);
            $data['payment_method'] = $order->payment_method;
            $data['items'] = $order->items->map(fn (ServiceOrderItem $item) => [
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
