<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']) || $request->user()->canAccessPage('stock-movements') || $request->user()->canAccessPage('stock-adjustments'), 403);

        $productIds = array_values(array_filter((array) $request->input('product_ids', [])));
        if (empty($productIds) && $request->filled('product_id')) {
            $productIds = [$request->input('product_id')];
        }

        $types = array_values(array_filter((array) $request->input('types', [])));
        if (empty($types) && $request->filled('type')) {
            $types = [$request->input('type')];
        }

        $query = StockMovement::with(['product', 'user'])
            ->when(!empty($productIds), fn ($q) => $q->whereIn('product_id', $productIds))
            ->when(!empty($types), fn ($q) => $q->whereIn('type', $types))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id');

        $movements = $query->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))->withQueryString();

        $summaryQuery = StockMovement::query()
            ->when(!empty($productIds), fn ($q) => $q->whereIn('product_id', $productIds))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));

        return Inertia::render('Reports/StockMovements', [
            'movements' => $movements,
            'products' => Product::orderBy('name')->get(['id', 'name', 'unit', 'stock', 'track_stock']),
            'filters' => [
                'product_ids' => $productIds,
                'types' => $types,
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
            'summary' => [
                'total_in' => (float) (clone $summaryQuery)->where('type', 'in')->sum('qty'),
                'total_out' => (float) (clone $summaryQuery)->where('type', 'out')->sum('qty'),
                'total_adjust' => (int) (clone $summaryQuery)->where('type', 'adjust')->count(),
            ],
        ]);
    }

    public function adjustments(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']) || $request->user()->canAccessPage('stock-movements') || $request->user()->canAccessPage('stock-adjustments'), 403);

        $recent = StockMovement::with(['product', 'user'])
            ->where('reference', 'Manual')
            ->latest('id')
            ->take(20)
            ->get();

        return Inertia::render('StockAdjustments/Index', [
            'products' => Product::orderBy('name')->get(['id', 'name', 'unit', 'stock', 'track_stock']),
            'recentAdjustments' => $recent,
        ]);
    }

    public function storeAdjustment(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']) || $request->user()->canAccessPage('stock-movements') || $request->user()->canAccessPage('stock-adjustments'), 403);

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:add,subtract,set'],
            'qty' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($validated['product_id']);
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
            $defaultNote = 'Restok / Penambahan stok manual';
        } elseif ($validated['type'] === 'subtract') {
            $after = max(0, $before - $qty);
            $product->update(['stock' => $after]);
            $moveType = 'out';
            $moveQty = $before - $after;
            $defaultNote = 'Pengurangan stok manual';
        } else {
            $after = $qty;
            $product->update(['stock' => $after]);
            $moveType = 'adjust';
            $moveQty = abs($after - $before);
            $defaultNote = 'Penyesuaian / Opname stok';
        }

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'type' => $moveType,
            'qty' => $moveQty,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference' => 'Manual',
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: $defaultNote,
        ]);

        return back()->with('success', "Stok {$product->name} berhasil disesuaikan ({$before} → {$after}).");
    }
}
