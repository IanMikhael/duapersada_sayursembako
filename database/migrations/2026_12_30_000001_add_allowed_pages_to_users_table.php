<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'allowed_pages')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('allowed_pages')->nullable()->after('is_active');
            });
        }

        // Pastikan role Super Admin tersedia
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        // Backfill akses halaman user lama berdasarkan role agar tidak terkunci
        $adminPages = [
            'dashboard', 'sales.create', 'sales.index', 'wastes', 'clients',
            'products', 'packages', 'reports', 'stock-movements', 'stock-adjustments',
            'audit-logs', 'settings',
        ];
        $ownerPages = [
            'dashboard', 'sales.create', 'sales.index', 'wastes', 'clients',
            'products', 'packages', 'reports', 'stock-movements', 'stock-adjustments',
            'audit-logs',
        ];
        $stafPages = ['dashboard', 'sales.create', 'sales.index', 'wastes', 'clients'];
        $pembeliPages = ['dashboard', 'sales.index'];

        User::with('roles')->get()->each(function (User $u) use ($adminPages, $ownerPages, $stafPages, $pembeliPages) {
            if ($u->username === 'IT.DuaPersada') {
                $u->update(['allowed_pages' => null]);
                return;
            }
            if ($u->allowed_pages !== null) {
                return;
            }
            $role = $u->roles->first()?->name;
            $pages = match ($role) {
                'Admin' => $adminPages,
                'Owner' => $ownerPages,
                'Staf' => $stafPages,
                'Pembeli' => $pembeliPages,
                default => ['dashboard'],
            };
            $u->update(['allowed_pages' => $pages]);
        });

        // Buat / pastikan akun Super Admin tunggal IT.DuaPersada ada
        $superAdmin = User::firstOrCreate(
            ['username' => 'IT.DuaPersada'],
            [
                'name' => 'IT Dua Persada',
                'password' => Hash::make('DuaPersada@2026'),
                'is_active' => true,
                'allowed_pages' => null,
            ]
        );
        $superAdmin->syncRoles([$superAdminRole->name]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'allowed_pages')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('allowed_pages');
            });
        }
    }
};
