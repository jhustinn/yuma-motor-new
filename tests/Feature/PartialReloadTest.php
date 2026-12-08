<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PartialReloadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_items_partial_reload_returns_only_table_and_filters(): void
    {
        $user = User::factory()->create([
            'username' => 'partial_test_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $version = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request()) ?? '';

        $response = $this->actingAs($user)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'Items/Index',
                'X-Inertia-Partial-Data' => 'items,filters',
            ])
            ->get(route('items.index', ['page' => 1, 'sort_by' => 'stock', 'sort_dir' => 'desc']));

        $response->assertOk()
            ->assertJsonPath('component', 'Items/Index')
            ->assertJsonStructure([
                'props' => ['items', 'filters'],
            ]);

        $props = $response->json('props');
        $this->assertArrayNotHasKey('categories', $props);
        $this->assertArrayNotHasKey('brands', $props);
        $this->assertArrayNotHasKey('flash', $props);
    }

    public function test_sort_asc_desc_persists_across_next_pagination(): void
    {
        $user = User::factory()->create([
            'username' => 'sort_page_test_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $version = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request()) ?? '';

        // Items page 2 keeps sort_by & sort_dir & per_page
        $itemsRes = $this->actingAs($user)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'Items/Index',
                'X-Inertia-Partial-Data' => 'items,filters',
            ])
            ->get(route('items.index', ['sort_by' => 'stock', 'sort_dir' => 'desc', 'per_page' => 10, 'page' => 2]));

        $itemsRes->assertOk()
            ->assertJsonPath('props.filters.sort_by', 'stock')
            ->assertJsonPath('props.filters.sort_dir', 'desc')
            ->assertJsonPath('props.filters.per_page', 10)
            ->assertJsonPath('props.items.current_page', 2);

        $links = $itemsRes->json('props.items.links') ?? [];
        $page1Url = $links[1]['url'] ?? '';
        $this->assertStringContainsString('sort_by=stock', $page1Url);
        $this->assertStringContainsString('sort_dir=desc', $page1Url);

        // Activity logs keeps sort_by & sort_dir across pagination
        $logsRes = $this->actingAs($user)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'ActivityLogs/Index',
                'X-Inertia-Partial-Data' => 'logs,filters',
            ])
            ->get(route('activity-logs.index', ['sort_by' => 'created_at', 'sort_dir' => 'asc', 'page' => 2]));

        $logsRes->assertOk()
            ->assertJsonPath('props.filters.sort_by', 'created_at')
            ->assertJsonPath('props.filters.sort_dir', 'asc');
    }
}
