<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $items = Item::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            })
            ->orderBy('name')
            ->get();

        $movements = StockMovement::query()
            ->with(['item:id,code,name,unit', 'supplier:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $stockSummary = [
            'total_items' => Item::count(),
            'items_in_stock' => Item::where('stock', '>', 0)->count(),
            'items_low_stock' => Item::where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'items_out_of_stock' => Item::where('stock', '<=', 0)->count(),
        ];

        return Inertia::render('Inventory/Index', [
            'items' => $items,
            'movements' => $movements,
            'stockSummary' => $stockSummary,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search],
        ]);
    }

    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'movement_type' => ['required', 'in:in,out,adjustment'],
            'quantity' => ['required', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validated['movement_type'] !== 'adjustment' && $validated['quantity'] < 1) {
            return back()->withErrors(['quantity' => 'Jumlah harus minimal 1.']);
        }

        try {
            DB::transaction(function () use ($validated, $request) {
                $this->inventoryService->adjustStock(
                    itemId: (int) $validated['item_id'],
                    movementType: $validated['movement_type'],
                    quantity: (int) $validated['quantity'],
                    referenceType: 'manual',
                    supplierId: $validated['supplier_id'] ?: null,
                    cost: isset($validated['cost']) ? (float) $validated['cost'] : null,
                    notes: $validated['notes'] ?? null,
                    userId: $request->user()?->id
                );
            });

            return redirect()->route('inventory.index')->with('success', 'Mutasi stok berhasil disimpan.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function movements(Request $request): Response
    {
        $movementType = $request->string('movement_type')->toString();
        $itemId = $request->integer('item_id');

        $movements = StockMovement::query()
            ->with(['item:id,code,name,unit', 'supplier:id,name', 'user:id,name'])
            ->when($movementType !== '', fn ($q) => $q->where('movement_type', $movementType))
            ->when($itemId > 0, fn ($q) => $q->where('item_id', $itemId))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Inventory/Movements', [
            'movements' => $movements,
            'items' => fn () => Item::orderBy('name')->get(['id', 'code', 'name']),
            'filters' => [
                'movement_type' => $movementType,
                'item_id' => $itemId ?: '',
            ],
        ]);
    }

    public function purchase(): Response
    {
        return Inertia::render('Inventory/Operation', [
            'mode' => 'in',
            'title' => 'Pembelian / Restok Barang',
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'stock', 'harga_beli']),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function adjustment(): Response
    {
        return Inertia::render('Inventory/Operation', [
            'mode' => 'out',
            'title' => 'Penyesuaian / Pengurangan Stok',
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'stock', 'harga_beli']),
            'suppliers' => [],
        ]);
    }

    public function opname(): Response
    {
        return Inertia::render('Inventory/Operation', [
            'mode' => 'adjustment',
            'title' => 'Stock Opname',
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'stock', 'harga_beli']),
            'suppliers' => [],
        ]);
    }
}
