<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use RuntimeException;

class InventoryService
{
    public function adjustStock(
        int $itemId,
        string $movementType,
        int $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $supplierId = null,
        ?float $cost = null,
        ?string $notes = null,
        ?int $userId = null,
        bool $updateLastSaleDate = false
    ): StockMovement {
        $item = Item::whereKey($itemId)->lockForUpdate()->firstOrFail();
        $before = (int) $item->stock;

        if ($movementType === 'in') {
            $after = $before + $quantity;
        } elseif ($movementType === 'out') {
            if ($before < $quantity) {
                throw new RuntimeException("Stok {$item->name} tidak mencukupi (tersedia: {$before}, diminta: {$quantity}).");
            }
            $after = $before - $quantity;
        } elseif ($movementType === 'adjustment') {
            $after = $quantity; // For opname: quantity is the new physical stock count
        } else {
            throw new RuntimeException("Tipe mutasi stok tidak valid: {$movementType}");
        }

        $item->stock = $after;
        if ($updateLastSaleDate && $movementType === 'out') {
            $item->last_sale_date = now()->toDateString();
        }
        $item->save();

        $movement = StockMovement::create([
            'item_id' => $item->id,
            'movement_type' => $movementType,
            'quantity' => $movementType === 'adjustment' ? abs($after - $before) : $quantity,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'supplier_id' => $supplierId,
            'cost' => $cost,
            'notes' => $notes,
            'user_id' => $userId,
        ]);

        if (in_array($movementType, ['out', 'adjustment'], true) && $after <= (int) $item->min_stock) {
            app(NotificationService::class)->notify(
                title: $after <= 0 ? "Stok Habis: {$item->name}" : "Stok Menipis: {$item->name}",
                message: "[{$item->code}] Tersisa {$after} {$item->unit} (min. {$item->min_stock} {$item->unit}).",
                type: $after <= 0 ? 'danger' : 'warning',
                category: 'stock',
                url: '/purchase-orders/reorder-alerts',
                referenceType: 'item',
                referenceId: $item->id,
                dedupeKey: "low_stock:{$item->id}:" . now()->toDateString() . ":s{$after}",
                actorId: $userId
            );
        }

        return $movement;
    }
}
