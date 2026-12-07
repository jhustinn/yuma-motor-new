<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'code',
        'name',
        'hpp_per_jam',
        'harga_jual',
        'estimated_duration',
        'warranty_days',
        'warranty_km',
    ];

    protected function casts(): array
    {
        return [
            'hpp_per_jam' => 'float',
            'harga_jual' => 'float',
            'estimated_duration' => 'integer',
            'warranty_days' => 'integer',
            'warranty_km' => 'integer',
        ];
    }
}
