<?php

namespace Tests\Feature;

use App\Events\NotificationCreated;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_service_dispatches_broadcast_event_on_correct_channel(): void
    {
        Event::fake([NotificationCreated::class]);

        $user = User::factory()->create([
            'username' => 'test_kasir_' . uniqid(),
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $globalNotif = app(NotificationService::class)->notify(
            title: 'Transaksi Uji',
            message: 'Total Rp 50.000',
            type: 'success',
            category: 'transaction',
            url: '/transactions/1'
        );

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($globalNotif) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

            return $event->notification->id === $globalNotif->id
                && in_array('private-notifications.global', $channels, true)
                && $event->broadcastAs() === 'notification.created';
        });

        $userNotif = app(NotificationService::class)->notify(
            title: 'Notifikasi Khusus User',
            message: 'Pesan privat',
            userId: $user->id
        );

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($user, $userNotif) {
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

            return $event->notification->id === $userNotif->id
                && in_array("private-notifications.user.{$user->id}", $channels, true);
        });
    }

    public function test_authenticated_user_can_fetch_feed_and_mark_read(): void
    {
        Event::fake([NotificationCreated::class]);

        $user = User::factory()->create([
            'username' => 'test_admin_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $notif = app(NotificationService::class)->notify(
            title: 'Stok Menipis Uji',
            message: 'Oli MPX2 tersisa 1 pcs',
            type: 'warning',
            category: 'stock',
            userId: $user->id
        );

        $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', fn ($c) => $c >= 1);

        $this->actingAs($user)
            ->postJson(route('notifications.read', $notif->id))
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_private_channel_authorization_and_test_endpoint(): void
    {
        Event::fake([NotificationCreated::class]);
        // Channel authorization only needs the driver to exist; give it dummy
        // credentials so the Pusher client can be constructed in CI.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);
        app(\Illuminate\Contracts\Broadcasting\Factory::class)->forgetDrivers();
        require base_path('routes/channels.php');

        $kasir = User::factory()->create([
            'username' => 'test_kasir_auth_' . uniqid(),
            'role' => 'kasir',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'username' => 'test_admin_auth_' . uniqid(),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Authorized global & own user & own role channels
        $this->actingAs($kasir)
            ->post('/broadcasting/auth', ['socket_id' => '12345.67890', 'channel_name' => 'private-notifications.global'])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->actingAs($kasir)
            ->post('/broadcasting/auth', ['socket_id' => '12345.67890', 'channel_name' => 'private-notifications.role.kasir'])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->actingAs($kasir)
            ->post('/broadcasting/auth', ['socket_id' => '12345.67890', 'channel_name' => "private-notifications.user.{$kasir->id}"])
            ->assertOk()
            ->assertJsonStructure(['auth']);

        // Forbidden other user & wrong role channels
        $this->actingAs($kasir)
            ->post('/broadcasting/auth', ['socket_id' => '12345.67890', 'channel_name' => 'private-notifications.role.admin'])
            ->assertForbidden();

        $this->actingAs($kasir)
            ->post('/broadcasting/auth', ['socket_id' => '12345.67890', 'channel_name' => "private-notifications.user.{$admin->id}"])
            ->assertForbidden();

        // /notifications/test endpoint creates & broadcasts notification
        $this->actingAs($kasir)
            ->postJson(route('notifications.test'))
            ->assertOk()
            ->assertJson(['success' => true]);

        Event::assertDispatched(NotificationCreated::class);
    }
}
