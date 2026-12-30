<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    public const PAGE_OPTIONS = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'group' => 'Utama'],
        ['key' => 'sales.create', 'label' => 'Catat Penjualan (Kasir)', 'group' => 'Operasional Harian'],
        ['key' => 'sales.index', 'label' => 'Daftar Transaksi', 'group' => 'Operasional Harian'],
        ['key' => 'wastes', 'label' => 'Barang Rusak / Susut', 'group' => 'Operasional Harian'],
        ['key' => 'clients', 'label' => 'Data Client', 'group' => 'Operasional Harian'],
        ['key' => 'products', 'label' => 'Master Barang', 'group' => 'Data Master & Paket'],
        ['key' => 'packages', 'label' => 'Paket Penjualan', 'group' => 'Data Master & Paket'],
        ['key' => 'reports', 'label' => 'Laporan Keuangan', 'group' => 'Laporan & Pengaturan'],
        ['key' => 'stock-movements', 'label' => 'Laporan Stok', 'group' => 'Laporan & Pengaturan'],
        ['key' => 'stock-adjustments', 'label' => 'Penyesuaian Stok', 'group' => 'Laporan & Pengaturan'],
        ['key' => 'audit-logs', 'label' => 'Audit Trail', 'group' => 'Laporan & Pengaturan'],
        ['key' => 'settings', 'label' => 'Pengaturan Usaha', 'group' => 'Laporan & Pengaturan'],
    ];

    protected $fillable = [
        'name',
        'username',
        'avatar',
        'password',
        'is_active',
        'allowed_pages',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['avatar_url'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'allowed_pages' => 'array',
        ];
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? '/storage/' . ltrim($this->avatar, '/') : null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->username === 'IT.DuaPersada' || $this->hasRole('Super Admin');
    }

    public function canAccessPage(string $page): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($page === 'users') {
            return false;
        }

        $pages = $this->allowed_pages ?? [];
        return is_array($pages) && in_array($page, $pages, true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'username', 'is_active', 'allowed_pages'])
            ->logOnlyDirty()
            ->useLogName('User');
    }

    public function client()
    {
        return $this->hasOne(Client::class);
    }
}
