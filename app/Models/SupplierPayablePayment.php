<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayablePayment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'supplier_payable_id',
        'payment_date',
        'payment_amount',
        'payment_method',
        'remaining_after_payment',
        'notes',
        'paid_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'payment_amount' => 'float',
            'remaining_after_payment' => 'float',
        ];
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(SupplierPayable::class, 'supplier_payable_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
