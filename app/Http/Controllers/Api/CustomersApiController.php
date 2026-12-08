<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Piutang;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomersApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'customers:read')) {
            return $err;
        }

        $search = trim($request->string('search')->toString());
        $hasPiutang = $request->boolean('has_piutang');

        $customers = Customer::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub->where('name', 'ilike', "%{$search}%")->orWhere('phone', 'ilike', "%{$search}%"));
            })
            ->when($hasPiutang, fn ($q) => $q->where('total_piutang', '>', 0))
            ->orderBy('name')
            ->get();

        $formatted = $customers->map(fn (Customer $c) => $this->formatCustomer($c))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function search(Request $request): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'customers:read')) {
            return $err;
        }

        $keyword = trim($request->string('q')->toString());
        if (mb_strlen($keyword) < 2) {
            return $this->ok([], '', 200, ['total' => 0]);
        }

        $customers = Customer::query()
            ->where(fn ($q) => $q->where('name', 'ilike', "%{$keyword}%")->orWhere('phone', 'ilike', "%{$keyword}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();

        $formatted = $customers->map(fn (Customer $c) => $this->formatCustomer($c))->values();

        return $this->ok($formatted, '', 200, ['total' => $formatted->count()]);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        if ($err = $this->requireAbility($request, 'customers:read')) {
            return $err;
        }

        $customer = Customer::find($id);
        if (! $customer) {
            return $this->fail('Customer tidak ditemukan', 404);
        }

        $allPiutang = Piutang::where('customer_id', $id)->get();
        $outstanding = $allPiutang->where('status', '!=', 'lunas')->sortBy('due_date')->values();

        return $this->ok([
            'customer' => $this->formatCustomer($customer, true),
            'piutang_summary' => [
                'total_count' => $allPiutang->count(),
                'outstanding_count' => $outstanding->count(),
                'paid_count' => $allPiutang->where('status', 'lunas')->count(),
                'total_amount' => $this->formatCurrency($allPiutang->sum('total_amount')),
                'total_paid' => $this->formatCurrency($allPiutang->sum('paid_amount')),
                'total_remaining' => $this->formatCurrency($allPiutang->sum('remaining_amount')),
            ],
            'outstanding_piutang' => $outstanding->map(function (Piutang $p) {
                $daysOver = max(0, (int) (now()->startOfDay()->diffInDays(Carbon::parse($p->due_date)->startOfDay(), false) * -1));

                return [
                    'id' => (int) $p->id,
                    'invoice_number' => $p->invoice_number,
                    'due_date' => $p->due_date?->toDateString(),
                    'remaining_amount' => $this->formatCurrency($p->remaining_amount),
                    'status' => $p->status,
                    'days_overdue' => $daysOver,
                    'is_overdue' => $daysOver > 0,
                ];
            })->values(),
        ]);
    }

    private function formatCustomer(Customer $c, bool $detailed = false): array
    {
        $data = [
            'id' => (int) $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'customer_type' => $c->customer_type ?? 'regular',
            'total_piutang' => $this->formatCurrency($c->total_piutang),
            'credit_limit' => $this->formatCurrency($c->credit_limit),
            'has_piutang' => (float) $c->total_piutang > 0,
        ];

        if ($detailed) {
            $data['address'] = $c->address;
            $data['vehicle_info'] = $c->vehicle_info;
            $data['is_active'] = (bool) $c->is_active;
            $data['available_credit'] = $this->formatCurrency(max(0, (float) $c->credit_limit - (float) $c->total_piutang));
            $data['created_at'] = $c->created_at?->toDateTimeString();
        }

        return $data;
    }
}
