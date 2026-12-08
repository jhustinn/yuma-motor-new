<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Services\HppCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemsApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly HppCalculatorService $hppCalculator
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:read')) {
            return $err;
        }

        $categoryId = $request->integer('category_id');
        $lowStock = $request->boolean('low_stock');
        $search = trim($request->string('search')->toString());

        $items = Item::query()
            ->with('category:id,name')
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($lowStock, fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"));
            })
            ->orderBy('name')
            ->get();

        $formatted = $items->map(fn (Item $item) => $this->formatItem($item))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function search(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:read')) {
            return $err;
        }

        $keyword = trim($request->string('q')->toString());
        if (mb_strlen($keyword) < 2) {
            return $this->ok([], '', 200, ['total' => 0]);
        }

        $items = Item::query()
            ->with('category:id,name')
            ->where(fn ($q) => $q->where('name', 'ilike', "%{$keyword}%")->orWhere('code', 'ilike', "%{$keyword}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();

        $formatted = $items->map(fn (Item $item) => $this->formatItem($item))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:read')) {
            return $err;
        }

        $item = Item::with('category:id,name')->find($id);
        if (! $item) {
            return $this->fail('Item tidak ditemukan', 404);
        }

        return $this->ok($this->formatItem($item, true));
    }

    public function categories(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:read')) {
            return $err;
        }

        $categories = Category::orderBy('name')->get(['id', 'name', 'description'])->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => $c->name,
            'description' => $c->description,
        ]);

        return $this->ok($categories);
    }

    public function lowStock(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:read')) {
            return $err;
        }

        $items = Item::with('category:id,name')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $formatted = $items->map(fn (Item $item) => $this->formatItem($item))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat menambah barang.')) {
            return $err;
        }

        $code = strtoupper(trim((string) $request->input('code', '')));
        $name = trim((string) $request->input('name', ''));
        $unit = trim((string) $request->input('unit', ''));
        $hargaBeli = $request->input('harga_beli');
        $hargaEcer = $request->input('harga_ecer') ?? $request->input('harga_jual');

        if ($code === '' || $name === '' || $unit === '' || $hargaBeli === null || $hargaEcer === null) {
            return $this->fail('Field wajib diisi: code, name, unit, harga_beli, harga_jual/harga_ecer', 400);
        }

        if (Item::where('code', $code)->exists()) {
            return $this->fail('Kode barang sudah digunakan', 400);
        }

        $ongkir = (float) ($request->input('ongkir') ?? 0);
        $risiko = (float) ($request->input('risiko') ?? 0);
        $hppResult = $this->hppCalculator->calculateItemHpp((float) $hargaBeli, $ongkir, $risiko);
        $hpp = (float) $hppResult['hpp'];

        $hargaEcerFloat = (float) $hargaEcer;
        $hargaBengkelFloat = (float) ($request->input('harga_bengkel') ?? $hargaEcerFloat);

        if ($hargaEcerFloat < $hpp) {
            return $this->fail('Harga jual tidak boleh lebih kecil dari HPP (Rp ' . number_format($hpp, 0, ',', '.') . ')', 400);
        }

        $categoryId = (int) ($request->input('category_id') ?: Category::orderBy('id')->value('id'));
        if (! $categoryId) {
            return $this->fail('Kategori wajib diisi', 400);
        }

        $item = Item::create([
            'code' => $code,
            'name' => $name,
            'category_id' => $categoryId,
            'unit' => $unit,
            'harga_beli' => (float) $hargaBeli,
            'ongkir' => $ongkir,
            'risiko' => $risiko,
            'hpp' => $hpp,
            'harga_ecer' => $hargaEcerFloat,
            'harga_bengkel' => $hargaBengkelFloat,
            'stock' => max(0, (int) ($request->input('stock') ?? 0)),
            'min_stock' => max(0, (int) ($request->input('min_stock') ?? 0)),
            'warranty_months' => max(0, (int) ($request->input('warranty_months') ?? 0)),
        ]);

        $this->logApiActivity($request, 'create', 'items', "Menambah barang [{$item->code}] {$item->name}");

        return $this->ok($this->formatItem($item->load('category:id,name'), true), 'Barang berhasil ditambahkan', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat mengubah barang.')) {
            return $err;
        }

        $item = Item::find($id);
        if (! $item) {
            return $this->fail('Item tidak ditemukan', 404);
        }

        $updateData = [];
        if ($request->filled('code')) {
            $newCode = strtoupper(trim((string) $request->input('code')));
            if ($newCode !== $item->code && Item::where('code', $newCode)->where('id', '!=', $id)->exists()) {
                return $this->fail('Kode barang sudah digunakan', 400);
            }
            $updateData['code'] = $newCode;
        }
        if ($request->filled('name')) {
            $updateData['name'] = trim((string) $request->input('name'));
        }
        if ($request->has('category_id')) {
            $updateData['category_id'] = (int) $request->input('category_id');
        }
        if ($request->filled('unit')) {
            $updateData['unit'] = trim((string) $request->input('unit'));
        }
        if ($request->has('min_stock')) {
            $updateData['min_stock'] = max(0, (int) $request->input('min_stock'));
        }

        $hargaBeli = $request->has('harga_beli') ? (float) $request->input('harga_beli') : (float) $item->harga_beli;
        $ongkir = $request->has('ongkir') ? (float) $request->input('ongkir') : (float) $item->ongkir;
        $risiko = $request->has('risiko') ? (float) $request->input('risiko') : (float) $item->risiko;

        if ($request->hasAny(['harga_beli', 'ongkir', 'risiko'])) {
            $hppResult = $this->hppCalculator->calculateItemHpp($hargaBeli, $ongkir, $risiko);
            $updateData['harga_beli'] = $hargaBeli;
            $updateData['ongkir'] = $ongkir;
            $updateData['risiko'] = $risiko;
            $updateData['hpp'] = (float) $hppResult['hpp'];
        }

        if ($request->has('harga_jual') || $request->has('harga_ecer')) {
            $updateData['harga_ecer'] = (float) ($request->input('harga_ecer') ?? $request->input('harga_jual'));
        }
        if ($request->has('harga_bengkel')) {
            $updateData['harga_bengkel'] = (float) $request->input('harga_bengkel');
        }

        $hpp = $updateData['hpp'] ?? (float) $item->hpp;
        $hargaEcer = $updateData['harga_ecer'] ?? (float) $item->harga_ecer;
        if ($hargaEcer < $hpp) {
            return $this->fail('Harga jual tidak boleh lebih kecil dari HPP (Rp ' . number_format($hpp, 0, ',', '.') . ')', 400);
        }

        if (empty($updateData)) {
            return $this->fail('Tidak ada data yang diubah', 400);
        }

        $item->update($updateData);
        $this->logApiActivity($request, 'update', 'items', "Mengubah barang [{$item->code}] {$item->name}");

        return $this->ok($this->formatItem($item->fresh('category:id,name'), true), 'Barang berhasil diupdate');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'items:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat menghapus barang.')) {
            return $err;
        }

        $item = Item::find($id);
        if (! $item) {
            return $this->fail('Item tidak ditemukan', 404);
        }

        if ((int) $item->stock > 0) {
            return $this->fail('Tidak dapat menghapus barang yang masih memiliki stok', 400);
        }

        $code = $item->code;
        $name = $item->name;
        $item->delete();

        $this->logApiActivity($request, 'delete', 'items', "Menghapus barang [{$code}] {$name}");

        return $this->ok(null, 'Barang berhasil dihapus');
    }

    private function formatItem(Item $item, bool $detailed = false): array
    {
        $hargaJual = (float) ($item->harga_ecer ?? 0);

        $data = [
            'id' => (int) $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'category' => $item->category?->name,
            'category_id' => $item->category_id ? (int) $item->category_id : null,
            'unit' => $item->unit,
            'stock' => (int) $item->stock,
            'min_stock' => (int) $item->min_stock,
            'is_low_stock' => (int) $item->stock <= (int) $item->min_stock,
            'harga_jual' => $this->formatCurrency($hargaJual),
            'harga_ecer' => $this->formatCurrency($item->harga_ecer),
            'harga_bengkel' => $this->formatCurrency($item->harga_bengkel),
            'hpp' => $this->formatCurrency($item->hpp),
        ];

        if ($detailed) {
            $data['harga_beli'] = $this->formatCurrency($item->harga_beli);
            $data['ongkir'] = $this->formatCurrency($item->ongkir);
            $data['risiko'] = (float) $item->risiko;
            $data['last_sale_date'] = $item->last_sale_date?->toDateString();
            $data['created_at'] = $item->created_at?->toDateTimeString();
            $data['updated_at'] = $item->updated_at?->toDateTimeString();
        }

        return $data;
    }
}
