<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = ['Admin', 'Owner', 'Staf', 'Pembeli'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@duapersada.test'],
            ['name' => 'Admin Dua Persada', 'password' => Hash::make('password123'), 'is_active' => true]
        );
        $admin->syncRoles(['Admin']);

        $owner = User::updateOrCreate(
            ['email' => 'owner@duapersada.test'],
            ['name' => 'Owner Dua Persada', 'password' => Hash::make('password123'), 'is_active' => true]
        );
        $owner->syncRoles(['Owner']);

        $staf = User::updateOrCreate(
            ['email' => 'staf@duapersada.test'],
            ['name' => 'Staf Kasir', 'password' => Hash::make('password123'), 'is_active' => true]
        );
        $staf->syncRoles(['Staf']);

        $pembeli = User::updateOrCreate(
            ['email' => 'pembeli@duapersada.test'],
            ['name' => 'Client Warung Bu Siti', 'password' => Hash::make('password123'), 'is_active' => true]
        );
        $pembeli->syncRoles(['Pembeli']);
    }
}
