<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Item;
use App\Services\HppCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $categoryId = $request->integer('category_id') ?: $request->integer('category');
        $brandId = $request->integer('brand_id');
        $movement = $request->string('movement')->toString();
        $lowStock = $request->boolean('low_stock');

        $allowedSorts = ['code', 'name', 'category', 'hpp', 'harga_ecer', 'margin_ecer', 'harga_bengkel', 'margin_bengkel', 'stock', 'movement'];
        $sortBy = in_array($request->string('sort_by')->toString(), $allowedSorts, true)
            ? $request->string('sort_by')->toString()
            : 'name';
        $sortDir = $request->string('sort_dir')->toString() === 'desc' ? 'desc' : 'asc';
        $perPage = in_array($request->integer('per_page'), [10, 15, 25, 50, 100], true)
            ? $request->integer('per_page')
            : 25;

        $fastCutoff = now()->subDays(30)->toDateString();
        $mediumCutoff = now()->subDays(90)->toDateString();

        $query = Item::query()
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
            ->when($lowStock, fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'));

        match ($sortBy) {
            'category' => $query->orderBy(
                Category::select('name')->whereColumn('categories.id', 'items.category_id')->limit(1),
                $sortDir
            ),
            'margin_ecer' => $query->orderByRaw("CASE WHEN items.hpp > 0 THEN ((items.harga_ecer - items.hpp) / items.hpp) ELSE 0 END {$sortDir}"),
            'margin_bengkel' => $query->orderByRaw("CASE WHEN items.hpp > 0 THEN ((items.harga_bengkel - items.hpp) / items.hpp) ELSE 0 END {$sortDir}"),
            'movement' => $query->orderByRaw("CASE WHEN items.last_sale_date >= ? THEN 1 WHEN items.last_sale_date >= ? THEN 2 ELSE 3 END {$sortDir}", [$fastCutoff, $mediumCutoff]),
            default => $query->orderBy("items.{$sortBy}", $sortDir),
        };

        if ($sortBy !== 'name') {
            $query->orderBy('items.name');
        }

        $items = $query->paginate($perPage)->withQueryString();

        $items->getCollection()->transform(function (Item $item) use ($fastCutoff, $mediumCutoff) {
            $hpp = (float) $item->hpp;
            $item->margin_ecer_pct = $hpp > 0 ? round((((float) $item->harga_ecer - $hpp) / $hpp) * 100, 2) : 0.0;
            $item->margin_bengkel_pct = $hpp > 0 ? round((((float) $item->harga_bengkel - $hpp) / $hpp) * 100, 2) : 0.0;
            $item->risiko_amount = round(((float) $item->harga_beli * (float) $item->risiko) / 100, 2);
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
            'categories' => fn () => Category::orderBy('name')->get(['id', 'name']),
            'brands' => fn () => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'brand_id' => $brandId ? (string) $brandId : '',
                'movement' => $movement,
                'low_stock' => $lowStock,
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $duplicateData = null;
        if ($dupId = $request->integer('duplicate')) {
            $src = Item::with('category:id,name')->find($dupId);
            if ($src) {
                $prefix = $src->category ? strtoupper(substr($src->category->name, 0, 3)) : 'BRG';
                $duplicateData = [
                    'code' => $this->generateNextCode($prefix),
                    'name' => $src->name . ' (Copy)',
                    'category_id' => $src->category_id ? (string) $src->category_id : '',
                    'brand_id' => $src->brand_id ? (string) $src->brand_id : '',
                    'unit' => $src->unit,
                    'harga_beli' => (float) $src->harga_beli,
                    'ongkir' => (float) $src->ongkir,
                    'risiko' => (float) $src->risiko,
                    'harga_ecer' => (float) $src->harga_ecer,
                    'harga_bengkel' => (float) $src->harga_bengkel,
                    'stock' => 0,
                    'min_stock' => (int) $src->min_stock,
                    'warranty_months' => (int) ($src->warranty_months ?? 0),
                ];
            }
        }

        return Inertia::render('Items/Form', [
            'item' => null,
            'duplicateData' => $duplicateData,
            'movementCategory' => null,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request, null, true);
        $hppResult = $this->hppCalculator->calculateItemHpp(
            (float) $validated['harga_beli'],
            (float) ($validated['ongkir'] ?? 0),
            (float) ($validated['risiko'] ?? 0)
        );
        $hpp = (float) $hppResult['hpp'];

        if ((float) $validated['harga_bengkel'] < $hpp) {
            return back()
                ->withErrors(['harga_bengkel' => 'Harga bengkel (Rp ' . number_format((float) $validated['harga_bengkel'], 0, ',', '.') . ') tidak boleh lebih rendah dari HPP (Rp ' . number_format($hpp, 0, ',', '.') . ').'])
                ->withInput();
        }

        $validated['hpp'] = $hpp;
        $validated['ongkir'] = $validated['ongkir'] ?? 0;
        $validated['risiko'] = $validated['risiko'] ?? 0;
        $validated['stock'] = $validated['stock'] ?? 0;
        $validated['min_stock'] = $validated['min_stock'] ?? 0;
        $validated['warranty_months'] = $validated['warranty_months'] ?? 0;
        $validated['brand_id'] = $validated['brand_id'] ?: null;

        $item = Item::create($validated);

        $this->logActivity($request, 'create', "Menambah barang baru: [{$item->code}] {$item->name}");

        $redirect = redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
        if ((float) $validated['harga_ecer'] < $hpp) {
            $redirect->with('warning', 'Peringatan: Harga ecer lebih rendah dari HPP. Margin ecer negatif.');
        }

        return $redirect;
    }

    public function edit(Item $item): Response
    {
        $fastCutoff = now()->subDays(30)->toDateString();
        $mediumCutoff = now()->subDays(90)->toDateString();
        $lastSale = $item->last_sale_date?->toDateString();

        if ($lastSale && $lastSale >= $fastCutoff) {
            $movementCategory = 'fast';
        } elseif ($lastSale && $lastSale >= $mediumCutoff) {
            $movementCategory = 'medium';
        } else {
            $movementCategory = 'slow';
        }

        return Inertia::render('Items/Form', [
            'item' => $item,
            'duplicateData' => null,
            'movementCategory' => $movementCategory,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item->id, false);
        $hppResult = $this->hppCalculator->calculateItemHpp(
            (float) $validated['harga_beli'],
            (float) ($validated['ongkir'] ?? 0),
            (float) ($validated['risiko'] ?? 0)
        );
        $hpp = (float) $hppResult['hpp'];

        if ((float) $validated['harga_bengkel'] < $hpp) {
            return back()
                ->withErrors(['harga_bengkel' => 'Harga bengkel (Rp ' . number_format((float) $validated['harga_bengkel'], 0, ',', '.') . ') tidak boleh lebih rendah dari HPP (Rp ' . number_format($hpp, 0, ',', '.') . ').'])
                ->withInput();
        }

        $validated['hpp'] = $hpp;
        $validated['ongkir'] = $validated['ongkir'] ?? 0;
        $validated['risiko'] = $validated['risiko'] ?? 0;
        $validated['min_stock'] = $validated['min_stock'] ?? 0;
        $validated['warranty_months'] = $validated['warranty_months'] ?? 0;
        $validated['brand_id'] = $validated['brand_id'] ?: null;

        $item->update($validated);

        $this->logActivity($request, 'update', "Mengupdate barang: [{$item->code}] {$item->name}");

        $redirect = redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
        if ((float) $validated['harga_ecer'] < $hpp) {
            $redirect->with('warning', 'Peringatan: Harga ecer lebih rendah dari HPP. Margin ecer negatif.');
        }

        return $redirect;
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        if ($item->stock > 0) {
            return redirect()->route('items.index')->with(
                'error',
                "Tidak dapat menghapus barang dengan stok tersisa ({$item->stock} {$item->unit}). Kosongkan stok terlebih dahulu."
            );
        }

        $code = $item->code;
        $name = $item->name;
        $item->delete();

        $this->logActivity($request, 'delete', "Menghapus barang: [{$code}] {$name}");

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    public function nextCode(Request $request): JsonResponse
    {
        $prefix = strtoupper(trim($request->string('prefix')->toString()));
        if ($prefix === '') {
            return response()->json(['success' => false, 'message' => 'Prefix required'], 422);
        }

        return response()->json([
            'success' => true,
            'code' => $this->generateNextCode($prefix),
        ]);
    }

    public function quickAdd(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code'));
        $name = trim((string) $request->input('name'));
        $categoryId = (int) $request->input('category_id');

        if ($code === '' || $name === '' || $categoryId <= 0) {
            return response()->json(['success' => false, 'message' => 'Kode, nama, dan kategori wajib diisi'], 422);
        }

        if (Item::where('code', $code)->exists()) {
            return response()->json(['success' => false, 'message' => "Kode barang \"{$code}\" sudah digunakan"], 422);
        }

        $hargaBeli = (float) ($request->input('harga_beli') ?? $request->input('hpp') ?? 0);
        $ongkir = (float) ($request->input('ongkir') ?? 0);
        $risiko = (float) ($request->input('risiko') ?? 0);
        $hppResult = $this->hppCalculator->calculateItemHpp($hargaBeli, $ongkir, $risiko);
        $hpp = (float) $hppResult['hpp'];

        $hargaEcer = (float) ($request->input('harga_ecer') ?: round($hpp * 1.20));
        $hargaBengkel = (float) ($request->input('harga_bengkel') ?: round($hpp * 1.15));

        $item = Item::create([
            'code' => $code,
            'name' => $name,
            'category_id' => $categoryId,
            'brand_id' => $request->input('brand_id') ?: null,
            'unit' => $request->input('unit') ?: 'pcs',
            'harga_beli' => $hargaBeli,
            'ongkir' => $ongkir,
            'risiko' => $risiko,
            'hpp' => $hpp,
            'harga_ecer' => $hargaEcer,
            'harga_bengkel' => $hargaBengkel,
            'stock' => max(0, (int) ($request->input('stock') ?? 0)),
            'min_stock' => max(0, (int) ($request->input('min_stock') ?? 5)),
            'warranty_months' => max(0, (int) ($request->input('warranty_months') ?? 0)),
        ]);

        $this->logActivity($request, 'create', "Quick add barang: [{$item->code}] {$item->name}");

        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil ditambahkan',
            'item_id' => $item->id,
            'item' => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'harga_beli' => (float) $item->harga_beli,
                'hpp' => (float) $item->hpp,
                'stock' => (int) $item->stock,
                'min_stock' => (int) $item->min_stock,
                'movement_status' => 'new',
                'is_low_stock' => (int) $item->stock <= (int) $item->min_stock,
            ],
        ]);
    }

    private function generateNextCode(string $prefix): string
    {
        $cleanPrefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($prefix)) ?: 'BRG';
        $lastCode = Item::where('code', 'ilike', $cleanPrefix . '-%')
            ->orderByDesc('code')
            ->value('code');

        $nextNum = 1;
        if ($lastCode && preg_match('/(\d+)$/', $lastCode, $matches)) {
            $nextNum = ((int) $matches[1]) + 1;
        }

        while (Item::where('code', $cleanPrefix . '-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT))->exists()) {
            $nextNum++;
        }

        return $cleanPrefix . '-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }

    private function validateItem(Request $request, ?int $ignoreId = null, bool $requireStock = true): array
    {
        $rules = [
            'code' => ['required', 'string', 'max:50', Rule::unique('items', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit' => ['required', 'string', 'max:20'],
            'harga_beli' => ['required', 'numeric', 'gt:0'],
            'ongkir' => ['nullable', 'numeric', 'min:0'],
            'risiko' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'harga_ecer' => ['required', 'numeric', 'gt:0'],
            'harga_bengkel' => ['required', 'numeric', 'gt:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:120'],
        ];

        if ($requireStock) {
            $rules['stock'] = ['nullable', 'integer', 'min:0'];
        }

        return $request->validate($rules);
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'module' => 'items',
            'description' => $description,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
