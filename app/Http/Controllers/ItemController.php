<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Item;
use App\Services\HppCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    public function __construct(
        private readonly HppCalculatorService $hppCalculator
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $categoryId = $request->integer('category_id');
        $brandId = $request->integer('brand_id');
        $movement = $request->string('movement')->toString();
        $lowStock = $request->boolean('low_stock');

        $fastCutoff = now()->subDays(30)->toDateString();
        $mediumCutoff = now()->subDays(90)->toDateString();

        $items = Item::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'ilike', "%{$search}%")
                        ->orWhere('name', 'ilike', "%{$search}%");
                });
            })
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($brandId > 0, fn ($q) => $q->where('brand_id', $brandId))
            ->when($movement === 'fast', fn ($q) => $q->whereDate('last_sale_date', '>=', $fastCutoff))
            ->when($movement === 'medium', fn ($q) => $q->whereDate('last_sale_date', '<', $fastCutoff)->whereDate('last_sale_date', '>=', $mediumCutoff))
            ->when($movement === 'slow', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('last_sale_date')->orWhereDate('last_sale_date', '<', $mediumCutoff)))
            ->when($lowStock, fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $items->getCollection()->transform(function (Item $item) use ($fastCutoff, $mediumCutoff) {
            $hpp = (float) $item->hpp;
            $item->margin_ecer_pct = $hpp > 0 ? round((((float) $item->harga_ecer - $hpp) / $hpp) * 100, 1) : 0.0;
            $item->margin_bengkel_pct = $hpp > 0 ? round((((float) $item->harga_bengkel - $hpp) / $hpp) * 100, 1) : 0.0;
            $item->is_low_stock = $item->stock <= $item->min_stock;
            $lastSale = $item->last_sale_date?->toDateString();
            if ($lastSale && $lastSale >= $fastCutoff) {
                $item->movement_status = 'fast';
            } elseif ($lastSale && $lastSale >= $mediumCutoff) {
                $item->movement_status = 'medium';
            } else {
                $item->movement_status = 'slow';
            }

            return $item;
        });

        return Inertia::render('Items/Index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ?: '',
                'brand_id' => $brandId ?: '',
                'movement' => $movement,
                'low_stock' => $lowStock,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $hppResult = $this->hppCalculator->calculateItemHpp(
            (float) $validated['harga_beli'],
            (float) ($validated['ongkir'] ?? 0),
            (float) ($validated['risiko'] ?? 0)
        );

        $validated['hpp'] = $hppResult['hpp'];
        Item::create($validated);

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item->id);
        $hppResult = $this->hppCalculator->calculateItemHpp(
            (float) $validated['harga_beli'],
            (float) ($validated['ongkir'] ?? 0),
            (float) ($validated['risiko'] ?? 0)
        );

        $validated['hpp'] = $hppResult['hpp'];
        $item->update($validated);

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    private function validateItem(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('items', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit' => ['required', 'string', 'max:20'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'ongkir' => ['nullable', 'numeric', 'min:0'],
            'risiko' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'harga_ecer' => ['required', 'numeric', 'min:0'],
            'harga_bengkel' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'warranty_months' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
