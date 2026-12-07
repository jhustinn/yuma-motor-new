<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'invoice_number',
        'transaction_date',
        'customer_name',
        'customer_phone',
        'customer_id',
        'customer_type',
        'vehicle_info',
        'subtotal_items',
        'subtotal_services',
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
        'transaction_data',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'due_date' => 'date',
            'subtotal_items' => 'float',
            'subtotal_services' => 'float',
            'subtotal' => 'float',
            'discount_value' => 'float',
            'discount_amount' => 'float',
            'total' => 'float',
            'payment_amount' => 'float',
            'payment_change' => 'float',
            'down_payment' => 'float',
            'transaction_data' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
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
