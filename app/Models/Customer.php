<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'customer_type',
        'address',
        'vehicle_info',
        'credit_limit',
        'total_piutang',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'float',
            'total_piutang' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
