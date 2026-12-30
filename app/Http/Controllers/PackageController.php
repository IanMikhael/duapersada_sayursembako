<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $packages = Package::with(['items.product'])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderByDesc('is_active')
            ->latest()
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString();

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.custom_sell_price' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated) {
            $package = Package::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            foreach ($validated['items'] as $item) {
                $package->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'custom_sell_price' => $item['custom_sell_price'] ?: null,
                ]);
            }
        });

        return back()->with('success', 'Paket penjualan berhasil dibuat.');
    }

    public function update(Request $request, Package $package)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.custom_sell_price' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $package) {
            $package->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $package->items()->delete();
            foreach ($validated['items'] as $item) {
                $package->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'custom_sell_price' => $item['custom_sell_price'] ?: null,
                ]);
            }
        });

        return back()->with('success', 'Paket penjualan berhasil diperbarui.');
    }

    public function destroy(Package $package)
    {
        $package->delete();
        return back()->with('success', 'Paket penjualan berhasil dihapus.');
    }
}
