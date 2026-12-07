<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'service_order_id',
        'item_type',
        'item_id',
        'item_code',
        'item_name',
        'quantity',
        'hpp',
        'price',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'hpp' => 'float',
            'price' => 'float',
            'subtotal' => 'float',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }
}
