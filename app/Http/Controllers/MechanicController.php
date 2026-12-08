<?php

namespace App\Http\Controllers;

use App\Models\Mechanic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MechanicController extends Controller
{
    public function index(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        $woStats = DB::table('service_orders')
            ->whereNotNull('mechanic_id')
            ->whereDate('order_date', '>=', $dateFrom)
            ->whereDate('order_date', '<=', $dateTo)
            ->groupBy('mechanic_id')
            ->selectRaw("
                mechanic_id,
                COUNT(*) FILTER (WHERE status = 'completed') as completed_count,
                COUNT(*) FILTER (WHERE status IN ('pending', 'in_progress')) as active_count,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN subtotal_services ELSE 0 END), 0) as service_revenue,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END), 0) as total_revenue
            ")
            ->get()
            ->keyBy('mechanic_id');

        $mechanics = Mechanic::orderBy('name')->get()->map(function ($m) use ($woStats) {
            $stat = $woStats->get($m->id);
            $serviceRev = (float) ($stat->service_revenue ?? 0);
            $commission = round($serviceRev * ((float) $m->commission_rate / 100), 2);

            return [
                'id' => $m->id,
                'name' => $m->name,
                'phone' => $m->phone,
                'specialty' => $m->specialty,
                'commission_rate' => (float) $m->commission_rate,
                'base_salary' => (float) $m->base_salary,
                'is_active' => $m->is_active,
                'notes' => $m->notes,
                'completed_count' => (int) ($stat->completed_count ?? 0),
                'active_count' => (int) ($stat->active_count ?? 0),
                'service_revenue' => $serviceRev,
                'total_revenue' => (float) ($stat->total_revenue ?? 0),
                'estimated_commission' => $commission,
                'estimated_total_pay' => (float) $m->base_salary + $commission,
            ];
        });

        $summary = [
            'active_mechanics' => $mechanics->where('is_active', true)->count(),
            'total_completed_wo' => $mechanics->sum('completed_count'),
            'total_service_revenue' => $mechanics->sum('service_revenue'),
            'total_commission' => $mechanics->sum('estimated_commission'),
        ];

        return Inertia::render('Mechanics/Index', [
            'mechanics' => $mechanics,
            'summary' => $summary,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        Mechanic::create($validated);

        return back()->with('success', "Mekanik {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Mechanic $mechanic): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $mechanic->update($validated);

        return back()->with('success', "Data mekanik {$mechanic->name} berhasil diperbarui.");
    }

    public function destroy(Mechanic $mechanic): RedirectResponse
    {
        $mechanic->delete();

        return back()->with('success', 'Data mekanik berhasil dihapus.');
    }
}
