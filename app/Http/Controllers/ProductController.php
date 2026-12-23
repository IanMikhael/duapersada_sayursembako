<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'priceHistories' => fn ($q) => $q->with('user')->limit(5)])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $request->only(['search', 'category_id']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'track_stock' => ['boolean'],
            'stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = Product::create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        PriceHistory::create([
            'product_id' => $product->id,
            'cost_price' => $product->cost_price,
            'sell_price' => $product->sell_price,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'track_stock' => ['boolean'],
            'stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        $priceChanged = $product->cost_price !== (int) $validated['cost_price']
            || $product->sell_price !== (int) $validated['sell_price'];

        $product->update($validated);

        if ($priceChanged) {
            PriceHistory::create([
                'product_id' => $product->id,
                'cost_price' => $product->cost_price,
                'sell_price' => $product->sell_price,
                'user_id' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return back()->with('success', 'Barang berhasil dihapus.');
    }

    public function adjustStock(Request $request, Product $product)
    {
        abort_unless($request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:add,subtract,set'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $qty = (float) $validated['qty'];

        if (!$product->track_stock) {
            $product->update(['track_stock' => true]);
        }

        if ($validated['type'] === 'add') {
            $product->increment('stock', $qty);
        } elseif ($validated['type'] === 'subtract') {
            $newStock = max(0, (float) $product->stock - $qty);
            $product->update(['stock' => $newStock]);
        } else {
            $product->update(['stock' => $qty]);
        }

        return back()->with('success', "Stok {$product->name} berhasil diperbarui.");
    }
}