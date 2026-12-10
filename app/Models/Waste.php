<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Waste extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'product_id',
        'qty',
        'cost_price',
        'total',
        'note',
        'wasted_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'cost_price' => 'integer',
            'total' => 'integer',
            'wasted_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'qty', 'cost_price', 'total', 'note', 'wasted_at'])
            ->logOnlyDirty()
            ->useLogName('Barang Rusak');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
