<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_routes_and_owner_analytics_props_render_successfully(): void
    {
        $neededRoutes = [
            'dashboard',
            'pos',
            'service-orders.create',
            'service-orders.index',
            'reports.index',
            'purchase-orders.index',
            'purchase-orders.reorder-alerts',
            'cashier-shifts.index',
            'cashflow.index',
            'budgets.index',
            'receivables.index',
            'payables.index',
            'transactions.index',
            'transactions.show',
        ];

        foreach ($neededRoutes as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route [{$routeName}] should exist.");
        }

        $user = User::factory()->create([
            'username' => 'dash_owner_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $version = app(HandleInertiaRequests::class)->version(request()) ?? '';

        $response = $this->actingAs($user)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
            ])
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertJsonPath('component', 'Dashboard')
            ->assertJsonStructure([
                'props' => [
                    'filters',
                    'categories',
                    'kpi' => [
                        'total_revenue',
                        'pos_revenue',
                        'so_revenue',
                        'total_orders',
                        'avg_order_value',
                        'total_hpp',
                        'gross_profit',
                        'profit_margin',
                        'operating_expenses',
                        'net_profit',
                        'net_margin',
                    ],
                    'operations' => [
                        'active_so_count',
                        'pending_po_count',
                        'pending_po_total',
                        'open_shift_count',
                        'open_shift_cash',
                    ],
                    'inventoryMetrics' => [
                        'sku_count',
                        'total_units',
                        'capital_value',
                        'retail_value',
                        'dead_stock_count',
                        'dead_stock_capital',
                    ],
                    'payablesSummary' => [
                        'total_amount',
                        'total_count',
                        'overdue_count',
                        'due_soon_list',
                    ],
                    'charts' => [
                        'daily_sales',
                        'category_distribution',
                        'revenue_mix' => [
                            'parts_revenue',
                            'services_revenue',
                            'retail_revenue',
                            'bengkel_revenue',
                            'payment_methods',
                        ],
                        'mechanic_performance',
                        'top_services',
                    ],
                    'periodComparison',
                    'insights',
                    'posBalances',
                    'receivablesSummary',
                    'lowStockItems',
                    'deadStockItems',
                    'overduePiutang',
                    'topProducts',
                    'recentTransactions',
                ],
            ]);
    }

    public function test_dashboard_partial_reload_filters_by_period_and_skips_lazy_categories(): void
    {
        $user = User::factory()->create([
            'username' => 'dash_partial_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $version = app(HandleInertiaRequests::class)->version(request()) ?? '';

        $response = $this->actingAs($user)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'Dashboard',
                'X-Inertia-Partial-Data' => 'filters,kpi,charts,operations',
            ])
            ->get(route('dashboard', [
                'period' => 'year',
                'selected_year' => date('Y'),
                'customer_type' => 'bengkel',
            ]));

        $response->assertOk()
            ->assertJsonPath('component', 'Dashboard')
            ->assertJsonPath('props.filters.period', 'year')
            ->assertJsonPath('props.filters.customer_type', 'bengkel')
            ->assertJsonMissingPath('props.categories');
    }
}
