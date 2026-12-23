<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Sale extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'invoice_no',
        'sold_at',
        'user_id',
        'client_id',
        'total',
        'total_cost',
        'total_profit',
        'payment_method',
        'payment_status',
        'paid_amount',
        'remaining_amount',
        'due_date',
        'payment_notes',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
        'due_date' => 'date',
        'paid_amount' => 'integer',
        'remaining_amount' => 'integer',
            'total' => 'integer',
            'total_cost' => 'integer',
            'total_profit' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['invoice_no', 'sold_at', 'client_id', 'total', 'total_cost', 'total_profit'])
            ->logOnlyDirty()
            ->useLogName('Penjualan');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class)->latest('paid_at');
    }
}
