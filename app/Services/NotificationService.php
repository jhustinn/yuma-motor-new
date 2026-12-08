<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\AppNotification;
use App\Models\Item;
use App\Models\Piutang;
use App\Models\SupplierPayable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function notify(
        string $title,
        string $message,
        string $type = 'info',
        string $category = 'system',
        ?string $url = null,
        ?int $userId = null,
        ?string $targetRole = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $dedupeKey = null,
        ?int $actorId = null
    ): ?AppNotification {
        if ($dedupeKey && AppNotification::where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        $notification = AppNotification::create([
            'user_id' => $userId,
            'target_role' => $targetRole,
            'type' => $type,
            'category' => $category,
            'title' => mb_substr($title, 0, 160),
            'message' => $message,
            'url' => $url,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'dedupe_key' => $dedupeKey,
            'actor_id' => $actorId,
        ]);

        try {
            NotificationCreated::dispatch($notification);
        } catch (\Throwable) {
            // Do not break business transactions if Reverb server is offline
        }

        return $notification;
    }

    public function visibleQuery(User $user): Builder
    {
        return AppNotification::query()
            ->where(function (Builder $q) use ($user) {
                $q->whereNull('user_id')->orWhere('user_id', $user->id);
            })
            ->where(function (Builder $q) use ($user) {
                $q->whereNull('target_role')->orWhere('target_role', $user->role);
            });
    }

    public function syncOperationalAlerts(): void
    {
        $lockKey = 'yuma_notifications_operational_sync';
        if (! Cache::add($lockKey, true, now()->addSeconds(60))) {
            return;
        }

        $today = now()->toDateString();

        // 1. Stok Kritis / Menipis
        $lowStockItems = Item::whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'code', 'name', 'stock', 'min_stock', 'unit']);

        foreach ($lowStockItems as $item) {
            $isOut = (int) $item->stock <= 0;
            $this->notify(
                title: $isOut ? "Stok Habis: {$item->name}" : "Stok Menipis: {$item->name}",
                message: "[{$item->code}] Tersisa {$item->stock} {$item->unit} (batas min. {$item->min_stock} {$item->unit}).",
                type: $isOut ? 'danger' : 'warning',
                category: 'stock',
                url: '/purchase-orders/reorder-alerts',
                referenceType: 'item',
                referenceId: $item->id,
                dedupeKey: "low_stock:{$item->id}:{$today}"
            );
        }

        // 2. Piutang Jatuh Tempo
        $overdueReceivables = Piutang::with('customer:id,name')
            ->where('status', '!=', 'lunas')
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        foreach ($overdueReceivables as $p) {
            $customerName = $p->customer?->name ?? 'Customer';
            $sisa = number_format((float) $p->remaining_amount, 0, ',', '.');
            $this->notify(
                title: "Piutang Jatuh Tempo: {$p->invoice_number}",
                message: "{$customerName} — sisa Rp {$sisa} (tempo {$p->due_date?->format('d/m/Y')}).",
                type: 'warning',
                category: 'receivable',
                url: '/receivables',
                referenceType: 'piutang',
                referenceId: $p->id,
                dedupeKey: "overdue_piutang:{$p->id}:{$today}"
            );
        }

        // 3. Utang Supplier Segera / Jatuh Tempo (Admin)
        $dueSoon = now()->addDays(3)->toDateString();
        $duePayables = SupplierPayable::with('supplier:id,name')
            ->where('status', '!=', 'lunas')
            ->whereDate('due_date', '<=', $dueSoon)
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        foreach ($duePayables as $sp) {
            $supName = $sp->supplier?->name ?? 'Supplier';
            $sisa = number_format((float) $sp->remaining_amount, 0, ',', '.');
            $isLate = $sp->due_date && $sp->due_date->toDateString() < $today;
            $this->notify(
                title: ($isLate ? 'Utang Supplier Jatuh Tempo: ' : 'Utang Supplier Mendekati Tempo: ') . $sp->invoice_number,
                message: "{$supName} — sisa Rp {$sisa} (tempo {$sp->due_date?->format('d/m/Y')}).",
                type: $isLate ? 'danger' : 'warning',
                category: 'payable',
                url: '/payables',
                targetRole: 'admin',
                referenceType: 'supplier_payable',
                referenceId: $sp->id,
                dedupeKey: "due_payable:{$sp->id}:{$today}"
            );
        }
    }

    public function feedForUser(User $user, int $sinceId = 0, int $limit = 15): array
    {
        $this->syncOperationalAlerts();

        $base = $this->visibleQuery($user);
        $latestId = (int) ((clone $base)->max('id') ?? 0);

        $readIds = DB::table('app_notification_reads')
            ->where('user_id', $user->id)
            ->pluck('read_at', 'notification_id');

        $recent = (clone $base)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (AppNotification $n) use ($readIds) {
                $readAt = $readIds->get($n->id);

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
            })
            ->values();

        $newItems = $sinceId > 0
            ? $recent->filter(fn (array $n) => $n['id'] > $sinceId && ! $n['is_read'])->values()
            : collect();

        $allVisibleIds = (clone $base)->pluck('id')->all();
        $unreadCount = count(array_diff($allVisibleIds, $readIds->keys()->all()));

        return [
            'latest_id' => $latestId,
            'unread_count' => $unreadCount,
            'notifications' => $recent,
            'new_items' => $newItems,
        ];
    }

    public function markRead(User $user, int $notificationId): void
    {
        DB::table('app_notification_reads')->updateOrInsert(
            ['notification_id' => $notificationId, 'user_id' => $user->id],
            ['read_at' => now()]
        );
    }

    public function markAllRead(User $user): int
    {
        $ids = $this->visibleQuery($user)->pluck('id')->all();
        if (empty($ids)) {
            return 0;
        }

        $alreadyRead = DB::table('app_notification_reads')
            ->where('user_id', $user->id)
            ->whereIn('notification_id', $ids)
            ->pluck('notification_id')
            ->all();

        $toInsert = array_diff($ids, $alreadyRead);
        if (empty($toInsert)) {
            return 0;
        }

        $now = now();
        $rows = array_map(fn (int $id) => [
            'notification_id' => $id,
            'user_id' => $user->id,
            'read_at' => $now,
        ], $toInsert);

        DB::table('app_notification_reads')->insert($rows);

        return count($rows);
    }
}
