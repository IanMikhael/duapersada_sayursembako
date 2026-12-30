<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString();

        $unitCounts = Product::selectRaw('unit, COUNT(*) as total')
            ->groupBy('unit')
            ->pluck('total', 'unit');

        $unitList = Unit::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'products_count' => (int) ($unitCounts[$u->name] ?? 0),
            ]);

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'units' => $unitList->pluck('name')->values()->all(),
            'unitList' => $unitList->values()->all(),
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

    public function storeUnit(Request $request)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('units', 'name')],
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.unique' => 'Satuan tersebut sudah ada.',
            'name.max' => 'Nama satuan maksimal 30 karakter.',
        ]);

        $unit = Unit::create(['name' => $validated['name']]);

        activity('Satuan')
            ->causedBy($request->user())
            ->performedOn($unit)
            ->withProperties(['attributes' => ['name' => $unit->name]])
            ->log('created');

        return back()->with('success', 'Satuan "' . $unit->name . '" berhasil ditambahkan.');
    }

    public function updateUnit(Request $request, Unit $unit)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('units', 'name')->ignore($unit->id)],
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.unique' => 'Satuan tersebut sudah ada.',
            'name.max' => 'Nama satuan maksimal 30 karakter.',
        ]);

        $oldName = $unit->name;
        $newName = $validated['name'];

        if ($oldName !== $newName) {
            $unit->update(['name' => $newName]);
            $affectedProducts = Product::where('unit', $oldName)->update(['unit' => $newName]);

            activity('Satuan')
                ->causedBy($request->user())
                ->performedOn($unit)
                ->withProperties([
                    'old' => ['name' => $oldName],
                    'attributes' => ['name' => $newName, 'affected_products' => $affectedProducts],
                ])
                ->log('updated');
        }

        return back()->with('success', 'Satuan berhasil diperbarui menjadi "' . $newName . '".');
    }

    public function destroyUnit(Request $request, Unit $unit)
    {
        $usedCount = Product::where('unit', $unit->name)->count();
        if ($usedCount > 0) {
            return back()->with('error', 'Satuan "' . $unit->name . '" masih dipakai oleh ' . $usedCount . ' barang. Ubah satuan barang tersebut terlebih dahulu.');
        }

        $unitName = $unit->name;

        activity('Satuan')
            ->causedBy($request->user())
            ->performedOn($unit)
            ->withProperties(['old' => ['name' => $unitName]])
            ->log('deleted');

        $unit->delete();

        return back()->with('success', 'Satuan "' . $unitName . '" berhasil dihapus.');
    }

    public function adjustStock(Request $request, Product $product)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']) || $request->user()->canAccessPage('products'), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:add,subtract,set'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $qty = (float) $validated['qty'];

        if (!$product->track_stock) {
            $product->update(['track_stock' => true]);
        }

        $before = (float) $product->stock;
        if ($validated['type'] === 'add') {
            $product->increment('stock', $qty);
            $after = $before + $qty;
            $moveType = 'in';
            $moveQty = $qty;
            $note = 'Restok / Penambahan stok manual';
        } elseif ($validated['type'] === 'subtract') {
            $after = max(0, $before - $qty);
            $product->update(['stock' => $after]);
            $moveType = 'out';
            $moveQty = $before - $after;
            $note = 'Pengurangan stok manual';
        } else {
            $after = $qty;
            $product->update(['stock' => $after]);
            $moveType = 'adjust';
            $moveQty = abs($after - $before);
            $note = 'Penyesuaian / Opname stok';
        }

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'type' => $moveType,
            'qty' => $moveQty,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference' => 'Manual',
            'notes' => $note,
        ]);

        return back()->with('success', 'Stok ' . $product->name . ' berhasil diperbarui.');
    }
}
