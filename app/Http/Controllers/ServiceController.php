<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $currentHppPerJam = (float) (DB::table('mechanic_costs')->orderByDesc('year')->orderByDesc('month')->value('hpp_per_jam') ?? 0);

        $services = Service::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'ilike', "%{$search}%")
                        ->orWhere('name', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $services->getCollection()->transform(function (Service $srv) {
            $hpp = (float) $srv->hpp_per_jam;
            $srv->min_price = round($hpp * 2, 2);
            $srv->margin_pct = $hpp > 0 ? round((((float) $srv->harga_jual - $hpp) / $hpp) * 100, 1) : 0.0;
            $srv->is_low_margin = $hpp > 0 && (float) $srv->harga_jual < $srv->min_price;

            return $srv;
        });

        return Inertia::render('Services/Index', [
            'services' => $services,
            'currentHppPerJam' => $currentHppPerJam,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Service::create($this->validateService($request));

        return redirect()->route('services.index')->with('success', 'Jasa berhasil ditambahkan.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($this->validateService($request, $service->id));

        return redirect()->route('services.index')->with('success', 'Jasa berhasil diperbarui.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return redirect()->route('services.index')->with('success', 'Jasa berhasil dihapus.');
    }

    private function validateService(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('services', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:200'],
            'hpp_per_jam' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'estimated_duration' => ['required', 'integer', 'min:1'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'warranty_km' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
