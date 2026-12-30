<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Waste;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->roles->first()?->name ?? 'User';

        if ($role === 'Pembeli') {
            $clientId = $user->client?->id ?? 0;
            $totalSpend = (int) Sale::where('client_id', $clientId)->sum('total');
            $monthSpend = (int) Sale::where('client_id', $clientId)
                ->whereBetween('sold_at', [now()->startOfMonth(), now()->endOfDay()])
                ->sum('total');
            $txCount = Sale::where('client_id', $clientId)->count();
            $recentSales = Sale::with('items.product')
                ->where('client_id', $clientId)
                ->latest('sold_at')
                ->limit(5)
                ->get()
                ->each(function ($s) {
                    $s->makeHidden(['total_cost', 'total_profit']);
                    $s->items->each->makeHidden(['cost_price', 'cost_total', 'profit']);
                });

            return Inertia::render('Dashboard', [
                'role' => $role,
                'clientStats' => [
                    'total_spend' => $totalSpend,
                    'month_spend' => $monthSpend,
                    'tx_count' => $txCount,
                    'recent_sales' => $recentSales,
                ],
            ]);
        }

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $todayOmzet = (int) Sale::whereBetween('sold_at', [$todayStart, $todayEnd])->sum('total');
        $todayGrossProfit = (int) Sale::whereBetween('sold_at', [$todayStart, $todayEnd])->sum('total_profit');
        $todayWaste = (int) Waste::whereBetween('wasted_at', [$todayStart, $todayEnd])->sum('total');
        $todayNetProfit = $todayGrossProfit - $todayWaste;
        $todayTxCount = Sale::whereBetween('sold_at', [$todayStart, $todayEnd])->count();

        $chart7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dStart = $day->copy()->startOfDay();
            $dEnd = $day->copy()->endOfDay();

            $omzet = (int) Sale::whereBetween('sold_at', [$dStart, $dEnd])->sum('total');
            $profit = (int) Sale::whereBetween('sold_at', [$dStart, $dEnd])->sum('total_profit')
                    - (int) Waste::whereBetween('wasted_at', [$dStart, $dEnd])->sum('total');

            $chart7Days[] = [
                'label' => $day->format('d/m'),
                'omzet' => $omzet,
                'net_profit' => $profit,
            ];
        }

        $topProducts = SaleItem::with('product')
            ->whereHas('sale', fn ($q) => $q->whereBetween('sold_at', [now()->subDays(30)->startOfDay(), $todayEnd]))
            ->selectRaw('product_id, SUM(qty) as total_qty, SUM(subtotal) as total_omzet')
            ->groupBy('product_id')
            ->orderByDesc('total_omzet')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->product?->name ?? '-',
                'unit' => $r->product?->unit ?? '',
                'total_qty' => (float) $r->total_qty,
                'total_omzet' => (int) $r->total_omzet,
            ]);

        $canViewProfit = in_array($role, ['Super Admin', 'Admin', 'Owner']) || $user->isSuperAdmin();

        return Inertia::render('Dashboard', [
            'role' => $role,
            'canViewProfit' => $canViewProfit,
            'todayStats' => [
                'omzet' => $todayOmzet,
                'net_profit' => $canViewProfit ? $todayNetProfit : null,
                'tx_count' => $todayTxCount,
            ],
            'chart7Days' => $chart7Days,
            'topProducts' => $topProducts,
        ]);
    }
}
