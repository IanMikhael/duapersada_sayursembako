<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\PriceHistory;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Waste;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);

        return Inertia::render('Reports/Index', $data);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);
        $data['settings'] = Setting::getAllCached();
        $pdf = Pdf::loadView('exports.report', $data)->setPaper('a4', 'portrait');

        return $pdf->download('laporan-keuangan-' . now()->format('Ymd-His') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildReportData($request);

        return Excel::download(
            new ReportExport($data['summary'], $data['clientTransactions'], $data['periodLabel'], Setting::getAllCached()),
            'laporan-keuangan-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    private function buildReportData(Request $request): array
    {
        $period = $request->input('period', 'today');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        [$start, $end, $label] = match ($period) {
            'week' => [now()->startOfWeek(Carbon::MONDAY), now()->endOfDay(), 'Minggu Ini (' . now()->startOfWeek(Carbon::MONDAY)->format('d M') . ' - ' . now()->format('d M Y') . ')'],
            'month' => [now()->startOfMonth(), now()->endOfDay(), 'Bulan Ini (' . now()->translatedFormat('F Y') . ')'],
            'year' => [now()->startOfYear(), now()->endOfDay(), 'Tahun Ini (' . now()->year . ')'],
            'custom' => [
                $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfDay(),
                $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay(),
                ($startDate ?: now()->toDateString()) . ' s/d ' . ($endDate ?: now()->toDateString()),
            ],
            default => [now()->startOfDay(), now()->endOfDay(), 'Hari Ini (' . now()->format('d M Y') . ')'],
        };

        $sales = Sale::with(['client', 'items.product.category', 'user'])
            ->whereBetween('sold_at', [$start, $end])
            ->latest('sold_at')
            ->latest('id')
            ->get();

        $omzet = (int) $sales->sum('total');
        $totalCost = (int) $sales->sum('total_cost');
        $grossProfit = (int) $sales->sum('total_profit');
        $totalRemaining = (int) $sales->sum('remaining_amount');

        $wasteLoss = (int) Waste::whereBetween('wasted_at', [$start, $end])->sum('total');
        $netProfit = $grossProfit - $wasteLoss;

        $clientTransactions = $sales->map(function ($sale) {
            $soldAtWib = $sale->sold_at->copy()->timezone('Asia/Jakarta');

            return [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'client_name' => $sale->client?->name ?? 'Pelanggan Umum',
                'client_phone' => $sale->client?->phone ?? '',
                'sold_at_formatted' => $soldAtWib->format('d M Y, H:i') . ' WIB',
                'sold_date_only' => $soldAtWib->format('d/m/Y H:i'),
                'cashier_name' => $sale->user?->name ?? '-',
                'omzet' => (int) $sale->total,
                'modal' => (int) $sale->total_cost,
                'profit' => (int) $sale->total_profit,
                'payment_status' => $sale->payment_status ?? 'paid',
                'payment_method' => $sale->payment_method ?? 'cash',
                'paid_amount' => (int) ($sale->paid_amount ?? ($sale->payment_status === 'paid' ? $sale->total : 0)),
                'remaining_amount' => (int) ($sale->remaining_amount ?? 0),
                'due_date' => $sale->due_date ? Carbon::parse($sale->due_date)->format('d/m/Y') : null,
                'items' => $sale->items->map(fn ($item) => [
                    'id' => $item->id,
                    'product_name' => $item->product?->name ?? 'Barang Dihapus',
                    'category_name' => $item->product?->category?->name ?? '-',
                    'unit' => $item->product?->unit ?? '',
                    'qty' => (float) $item->qty,
                    'cost_price' => (int) $item->cost_price,
                    'sell_price' => (int) $item->sell_price,
                    'subtotal' => (int) $item->subtotal,
                    'cost_total' => (int) $item->cost_total,
                    'profit' => (int) $item->profit,
                ])->values()->all(),
            ];
        })->values()->all();

        $priceChanges = PriceHistory::with(['product', 'user'])
            ->whereBetween('created_at', [$start, $end])
            ->latest('created_at')
            ->limit(30)
            ->get();

        return [
            'filters' => [
                'period' => $period,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'periodLabel' => $label,
            'summary' => [
                'omzet' => $omzet,
                'total_cost' => $totalCost,
                'gross_profit' => $grossProfit,
                'waste_loss' => $wasteLoss,
                'net_profit' => $netProfit,
                'total_remaining' => $totalRemaining,
            ],
            'clientTransactions' => $clientTransactions,
            'priceChanges' => $priceChanges,
        ];
    }
}
