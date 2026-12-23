<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'is_custom',
        'item_name',
        'item_unit',
        'qty',
        'cost_price',
        'sell_price',
        'subtotal',
        'cost_total',
        'profit',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'cost_price' => 'integer',
            'sell_price' => 'integer',
            'subtotal' => 'integer',
            'cost_total' => 'integer',
            'profit' => 'integer',
        ];
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
