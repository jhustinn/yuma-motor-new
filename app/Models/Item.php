<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category_id',
        'brand_id',
        'unit',
        'harga_beli',
        'ongkir',
        'risiko',
        'hpp',
        'harga_ecer',
        'harga_bengkel',
        'stock',
        'min_stock',
        'warranty_months',
        'last_sale_date',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'float',
            'ongkir' => 'float',
            'risiko' => 'float',
            'hpp' => 'float',
            'harga_ecer' => 'float',
            'harga_bengkel' => 'float',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'warranty_months' => 'integer',
            'last_sale_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
