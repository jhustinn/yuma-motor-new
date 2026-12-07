<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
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

        $orders = PurchaseOrder::query()
            ->with(['supplier:id,name', 'items.item:id,code,name,unit'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('po_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('PurchaseOrders/Index', [
            'orders' => $orders,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'harga_beli', 'stock']),
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'po_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $po = DB::transaction(function () use ($validated, $request) {
                $subtotal = 0.0;
                foreach ($validated['items'] as $line) {
                    $subtotal += ((int) $line['quantity_ordered']) * ((float) $line['unit_price']);
                }

                $discount = (float) ($validated['discount_amount'] ?? 0);
                $tax = (float) ($validated['tax_amount'] ?? 0);
                $total = max(0, $subtotal - $discount + $tax);

                $poNumber = 'PO'.now()->format('Ym').sprintf('%04d', PurchaseOrder::count() + 1);

                $po = PurchaseOrder::create([
                    'po_number' => $poNumber,
                    'supplier_id' => $validated['supplier_id'],
                    'po_date' => $validated['po_date'],
                    'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                    'status' => 'pending',
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => $discount,
                    'total_amount' => $total,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $request->user()?->id,
                ]);

                foreach ($validated['items'] as $line) {
                    $qty = (int) $line['quantity_ordered'];
                    $price = (float) $line['unit_price'];
                    PurchaseOrderItem::create([
                        'po_id' => $po->id,
                        'item_id' => $line['item_id'],
                        'quantity_ordered' => $qty,
                        'quantity_received' => 0,
                        'unit_price' => $price,
                        'subtotal' => $qty * $price,
                    ]);
                }

                return $po;
            });

            return redirect()->route('purchase-orders.index')->with('success', "Purchase Order {$po->po_number} berhasil dibuat.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $purchaseOrder->update([
            'status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', "PO {$purchaseOrder->po_number} disetujui.");
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($purchaseOrder, $request) {
                $purchaseOrder->load('items');
                $userId = $request->user()?->id;

                $grNumber = 'GR'.now()->format('Ymd').sprintf('%04d', DB::table('goods_receipts')->count() + 1);
                $grId = DB::table('goods_receipts')->insertGetId([
                    'gr_number' => $grNumber,
                    'po_id' => $purchaseOrder->id,
                    'receipt_date' => now()->toDateString(),
                    'received_by' => $userId,
                    'status' => 'completed',
                    'notes' => "Penerimaan penuh {$purchaseOrder->po_number}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($purchaseOrder->items as $poItem) {
                    $remaining = max(0, $poItem->quantity_ordered - $poItem->quantity_received);
                    if ($remaining <= 0) {
                        continue;
                    }

                    DB::table('goods_receipt_items')->insert([
                        'gr_id' => $grId,
                        'po_item_id' => $poItem->id,
                        'item_id' => $poItem->item_id,
                        'quantity_received' => $remaining,
                        'unit_price' => $poItem->unit_price,
                        'created_at' => now(),
                    ]);

                    $poItem->increment('quantity_received', $remaining);

                    $this->inventoryService->adjustStock(
                        itemId: $poItem->item_id,
                        movementType: 'in',
                        quantity: $remaining,
                        referenceType: 'goods_receipt',
                        referenceId: $grId,
                        supplierId: $purchaseOrder->supplier_id,
                        cost: $poItem->unit_price,
                        notes: "Penerimaan PO {$purchaseOrder->po_number} ({$grNumber})",
                        userId: $userId
                    );
                }

                $purchaseOrder->update(['status' => 'received']);
            });

            return back()->with('success', "Barang untuk {$purchaseOrder->po_number} berhasil diterima & stok ditambahkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function create(): Response
    {
        return Inertia::render('PurchaseOrders/Create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'harga_beli', 'stock']),
        ]);
    }

    public function reorderAlerts(): Response
    {
        $lowStockItems = Item::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        return Inertia::render('PurchaseOrders/ReorderAlerts', [
            'lowStockItems' => $lowStockItems,
        ]);
    }

    public function suppliers(): Response
    {
        return Inertia::render('Master/Suppliers', [
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }
}
