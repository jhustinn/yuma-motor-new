<?php

namespace App\Events;

use App\Models\AppNotification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $notificationPayload;

    public function __construct(
        public AppNotification $notification
    ) {
        $this->notificationPayload = [
            'id' => (int) $notification->id,
            'type' => $notification->type,
            'category' => $notification->category,
            'title' => $notification->title,
            'message' => $notification->message,
            'url' => $notification->url,
            'is_read' => false,
            'read_at' => null,
            'created_at' => $notification->created_at?->toDateTimeString() ?? now()->toDateTimeString(),
        ];
    }

    public function broadcastOn(): array
    {
        if ($this->notification->user_id) {
            return [new PrivateChannel("notifications.user.{$this->notification->user_id}")];
        }

        if ($this->notification->target_role) {
            return [new PrivateChannel("notifications.role.{$this->notification->target_role}")];
        }

        return [new PrivateChannel('notifications.global')];
    }

    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    public function broadcastWith(): array
    {
        return [
            'notification' => $this->notificationPayload,
        ];
    }
}
