<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleBusinessRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_perhitungan_penjualan_desimal_dan_pembulatan_rupiah_akurat_serta_nota_lama_tidak_berubah(): void
    {
        Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admintest',
            'password' => bcrypt('123456'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        $cat = Category::create(['name' => 'Sayur']);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Cabai Merah',
            'unit' => 'kg',
            'cost_price' => 30000,
            'sell_price' => 40000,
            'is_active' => true,
        ]);

        $client = Client::create(['name' => 'Warung Test', 'is_active' => true]);

        $this->actingAs($admin)->post(route('sales.store'), [
            'sold_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'client_mode' => 'existing',
            'client_id' => $client->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 0.25,
                    'cost_price' => 30000,
                    'sell_price' => 40000,
                ],
            ],
        ])->assertRedirect(route('sales.index'));

        $sale = Sale::first();
        $this->assertEquals(10000, $sale->total);
        $this->assertEquals(7500, $sale->total_cost);
        $this->assertEquals(2500, $sale->total_profit);

        $product->update(['cost_price' => 50000, 'sell_price' => 60000]);

        $sale->refresh();
        $this->assertEquals(10000, $sale->total);
        $this->assertEquals(40000, $sale->items->first()->sell_price);
    }
}
