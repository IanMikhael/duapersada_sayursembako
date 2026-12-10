<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Client;
use App\Models\PriceHistory;
use App\Models\Product;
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

        foreach (['Admin', 'Owner', 'Staf', 'Pembeli'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            ['name' => 'Admin Dua Persada', 'password' => Hash::make('123456'), 'is_active' => true]
        );
        $admin->syncRoles(['Admin']);

        $owner = User::updateOrCreate(
            ['username' => 'owner'],
            ['name' => 'Owner Dua Persada', 'password' => Hash::make('123456'), 'is_active' => true]
        );
        $owner->syncRoles(['Owner']);

        $staf = User::updateOrCreate(
            ['username' => 'staf'],
            ['name' => 'Staf Kasir', 'password' => Hash::make('123456'), 'is_active' => true]
        );
        $staf->syncRoles(['Staf']);

        $userClient1 = User::updateOrCreate(
            ['username' => 'busiti'],
            ['name' => 'Warung Bu Siti', 'password' => Hash::make('123456'), 'is_active' => true]
        );
        $userClient1->syncRoles(['Pembeli']);

        Client::updateOrCreate(
            ['name' => 'Warung Bu Siti'],
            [
                'user_id' => $userClient1->id,
                'phone' => '081234567890',
                'address' => 'Pasar Induk Blok B No. 12',
                'is_active' => true,
            ]
        );

        Client::updateOrCreate(
            ['name' => 'Catering Berkah Jaya'],
            [
                'user_id' => null,
                'phone' => '082198765432',
                'address' => 'Jl. Melati Raya No. 45',
                'is_active' => true,
            ]
        );

        $sayur = Category::firstOrCreate(['name' => 'Sayur']);
        $sembako = Category::firstOrCreate(['name' => 'Sembako']);

        $items = [
            ['category_id' => $sayur->id, 'name' => 'Cabai Merah Keriting', 'unit' => 'kg', 'cost_price' => 38000, 'sell_price' => 45000],
            ['category_id' => $sayur->id, 'name' => 'Bawang Merah Brebes', 'unit' => 'kg', 'cost_price' => 32000, 'sell_price' => 38000],
            ['category_id' => $sayur->id, 'name' => 'Bayam Hijau Segar', 'unit' => 'ikat', 'cost_price' => 2500, 'sell_price' => 4000],
            ['category_id' => $sayur->id, 'name' => 'Tomat Merah', 'unit' => 'kg', 'cost_price' => 11000, 'sell_price' => 15000],
            ['category_id' => $sembako->id, 'name' => 'Beras Premium Pandan Wangi', 'unit' => 'kg', 'cost_price' => 13500, 'sell_price' => 15500],
            ['category_id' => $sembako->id, 'name' => 'Minyak Goreng Kita', 'unit' => 'liter', 'cost_price' => 15000, 'sell_price' => 17000],
            ['category_id' => $sembako->id, 'name' => 'Telur Ayam Negeri', 'unit' => 'kg', 'cost_price' => 26000, 'sell_price' => 29000],
            ['category_id' => $sembako->id, 'name' => 'Gula Pasir Putih', 'unit' => 'kg', 'cost_price' => 16000, 'sell_price' => 18000],
        ];

        foreach ($items as $item) {
            $product = Product::updateOrCreate(
                ['name' => $item['name']],
                $item + ['is_active' => true]
            );

            if ($product->priceHistories()->count() === 0) {
                PriceHistory::create([
                    'product_id' => $product->id,
                    'cost_price' => $product->cost_price,
                    'sell_price' => $product->sell_price,
                    'user_id' => $admin->id,
                ]);
            }
        }
    }
}
