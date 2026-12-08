<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Services\AccountingService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $orders = PurchaseOrder::query()
            ->with(['supplier:id,name,contact,phone', 'items:id,po_id,quantity_ordered,quantity_received'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('po_number', 'ilike', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'ilike', "%{$search}%"));
                });
            })
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('po_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('po_date', '<=', $dateTo))
            ->orderByDesc('po_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $orders->getCollection()->transform(function (PurchaseOrder $po) {
            $ordered = (int) $po->items->sum('quantity_ordered');
            $received = (int) $po->items->sum('quantity_received');
            $po->total_items = $po->items->count();
            $po->total_qty_ordered = $ordered;
            $po->total_qty_received = $received;
            $po->completion_percentage = $ordered > 0
                ? min(100, (int) round(($received / $ordered) * 100))
                : ($po->status === 'received' ? 100 : 0);

            return $po;
        });

        return Inertia::render('PurchaseOrders/Index', [
            'orders' => $orders,
            'filters' => [
                'status' => $status,
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $prefill = [
            'supplier_id' => '',
            'notes' => '',
            'items' => [['item_id' => '', 'quantity_ordered' => 1, 'unit_price' => 0]],
        ];

        $itemIdsParam = $request->input('items');
        $itemIds = [];
        if (is_array($itemIdsParam)) {
            $itemIds = array_values(array_filter(array_map('intval', $itemIdsParam)));
        } elseif (is_string($itemIdsParam) && $itemIdsParam !== '') {
            $itemIds = array_values(array_filter(array_map('intval', explode(',', $itemIdsParam))));
        }

        if (! empty($itemIds)) {
            $alertsByItem = DB::table('reorder_alerts')
                ->whereIn('item_id', $itemIds)
                ->get()
                ->keyBy('item_id');

            $supplierItemsByItem = DB::table('supplier_items')
                ->whereIn('item_id', $itemIds)
                ->orderByDesc('is_preferred')
                ->get()
                ->groupBy('item_id');

            $selectedItems = Item::whereIn('id', $itemIds)->get();
            $prefillRows = [];
            $preferredSuppliers = [];

            foreach ($selectedItems as $item) {
                $alert = $alertsByItem->get($item->id);
                $reorderPoint = $alert ? (int) $alert->reorder_point : max(5, (int) $item->min_stock);
                $suggestedQty = $alert
                    ? max(1, (int) $alert->reorder_quantity)
                    : max(10, ($reorderPoint * 2) - (int) $item->stock);

                $supRows = $supplierItemsByItem->get($item->id);
                $bestSup = $supRows ? $supRows->first() : null;
                $prefSupId = $alert?->preferred_supplier_id ?: ($bestSup?->supplier_id ?? null);
                if ($prefSupId) {
                    $preferredSuppliers[] = (int) $prefSupId;
                }

                $unitPrice = $bestSup ? (float) $bestSup->purchase_price : (float) $item->harga_beli;

                $prefillRows[] = [
                    'item_id' => $item->id,
                    'quantity_ordered' => $suggestedQty,
                    'unit_price' => $unitPrice,
                ];
            }

            if (! empty($prefillRows)) {
                $prefill['items'] = $prefillRows;
                $prefill['notes'] = 'PO dibuat otomatis dari Reorder Alert';
                if (! empty($preferredSuppliers)) {
                    $counts = array_count_values($preferredSuppliers);
                    arsort($counts);
                    $prefill['supplier_id'] = (string) array_key_first($counts);
                }
            }
        }

        return Inertia::render('PurchaseOrders/Form', [
            'po' => null,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'contact', 'phone', 'email', 'address', 'payment_terms']),
            'items' => $this->getPrioritizedItems(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'prefill' => $prefill,
        ]);
    }

    public function createFromAlerts(Request $request): RedirectResponse
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('item_ids', []))));
        if (empty($ids)) {
            return redirect()->route('purchase-orders.reorder-alerts')->with('error', 'Pilih minimal 1 barang untuk membuat Purchase Order.');
        }

        return redirect()->route('purchase-orders.create', ['items' => implode(',', $ids)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePo($request);

        try {
            $po = DB::transaction(function () use ($validated, $request) {
                $subtotal = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $row) {
                    $qty = (int) $row['quantity_ordered'];
                    $price = (float) $row['unit_price'];
                    $lineTotal = $qty * $price;
                    $subtotal += $lineTotal;
                    $preparedItems[] = [
                        'item_id' => (int) $row['item_id'],
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_price' => $price,
                        'subtotal' => $lineTotal,
                        'notes' => $row['notes'] ?? null,
                    ];
                }

                $discount = (float) ($validated['discount_amount'] ?? 0);
                $tax = (float) ($validated['tax_amount'] ?? 0);
                $totalAmount = max(0, $subtotal - $discount + $tax);

                $prefix = 'PO-' . date('Ym', strtotime($validated['po_date'])) . '-';
                $lastPo = PurchaseOrder::where('po_number', 'like', $prefix . '%')
                    ->orderByDesc('po_number')
                    ->value('po_number');
                $nextNum = $lastPo ? ((int) substr($lastPo, -4)) + 1 : 1;
                $poNumber = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

                $status = in_array($validated['status'] ?? 'pending', ['draft', 'pending'], true)
                    ? ($validated['status'] ?? 'pending')
                    : 'pending';

                $po = PurchaseOrder::create([
                    'po_number' => $poNumber,
                    'supplier_id' => $validated['supplier_id'],
                    'po_date' => $validated['po_date'],
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?: null,
                    'status' => $status,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => $discount,
                    'total_amount' => $totalAmount,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $request->user()?->id,
                ]);

                foreach ($preparedItems as $itemData) {
                    PurchaseOrderItem::create(['po_id' => $po->id, ...$itemData]);
                }

                return $po;
            });

            $this->logActivity($request, 'create', "Membuat Purchase Order {$po->po_number}");

            app(\App\Services\NotificationService::class)->notify(
                title: "PO Baru: {$po->po_number}",
                message: 'Nilai Rp ' . number_format((float) $po->total_amount, 0, ',', '.') . " (Status: {$po->status}).",
                type: 'info',
                category: 'purchase_order',
                url: "/purchase-orders/{$po->id}",
                referenceType: 'purchase_order',
                referenceId: $po->id,
                actorId: $request->user()?->id
            );

            return redirect()->route('purchase-orders.show', $po->id)->with('success', "Purchase Order {$po->po_number} berhasil dibuat.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function show(PurchaseOrder $purchaseOrder): Response
    {
        $purchaseOrder->load([
            'supplier',
            'items.item:id,code,name,unit,stock,min_stock',
            'createdBy:id,name',
            'approvedBy:id,name',
        ]);

        $goodsReceipts = DB::table('goods_receipts as gr')
            ->leftJoin('users as u', 'u.id', '=', 'gr.received_by')
            ->where('gr.po_id', $purchaseOrder->id)
            ->orderByDesc('gr.receipt_date')
            ->orderByDesc('gr.id')
            ->select('gr.*', 'u.name as received_by_name')
            ->get()
            ->map(function ($gr) {
                $grItems = DB::table('goods_receipt_items as gri')
                    ->join('items as i', 'i.id', '=', 'gri.item_id')
                    ->where('gri.gr_id', $gr->id)
                    ->select('gri.*', 'i.name as item_name', 'i.code as item_code', 'i.unit')
                    ->get();

                $gr->item_count = $grItems->count();
                $gr->total_qty = (int) $grItems->sum('quantity_received');
                $gr->items = $grItems;

                return $gr;
            });

        $ordered = (int) $purchaseOrder->items->sum('quantity_ordered');
        $received = (int) $purchaseOrder->items->sum('quantity_received');
        $purchaseOrder->total_qty_ordered = $ordered;
        $purchaseOrder->total_qty_received = $received;
        $purchaseOrder->completion_percentage = $ordered > 0
            ? min(100, (int) round(($received / $ordered) * 100))
            : ($purchaseOrder->status === 'received' ? 100 : 0);

        return Inertia::render('PurchaseOrders/Show', [
            'po' => $purchaseOrder,
            'goodsReceipts' => $goodsReceipts,
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): Response|RedirectResponse
    {
        if (in_array($purchaseOrder->status, ['partial', 'received', 'cancelled'], true)) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->with('error', 'PO yang sudah diterima sebagian/penuh atau dibatalkan tidak dapat diedit.');
        }

        $purchaseOrder->load(['supplier', 'items.item:id,code,name,unit,stock,min_stock,harga_beli']);

        return Inertia::render('PurchaseOrders/Form', [
            'po' => $purchaseOrder,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'contact', 'phone', 'email', 'address', 'payment_terms']),
            'items' => $this->getPrioritizedItems(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'prefill' => null,
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (in_array($purchaseOrder->status, ['partial', 'received', 'cancelled'], true)) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->with('error', 'PO yang sudah diterima sebagian/penuh atau dibatalkan tidak dapat diubah.');
        }

        $validated = $this->validatePo($request);

        try {
            DB::transaction(function () use ($validated, $purchaseOrder) {
                $subtotal = 0.0;
                $preparedItems = [];

                foreach ($validated['items'] as $row) {
                    $qty = (int) $row['quantity_ordered'];
                    $price = (float) $row['unit_price'];
                    $lineTotal = $qty * $price;
                    $subtotal += $lineTotal;
                    $preparedItems[] = [
                        'po_id' => $purchaseOrder->id,
                        'item_id' => (int) $row['item_id'],
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_price' => $price,
                        'subtotal' => $lineTotal,
                        'notes' => $row['notes'] ?? null,
                    ];
                }

                $discount = (float) ($validated['discount_amount'] ?? 0);
                $tax = (float) ($validated['tax_amount'] ?? 0);
                $totalAmount = max(0, $subtotal - $discount + $tax);

                $nextStatus = $purchaseOrder->status;
                if (in_array($purchaseOrder->status, ['draft', 'pending'], true) && in_array($validated['status'] ?? '', ['draft', 'pending'], true)) {
                    $nextStatus = $validated['status'];
                }

                $purchaseOrder->update([
                    'supplier_id' => $validated['supplier_id'],
                    'po_date' => $validated['po_date'],
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?: null,
                    'status' => $nextStatus,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => $discount,
                    'total_amount' => $totalAmount,
                    'notes' => $validated['notes'] ?? null,
                ]);

                PurchaseOrderItem::where('po_id', $purchaseOrder->id)->delete();
                foreach ($preparedItems as $itemData) {
                    PurchaseOrderItem::create($itemData);
                }
            });

            $this->logActivity($request, 'update', "Memperbarui Purchase Order {$purchaseOrder->po_number}");

            return redirect()->route('purchase-orders.show', $purchaseOrder->id)->with('success', "Purchase Order {$purchaseOrder->po_number} berhasil diperbarui.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (! in_array($purchaseOrder->status, ['draft', 'pending'], true)) {
            return back()->with('error', 'Hanya PO dengan status Draft atau Pending yang dapat disetujui.');
        }

        $purchaseOrder->update([
            'status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        $this->logActivity($request, 'approve', "Menyetujui Purchase Order {$purchaseOrder->po_number}");

        app(\App\Services\NotificationService::class)->notify(
            title: "PO Disetujui: {$purchaseOrder->po_number}",
            message: 'Purchase Order telah disetujui dan siap untuk penerimaan barang.',
            type: 'success',
            category: 'purchase_order',
            url: "/purchase-orders/{$purchaseOrder->id}",
            referenceType: 'purchase_order',
            referenceId: $purchaseOrder->id,
            actorId: $request->user()?->id
        );

        return back()->with('success', "Purchase Order {$purchaseOrder->po_number} berhasil disetujui.");
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (in_array($purchaseOrder->status, ['received', 'cancelled'], true)) {
            return back()->with('error', 'PO yang sudah diterima atau dibatalkan tidak dapat dibatalkan lagi.');
        }

        if ($purchaseOrder->status === 'partial') {
            return back()->with('error', 'PO yang sudah memiliki penerimaan barang sebagian tidak dapat dibatalkan.');
        }

        $purchaseOrder->update(['status' => 'cancelled']);
        $this->logActivity($request, 'cancel', "Membatalkan Purchase Order {$purchaseOrder->po_number}");

        return back()->with('success', "Purchase Order {$purchaseOrder->po_number} telah dibatalkan.");
    }

    public function receiveForm(PurchaseOrder $purchaseOrder): Response|RedirectResponse
    {
        if (! in_array($purchaseOrder->status, ['approved', 'partial'], true)) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->with('error', 'Hanya PO dengan status Disetujui atau Sebagian yang dapat melakukan penerimaan barang.');
        }

        $purchaseOrder->load(['supplier', 'items.item:id,code,name,unit,stock']);

        return Inertia::render('PurchaseOrders/Receive', [
            'po' => $purchaseOrder,
        ]);
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (! in_array($purchaseOrder->status, ['approved', 'partial'], true)) {
            return back()->with('error', 'PO harus berstatus Disetujui atau Sebagian sebelum barang diterima.');
        }

        $hasPayloadItems = $request->has('items') && is_array($request->input('items'));

        if ($hasPayloadItems) {
            $request->validate([
                'receipt_date' => ['required', 'date'],
                'notes' => ['nullable', 'string'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.po_item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
                'items.*.quantity_received' => ['required', 'integer', 'min:0'],
                'items.*.batch_number' => ['nullable', 'string', 'max:100'],
                'items.*.expiry_date' => ['nullable', 'date'],
            ]);
        }

        try {
            $receiptResult = DB::transaction(function () use ($request, $purchaseOrder, $hasPayloadItems) {
                $purchaseOrder->load(['items', 'supplier']);
                $userId = $request->user()?->id;
                $receiptDate = $request->input('receipt_date') ?: now()->toDateString();
                $notes = $request->input('notes') ?: "Penerimaan barang PO {$purchaseOrder->po_number}";

                $requestedByPoItem = [];
                if ($hasPayloadItems) {
                    foreach ($request->input('items') as $row) {
                        $requestedByPoItem[(int) $row['po_item_id']] = [
                            'qty' => (int) ($row['quantity_received'] ?? 0),
                            'batch_number' => trim((string) ($row['batch_number'] ?? '')) ?: null,
                            'expiry_date' => ($row['expiry_date'] ?? '') ?: null,
                        ];
                    }
                }

                $linesToReceive = [];
                foreach ($purchaseOrder->items as $poItem) {
                    $remaining = max(0, (int) $poItem->quantity_ordered - (int) $poItem->quantity_received);
                    if ($remaining <= 0) {
                        continue;
                    }

                    if ($hasPayloadItems) {
                        $reqData = $requestedByPoItem[$poItem->id] ?? null;
                        $qty = $reqData ? min($remaining, max(0, (int) $reqData['qty'])) : 0;
                        $batchNumber = $reqData['batch_number'] ?? null;
                        $expiryDate = $reqData['expiry_date'] ?? null;
                    } else {
                        $qty = $remaining;
                        $batchNumber = null;
                        $expiryDate = null;
                    }

                    if ($qty > 0) {
                        $linesToReceive[] = [
                            'poItem' => $poItem,
                            'qty' => $qty,
                            'batch_number' => $batchNumber,
                            'expiry_date' => $expiryDate,
                        ];
                    }
                }

                if (empty($linesToReceive)) {
                    throw new \RuntimeException('Masukkan minimal 1 barang dengan jumlah diterima lebih dari 0.');
                }

                $grPrefix = 'GR-' . date('Ymd', strtotime($receiptDate)) . '-';
                $lastGr = DB::table('goods_receipts')
                    ->where('gr_number', 'like', $grPrefix . '%')
                    ->orderByDesc('gr_number')
                    ->value('gr_number');
                $nextGrNum = $lastGr ? ((int) substr($lastGr, -4)) + 1 : 1;
                $grNumber = $grPrefix . str_pad((string) $nextGrNum, 4, '0', STR_PAD_LEFT);

                $grId = DB::table('goods_receipts')->insertGetId([
                    'gr_number' => $grNumber,
                    'po_id' => $purchaseOrder->id,
                    'receipt_date' => $receiptDate,
                    'received_by' => $userId,
                    'status' => 'completed',
                    'notes' => $notes,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($linesToReceive as $entry) {
                    /** @var PurchaseOrderItem $poItem */
                    $poItem = $entry['poItem'];
                    $qty = $entry['qty'];

                    DB::table('goods_receipt_items')->insert([
                        'gr_id' => $grId,
                        'po_item_id' => $poItem->id,
                        'item_id' => $poItem->item_id,
                        'quantity_received' => $qty,
                        'unit_price' => $poItem->unit_price,
                        'batch_number' => $entry['batch_number'],
                        'expiry_date' => $entry['expiry_date'],
                        'created_at' => now(),
                    ]);

                    if ($entry['batch_number'] || $entry['expiry_date']) {
                        DB::table('item_batches')->insert([
                            'item_id' => $poItem->item_id,
                            'batch_number' => $entry['batch_number'] ?: $grNumber,
                            'gr_id' => $grId,
                            'quantity_received' => $qty,
                            'quantity_remaining' => $qty,
                            'purchase_price' => $poItem->unit_price,
                            'expiry_date' => $entry['expiry_date'],
                            'received_date' => $receiptDate,
                            'status' => 'active',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $poItem->increment('quantity_received', $qty);

                    $this->inventoryService->adjustStock(
                        itemId: $poItem->item_id,
                        movementType: 'in',
                        quantity: $qty,
                        referenceType: 'goods_receipt',
                        referenceId: $grId,
                        supplierId: $purchaseOrder->supplier_id,
                        cost: $poItem->unit_price,
                        notes: "Penerimaan PO {$purchaseOrder->po_number} ({$grNumber})",
                        userId: $userId
                    );
                }

                $purchaseOrder->refresh();
                $purchaseOrder->load('items');
                $allReceived = $purchaseOrder->items->every(
                    fn (PurchaseOrderItem $item) => (int) $item->quantity_received >= (int) $item->quantity_ordered
                );

                $newStatus = $allReceived ? 'received' : 'partial';
                $purchaseOrder->update(['status' => $newStatus]);

                if ($allReceived && (float) $purchaseOrder->total_amount > 0 && ! SupplierPayable::where('purchase_order_id', $purchaseOrder->id)->exists()) {
                    $termDays = 30;
                    $rawTerms = (string) ($purchaseOrder->supplier?->payment_terms ?? '');
                    if ($rawTerms !== '' && preg_match('/(\d+)/', $rawTerms, $m)) {
                        $termDays = max(1, (int) $m[1]);
                    }

                    SupplierPayable::create([
                        'supplier_id' => $purchaseOrder->supplier_id,
                        'purchase_order_id' => $purchaseOrder->id,
                        'invoice_number' => $purchaseOrder->po_number,
                        'payable_date' => $receiptDate,
                        'due_date' => date('Y-m-d', strtotime($receiptDate . " +{$termDays} days")),
                        'total_amount' => (float) $purchaseOrder->total_amount,
                        'paid_amount' => 0,
                        'remaining_amount' => (float) $purchaseOrder->total_amount,
                        'status' => 'belum_lunas',
                        'notes' => "Otomatis dari penerimaan {$purchaseOrder->po_number}",
                        'created_by' => $userId,
                    ]);
                }

                return ['gr_number' => $grNumber, 'all_received' => $allReceived];
            });

            if ($receiptResult['all_received']) {
                app(AccountingService::class)->recordPurchaseOrderReceipt(
                    $purchaseOrder->id,
                    (float) $purchaseOrder->total_amount,
                    (string) $purchaseOrder->po_number
                );
            }

            $this->logActivity($request, 'receive', "Penerimaan barang PO {$purchaseOrder->po_number} ({$receiptResult['gr_number']})");

            app(\App\Services\NotificationService::class)->notify(
                title: "Penerimaan Barang: {$purchaseOrder->po_number}",
                message: ($receiptResult['all_received'] ? 'Seluruh barang diterima' : 'Penerimaan sebagian') . " ({$receiptResult['gr_number']}). Stok telah ditambahkan.",
                type: 'success',
                category: 'purchase_order',
                url: "/purchase-orders/{$purchaseOrder->id}",
                referenceType: 'purchase_order',
                referenceId: $purchaseOrder->id,
                actorId: $request->user()?->id
            );

            $msg = $receiptResult['all_received']
                ? "Seluruh barang PO {$purchaseOrder->po_number} ({$receiptResult['gr_number']}) telah diterima & masuk stok."
                : "Penerimaan sebagian PO {$purchaseOrder->po_number} ({$receiptResult['gr_number']}) berhasil disimpan & stok ditambahkan.";

            return redirect()->route('purchase-orders.show', $purchaseOrder->id)->with('success', $msg);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function printPo(PurchaseOrder $purchaseOrder): Response
    {
        $purchaseOrder->load([
            'supplier',
            'items.item:id,code,name,unit',
            'createdBy:id,name',
            'approvedBy:id,name',
        ]);

        return Inertia::render('PurchaseOrders/Print', [
            'po' => $purchaseOrder,
        ]);
    }

    public function reorderAlerts(): Response
    {
        $lowStockItems = Item::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $itemIds = $lowStockItems->pluck('id')->all();
        $alertsMap = DB::table('reorder_alerts')->whereIn('item_id', $itemIds)->get()->keyBy('item_id');
        $supItemsMap = DB::table('supplier_items as si')
            ->join('suppliers as s', 's.id', '=', 'si.supplier_id')
            ->whereIn('si.item_id', $itemIds)
            ->orderByDesc('si.is_preferred')
            ->select('si.*', 's.name as supplier_name')
            ->get()
            ->groupBy('item_id');

        $suppliersById = Supplier::pluck('name', 'id');

        $alerts = $lowStockItems->map(function (Item $item) use ($alertsMap, $supItemsMap, $suppliersById) {
            $alert = $alertsMap->get($item->id);
            $supRow = $supItemsMap->get($item->id)?->first();

            $reorderPoint = $alert ? (int) $alert->reorder_point : max(5, (int) $item->min_stock);
            $reorderQty = $alert ? (int) $alert->reorder_quantity : max(10, ($reorderPoint * 2) - (int) $item->stock);
            $shortage = max(0, $reorderPoint - (int) $item->stock);

            if ((int) $item->stock <= 0) {
                $level = 'critical';
            } elseif ((int) $item->stock <= ($reorderPoint * 0.5)) {
                $level = 'urgent';
            } else {
                $level = 'warning';
            }

            $supplierName = $supRow?->supplier_name
                ?? ($alert?->preferred_supplier_id ? ($suppliersById[$alert->preferred_supplier_id] ?? null) : null);

            return [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'category_name' => $item->category?->name ?? '-',
                'brand_name' => $item->brand?->name ?? '-',
                'current_stock' => (int) $item->stock,
                'min_stock' => (int) $item->min_stock,
                'reorder_point' => $reorderPoint,
                'shortage_qty' => $shortage,
                'reorder_quantity' => $reorderQty,
                'alert_level' => $level,
                'supplier_name' => $supplierName ?? '-',
                'purchase_price' => $supRow ? (float) $supRow->purchase_price : (float) $item->harga_beli,
                'lead_time_days' => (int) ($supRow?->lead_time_days ?? 0),
            ];
        })->values();

        return Inertia::render('PurchaseOrders/ReorderAlerts', [
            'alerts' => $alerts,
            'summary' => [
                'total' => $alerts->count(),
                'critical' => $alerts->where('alert_level', 'critical')->count(),
                'urgent' => $alerts->where('alert_level', 'urgent')->count(),
                'warning' => $alerts->where('alert_level', 'warning')->count(),
            ],
        ]);
    }

    public function suppliers(): Response
    {
        return Inertia::render('Master/Suppliers', [
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    private function validatePo(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'po_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:draft,pending'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);
    }

    private function getPrioritizedItems()
    {
        $fastCutoff = now()->subDays(30)->toDateString();
        $mediumCutoff = now()->subDays(90)->toDateString();

        return Item::query()
            ->get(['id', 'code', 'name', 'unit', 'harga_beli', 'hpp', 'stock', 'min_stock', 'last_sale_date'])
            ->map(function (Item $item) use ($fastCutoff, $mediumCutoff) {
                $stock = (int) $item->stock;
                $minStock = (int) $item->min_stock;
                $lastSale = $item->last_sale_date?->toDateString();

                $movement = 'slow';
                if ($lastSale && $lastSale >= $fastCutoff) {
                    $movement = 'fast';
                } elseif ($lastSale && $lastSale >= $mediumCutoff) {
                    $movement = 'medium';
                }

                $isLow = $stock <= $minStock || $stock <= 0;
                $isMediumStock = ! $isLow && $minStock > 0 && $stock <= ($minStock * 1.5);

                if ($isLow) {
                    $priority = 1;
                } elseif ($isMediumStock) {
                    $priority = 2;
                } elseif ($movement === 'fast') {
                    $priority = 3;
                } else {
                    $priority = 4;
                }

                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->unit,
                    'harga_beli' => (float) $item->harga_beli,
                    'hpp' => (float) $item->hpp,
                    'stock' => $stock,
                    'min_stock' => $minStock,
                    'movement_status' => $movement,
                    'is_low_stock' => $isLow,
                    'is_medium_stock' => $isMediumStock,
                    'priority_group' => $priority,
                ];
            })
            ->sort(function (array $a, array $b) {
                if ($a['priority_group'] !== $b['priority_group']) {
                    return $a['priority_group'] <=> $b['priority_group'];
                }
                if ($a['stock'] !== $b['stock']) {
                    return $a['stock'] <=> $b['stock'];
                }

                return strcasecmp($a['name'], $b['name']);
            })
            ->values();
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'module' => 'purchase_orders',
            'description' => $description,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
