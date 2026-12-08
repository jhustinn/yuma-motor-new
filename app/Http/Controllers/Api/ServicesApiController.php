<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServicesApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:read')) {
            return $err;
        }

        $search = trim($request->string('search')->toString());

        $services = Service::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"));
            })
            ->orderBy('name')
            ->get();

        $formatted = $services->map(fn (Service $service) => $this->formatService($service))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function search(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:read')) {
            return $err;
        }

        $keyword = trim($request->string('q')->toString());
        if (mb_strlen($keyword) < 2) {
            return $this->ok([], '', 200, ['total' => 0]);
        }

        $services = Service::query()
            ->where(fn ($q) => $q->where('name', 'ilike', "%{$keyword}%")->orWhere('code', 'ilike', "%{$keyword}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();

        $formatted = $services->map(fn (Service $service) => $this->formatService($service))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:read')) {
            return $err;
        }

        $service = Service::find($id);
        if (! $service) {
            return $this->fail('Jasa tidak ditemukan', 404);
        }

        return $this->ok($this->formatService($service, true));
    }

    public function store(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat menambah jasa.')) {
            return $err;
        }

        $code = strtoupper(trim((string) $request->input('code', '')));
        $name = trim((string) $request->input('name', ''));
        $hargaJual = $request->input('harga_jual');

        if ($code === '' || $name === '' || $hargaJual === null) {
            return $this->fail('Field wajib diisi: code, name, harga_jual', 400);
        }

        if (Service::where('code', $code)->exists()) {
            return $this->fail('Kode jasa sudah digunakan', 400);
        }

        $hpp = (float) ($request->input('hpp_per_jam') ?? 0);
        $harga = (float) $hargaJual;

        if ($hpp > 0 && $harga < $hpp) {
            return $this->fail('Harga jual tidak boleh lebih kecil dari HPP per jam', 400);
        }

        $service = Service::create([
            'code' => $code,
            'name' => $name,
            'harga_jual' => $harga,
            'hpp_per_jam' => $hpp,
            'estimated_duration' => max(1, (int) ($request->input('estimated_duration') ?? 60)),
        ]);

        $this->logApiActivity($request, 'create', 'services', "Menambah jasa [{$service->code}] {$service->name}");

        return $this->ok($this->formatService($service, true), 'Jasa berhasil ditambahkan', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat mengubah jasa.')) {
            return $err;
        }

        $service = Service::find($id);
        if (! $service) {
            return $this->fail('Jasa tidak ditemukan', 404);
        }

        $updateData = [];
        if ($request->filled('code')) {
            $newCode = strtoupper(trim((string) $request->input('code')));
            if ($newCode !== $service->code && Service::where('code', $newCode)->where('id', '!=', $id)->exists()) {
                return $this->fail('Kode jasa sudah digunakan', 400);
            }
            $updateData['code'] = $newCode;
        }
        if ($request->filled('name')) {
            $updateData['name'] = trim((string) $request->input('name'));
        }
        if ($request->has('harga_jual')) {
            $updateData['harga_jual'] = (float) $request->input('harga_jual');
        }
        if ($request->has('hpp_per_jam')) {
            $updateData['hpp_per_jam'] = (float) $request->input('hpp_per_jam');
        }
        if ($request->has('estimated_duration')) {
            $updateData['estimated_duration'] = max(1, (int) $request->input('estimated_duration'));
        }

        $hpp = $updateData['hpp_per_jam'] ?? (float) $service->hpp_per_jam;
        $harga = $updateData['harga_jual'] ?? (float) $service->harga_jual;
        if ($hpp > 0 && $harga < $hpp) {
            return $this->fail('Harga jual tidak boleh lebih kecil dari HPP per jam', 400);
        }

        if (empty($updateData)) {
            return $this->fail('Tidak ada data yang diubah', 400);
        }

        $service->update($updateData);
        $this->logApiActivity($request, 'update', 'services', "Mengubah jasa [{$service->code}] {$service->name}");

        return $this->ok($this->formatService($service->fresh(), true), 'Jasa berhasil diupdate');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'services:write')) {
            return $err;
        }
        if ($err = $this->requireAdmin($request, 'Akses ditolak. Hanya admin yang dapat menghapus jasa.')) {
            return $err;
        }

        $service = Service::find($id);
        if (! $service) {
            return $this->fail('Jasa tidak ditemukan', 404);
        }

        $code = $service->code;
        $name = $service->name;
        $service->delete();

        $this->logApiActivity($request, 'delete', 'services', "Menghapus jasa [{$code}] {$name}");

        return $this->ok(null, 'Jasa berhasil dihapus');
    }

    private function formatService(Service $service, bool $detailed = false): array
    {
        $minutes = (int) $service->estimated_duration;
        $durationText = $minutes < 60
            ? "{$minutes} menit"
            : (floor($minutes / 60) . ' jam' . ($minutes % 60 > 0 ? ' ' . ($minutes % 60) . ' menit' : ''));

        $data = [
            'id' => (int) $service->id,
            'code' => $service->code,
            'name' => $service->name,
            'harga_jual' => $this->formatCurrency($service->harga_jual),
            'estimated_duration' => $minutes,
            'duration_text' => $durationText,
        ];

        if ($detailed) {
            $data['hpp_per_jam'] = $this->formatCurrency($service->hpp_per_jam);
            $data['created_at'] = $service->created_at?->toDateTimeString();
            $data['updated_at'] = $service->updated_at?->toDateTimeString();
        }

        return $data;
    }
}
