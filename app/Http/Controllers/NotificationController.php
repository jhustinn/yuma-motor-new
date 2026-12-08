<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->notificationService->syncOperationalAlerts();

        $category = $request->string('category')->toString();
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString(); // unread | read
        $search = trim($request->string('search')->toString());

        $readMap = DB::table('app_notification_reads')
            ->where('user_id', $user->id)
            ->pluck('read_at', 'notification_id');

        $readIds = $readMap->keys()->all();

        $notifications = $this->notificationService->visibleQuery($user)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($status === 'unread' && ! empty($readIds), fn ($q) => $q->whereNotIn('id', $readIds))
            ->when($status === 'read', fn ($q) => empty($readIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $readIds))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub->where('title', 'ilike', "%{$search}%")->orWhere('message', 'ilike', "%{$search}%"));
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $notifications->getCollection()->transform(function (AppNotification $n) use ($readMap) {
            $readAt = $readMap->get($n->id);

            return [
                'id' => (int) $n->id,
                'type' => $n->type,
                'category' => $n->category,
                'title' => $n->title,
                'message' => $n->message,
                'url' => $n->url,
                'is_read' => $readAt !== null,
                'read_at' => $readAt,
                'created_at' => $n->created_at?->toDateTimeString(),
            ];
        });

        $allVisible = $this->notificationService->visibleQuery($user)->pluck('id')->all();
        $unreadCount = count(array_diff($allVisible, $readIds));

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filters' => [
                'category' => $category,
                'type' => $type,
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['unread_count' => 0, 'notifications' => [], 'new_items' => [], 'latest_id' => 0], 401);
        }

        $sinceId = max(0, $request->integer('since_id'));
        $limit = max(5, min(30, $request->integer('limit') ?: 15));

        return response()->json(
            $this->notificationService->feedForUser($user, $sinceId, $limit)
        );
    }

    public function markRead(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->notificationService->markRead($request->user(), $id);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $count = $this->notificationService->markAllRead($request->user());

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'marked' => $count]);
        }

        return back()->with('success', "{$count} notifikasi ditandai sudah dibaca.");
    }

    public function sendTest(Request $request): JsonResponse
    {
        $user = $request->user();
        $notification = $this->notificationService->notify(
            title: 'Uji Notifikasi Realtime',
            message: 'Notifikasi realtime YumaMotor aktif dan berjalan lancar (' . now()->format('H:i:s') . ').',
            type: 'success',
            category: 'system',
            url: '/notifications',
            userId: $user->id,
            actorId: $user->id
        );

        return response()->json([
            'success' => true,
            'notification' => $notification,
        ]);
    }
}
