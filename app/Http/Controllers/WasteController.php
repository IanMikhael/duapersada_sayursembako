<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Waste;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WasteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewCost = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner']);

        $wastes = Waste::with(['product.category', 'user'])
            ->when($request->search, function ($q, $s) {
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%"))
                  ->orWhere('note', 'like', "%{$s}%");
            })
            ->when($request->date, fn ($q, $d) => $q->whereDate('wasted_at', $d))
            ->latest('wasted_at')
            ->latest('id')
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString()
            ->through(function ($waste) use ($canViewCost) {
                if (!$canViewCost) {
                    $waste->makeHidden(['cost_price', 'total']);
                }
                return $waste;
            });

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'cost_price'])
            ->map(function ($p) use ($canViewCost) {
                if (!$canViewCost) {
                    $p->makeHidden(['cost_price']);
                }
                return $p;
            });

        return Inertia::render('Wastes/Index', [
            'wastes' => $wastes,
            'products' => $products,
            'filters' => $request->only(['search', 'date']),
            'canViewCost' => $canViewCost,
            'defaultDate' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'wasted_at' => ['required', 'date'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $costPrice = (($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner'])) && isset($validated['cost_price']))
            ? (int) $validated['cost_price']
            : (int) $product->cost_price;

        $totalLoss = (int) round($costPrice * (float) $validated['qty']);

        Waste::create([
            'product_id' => $product->id,
            'qty' => $validated['qty'],
            'cost_price' => $costPrice,
            'total' => $totalLoss,
            'note' => $validated['note'] ?? null,
            'wasted_at' => $validated['wasted_at'],
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan barang rusak berhasil disimpan.');
    }

    public function destroy(Request $request, Waste $waste)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner']), 403);
        $waste->delete();

        return back()->with('success', 'Catatan barang rusak dihapus.');
    }
}
