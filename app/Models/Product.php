<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Product extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'category_id',
        'name',
        'unit',
        'cost_price',
        'sell_price',
        'is_active',
        'track_stock',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'sell_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['category_id', 'name', 'unit', 'cost_price', 'sell_price', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('Barang');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories()
    {
        return $this->hasMany(PriceHistory::class)->latest('created_at');
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function wastes()
    {
        return $this->hasMany(Waste::class);
    }
}
