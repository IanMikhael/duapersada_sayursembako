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
        abort_unless($request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']), 403);

        $query = StockMovement::with(['product', 'user'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id');

        $movements = $query->paginate(20)->withQueryString();

        $summaryQuery = StockMovement::query()
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));

        return Inertia::render('Reports/StockMovements', [
            'movements' => $movements,
            'products' => Product::orderBy('name')->get(['id', 'name', 'unit', 'stock', 'track_stock']),
            'filters' => $request->only(['product_id', 'type', 'date_from', 'date_to']),
            'summary' => [
                'total_in' => (float) (clone $summaryQuery)->where('type', 'in')->sum('qty'),
                'total_out' => (float) (clone $summaryQuery)->where('type', 'out')->sum('qty'),
                'total_adjust' => (int) (clone $summaryQuery)->where('type', 'adjust')->count(),
            ],
        ]);
    }
}
