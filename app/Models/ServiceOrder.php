<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceOrder extends Model
{
    protected $fillable = [
        'wo_number',
        'order_date',
        'customer_name',
        'customer_phone',
        'customer_id',
        'customer_type',
        'vehicle_plate',
        'vehicle_type',
        'odometer_km',
        'keluhan',
        'subtotal_services',
        'subtotal_parts',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'total',
        'payment_amount',
        'payment_change',
        'payment_method',
        'payment_status',
        'down_payment',
        'due_date',
        'next_service_date',
        'status',
        'order_data',
        'user_id',
        'mechanic_id',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'due_date' => 'date',
            'subtotal_services' => 'float',
            'subtotal_parts' => 'float',
            'subtotal' => 'float',
            'discount_value' => 'float',
            'discount_amount' => 'float',
            'total' => 'float',
            'payment_amount' => 'float',
            'payment_change' => 'float',
            'down_payment' => 'float',
            'order_data' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(Mechanic::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
