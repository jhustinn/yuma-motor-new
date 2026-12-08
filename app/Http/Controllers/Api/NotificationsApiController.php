<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationsApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            return $this->fail('User tidak aktif', 401);
        }

        $sinceId = max(0, (int) $request->input('since_id', 0));
        $limit = max(5, min(50, (int) $request->input('limit', 20)));

        $feed = $this->notificationService->feedForUser($user, $sinceId, $limit);

        return $this->ok($feed);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('Unauthorized', 401);
        }

        $this->notificationService->markRead($user, $id);

        return $this->ok(null, 'Notifikasi ditandai sudah dibaca');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('Unauthorized', 401);
        }

        $count = $this->notificationService->markAllRead($user);

        return $this->ok(['marked' => $count], "{$count} notifikasi ditandai sudah dibaca");
    }
}
