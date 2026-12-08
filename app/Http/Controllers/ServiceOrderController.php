<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Piutang;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Services\CashflowService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ServiceOrderController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();
        $customerName = $request->string('customer_name')->toString();
        $vehiclePlate = $request->string('vehicle_plate')->toString();
        $status = $request->string('status')->toString();

        $orders = ServiceOrder::query()
            ->with('user:id,name')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->when($customerName !== '', fn ($q) => $q->where('customer_name', 'ilike', "%{$customerName}%"))
            ->when($vehiclePlate !== '', fn ($q) => $q->where('vehicle_plate', 'ilike', "%{$vehiclePlate}%"))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('order_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('ServiceOrders/Index', [
            'orders' => $orders,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'customer_name' => $customerName,
                'vehicle_plate' => $vehiclePlate,
                'status' => $status,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('ServiceOrders/Create', [
            'items' => Item::orderBy('name')->get([
                'id', 'code', 'name', 'unit', 'hpp', 'harga_ecer', 'harga_bengkel', 'stock',
            ]),
            'services' => Service::orderBy('name')->get([
                'id', 'code', 'name', 'hpp_per_jam', 'harga_jual',
            ]),
            'customers' => Customer::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'customer_type', 'vehicle_info']),
            'mechanics' => \App\Models\Mechanic::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'specialty']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'customer_type' => ['required', 'in:biasa,bengkel'],
            'vehicle_plate' => ['required', 'string', 'max:20'],
            'vehicle_type' => ['nullable', 'string', 'max:100'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'mechanic_id' => ['nullable', 'exists:mechanics,id'],
            'next_service_date' => ['nullable', 'date'],
            'keluhan' => ['nullable', 'string'],
            'discount_type' => ['required', 'in:none,rupiah,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'payment_status' => ['required', 'in:lunas,kredit'],
            'payment_amount' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:part,service'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($validated['payment_status'] === 'kredit' && empty($validated['customer_id'])) {
            return back()->withErrors(['customer_id' => 'Order kredit wajib memilih pelanggan terdaftar.']);
        }

        try {
            $order = DB::transaction(function () use ($validated, $request) {
                $subtotalParts = 0.0;
                $subtotalServices = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $line) {
                    $qty = (int) $line['quantity'];
                    if ($line['item_type'] === 'part') {
                        $item = Item::findOrFail($line['item_id']);
                        $price = $validated['customer_type'] === 'bengkel' ? $item->harga_bengkel : $item->harga_ecer;
                        $lineSubtotal = $price * $qty;
                        $subtotalParts += $lineSubtotal;
                        $preparedItems[] = [
                            'item_type' => 'part',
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

                $subtotal = $subtotalParts + $subtotalServices;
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

                $woNumber = 'WO'.now()->format('Ymd').'-'.sprintf('%04d', ServiceOrder::whereDate('order_date', now()->toDateString())->count() + 1);
                $userId = $request->user()?->id;

                $order = ServiceOrder::create([
                    'wo_number' => $woNumber,
                    'order_date' => now(),
                    'customer_id' => $validated['customer_id'] ?? null,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'] ?? null,
                    'customer_type' => $validated['customer_type'],
                    'vehicle_plate' => strtoupper($validated['vehicle_plate']),
                    'vehicle_type' => $validated['vehicle_type'] ?? null,
                    'odometer_km' => $validated['odometer_km'] ?? null,
                    'mechanic_id' => $validated['mechanic_id'] ?? null,
                    'next_service_date' => $validated['next_service_date'] ?? null,
                    'keluhan' => $validated['keluhan'] ?? null,
                    'subtotal_services' => $subtotalServices,
                    'subtotal_parts' => $subtotalParts,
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
                    'status' => 'pending',
                    'user_id' => $userId,
                ]);

                foreach ($preparedItems as $itemData) {
                    ServiceOrderItem::create([
                        'service_order_id' => $order->id,
                        ...$itemData,
                    ]);

                    if ($itemData['item_type'] === 'part') {
                        $this->inventoryService->adjustStock(
                            itemId: $itemData['item_id'],
                            movementType: 'out',
                            quantity: $itemData['quantity'],
                            referenceType: 'service_order',
                            referenceId: $order->id,
                            notes: "Service Order {$woNumber}",
                            userId: $userId,
                            updateLastSaleDate: true
                        );
                    }
                }

                $this->cashflowService->allocateRevenue(
                    referenceType: 'service_order',
                    referenceId: $order->id,
                    paymentStatus: $order->payment_status,
                    paidAmount: $dp,
                    items: $preparedItems,
                    userId: $userId
                );

                if ($isCredit) {
                    $remaining = max(0, $total - $dp);
                    Piutang::create([
                        'customer_id' => $order->customer_id,
                        'reference_type' => 'service_order',
                        'reference_id' => $order->id,
                        'invoice_number' => $woNumber,
                        'transaction_date' => now()->toDateString(),
                        'due_date' => $order->due_date,
                        'total_amount' => $total,
                        'down_payment' => $dp,
                        'paid_amount' => $dp,
                        'remaining_amount' => $remaining,
                        'status' => $remaining <= 0 ? 'lunas' : 'belum_lunas',
                        'created_by' => $userId,
                    ]);

                    Customer::whereKey($order->customer_id)->increment('total_piutang', $remaining);
                }

                return $order;
            });

            if ($order->status === 'completed') {
                app(\App\Services\AccountingService::class)->recordServiceOrder($order->id);
            }

            app(\App\Services\NotificationService::class)->notify(
                title: "Work Order Baru: {$order->wo_number}",
                message: "{$order->customer_name} ({$order->vehicle_plate}) • Rp " . number_format((float) $order->total, 0, ',', '.'),
                type: 'info',
                category: 'service_order',
                url: "/service-orders/{$order->id}",
                referenceType: 'service_order',
                referenceId: $order->id,
                actorId: $request->user()?->id
            );

            return redirect()->route('service-orders.show', $order->id)
                ->with('success', "Service Order {$order->wo_number} berhasil dibuat.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show(ServiceOrder $serviceOrder): Response
    {
        $serviceOrder->load(['items', 'customer', 'user:id,name', 'mechanic:id,name,specialty']);

        $vehicleHistory = ServiceOrder::with(['items', 'mechanic:id,name'])
            ->where('vehicle_plate', $serviceOrder->vehicle_plate)
            ->where('id', '!=', $serviceOrder->id)
            ->orderByDesc('order_date')
            ->limit(10)
            ->get();

        return Inertia::render('ServiceOrders/Show', [
            'order' => $serviceOrder,
            'vehicleHistory' => $vehicleHistory,
        ]);
    }

    public function vehicleHistory(Request $request)
    {
        $plate = strtoupper(trim($request->string('plate')->toString()));
        if ($plate === '') {
            return response()->json([]);
        }

        $history = ServiceOrder::with(['items', 'mechanic:id,name'])
            ->where('vehicle_plate', 'ilike', $plate)
            ->orderByDesc('order_date')
            ->limit(10)
            ->get();

        return response()->json($history);
    }

    public function updateStatus(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
        ]);

        $serviceOrder->update(['status' => $validated['status']]);

        if ($validated['status'] === 'completed') {
            app(\App\Services\AccountingService::class)->recordServiceOrder($serviceOrder->id);
        }

        app(\App\Services\NotificationService::class)->notify(
            title: "Status Work Order: {$serviceOrder->wo_number}",
            message: "{$serviceOrder->customer_name} ({$serviceOrder->vehicle_plate}) diperbarui ke {$validated['status']}.",
            type: $validated['status'] === 'completed' ? 'success' : ($validated['status'] === 'cancelled' ? 'warning' : 'info'),
            category: 'service_order',
            url: "/service-orders/{$serviceOrder->id}",
            referenceType: 'service_order',
            referenceId: $serviceOrder->id,
            actorId: $request->user()?->id
        );

        return back()->with('success', "Status {$serviceOrder->wo_number} diperbarui ke {$validated['status']}.");
    }
}
