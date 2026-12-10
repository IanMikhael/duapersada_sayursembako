<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewProfit = $user->hasAnyRole(['Admin', 'Owner']);
        $isPembeli = $user->hasRole('Pembeli');

        $query = Sale::with(['client', 'items.product', 'user'])
            ->when($isPembeli, function ($q) use ($user) {
                $q->where('client_id', $user->client?->id ?? 0);
            })
            ->when($request->search, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('invoice_no', 'like', "%{$s}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%"));
                });
            })
            ->when($request->date, fn ($q, $d) => $q->whereDate('sold_at', $d))
            ->latest('sold_at')
            ->latest('id');

        $sales = $query->paginate(12)->withQueryString()->through(function ($sale) use ($user, $canViewProfit) {
            if (!$canViewProfit) {
                $sale->makeHidden(['total_cost', 'total_profit']);
                $sale->items->each->makeHidden(['cost_price', 'cost_total', 'profit']);
            }

            $sale->can_edit = $user->hasAnyRole(['Admin', 'Owner'])
                || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());
            $sale->can_delete = $user->hasAnyRole(['Admin', 'Owner']);

            return $sale;
        });

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'filters' => $request->only(['search', 'date']),
            'canViewProfit' => $canViewProfit,
            'isPembeli' => $isPembeli,
        ]);
    }

    public function downloadPdf(Request $request, Sale $sale)
    {
        $user = $request->user();
        if ($user->hasRole('Pembeli')) {
            abort_unless($sale->client_id === ($user->client?->id ?? 0), 403);
        }

        $sale->load(['client', 'items.product', 'user']);
        $settings = Setting::getAllCached();

        $pdf = Pdf::loadView('exports.invoice', [
            'sale' => $sale,
            'settings' => $settings,
        ])->setPaper('a5', 'portrait');

        return $pdf->download('Nota-' . $sale->invoice_no . '.pdf');
    }

    public function create(Request $request)
    {
        $canViewProfit = $request->user()->hasAnyRole(['Admin', 'Owner']);

        return Inertia::render('Sales/Form', [
            'products' => Product::with('category')->where('is_active', true)->orderBy('name')->get(),
            'clients' => Client::with('user')->where('is_active', true)->orderBy('name')->get(),
            'packages' => Package::with('items.product')->where('is_active', true)->orderBy('name')->get(),
            'canViewProfit' => $canViewProfit,
            'defaultDate' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->input('client_mode') === 'new' && $request->filled('new_client.username')) {
            $newClient = $request->input('new_client');
            $newClient['username'] = Str::lower(trim($newClient['username']));
            $request->merge(['new_client' => $newClient]);
        }

        $validated = $request->validate([
            'sold_at' => ['required', 'date'],
            'client_mode' => ['required', 'in:existing,new'],
            'client_id' => ['required_if:client_mode,existing', 'nullable', 'exists:clients,id'],
            'new_client.name' => ['required_if:client_mode,new', 'nullable', 'string', 'max:255'],
            'new_client.phone' => ['nullable', 'string', 'max:30'],
            'new_client.address' => ['nullable', 'string'],
            'new_client.create_account' => ['boolean'],
            'new_client.username' => ['required_if:new_client.create_account,true', 'nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'new_client.password' => ['required_if:new_client.create_account,true', 'nullable', 'string', 'min:6'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.cost_price' => ['required', 'integer', 'min:0'],
            'items.*.sell_price' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($validated, $request) {
            if ($validated['client_mode'] === 'new') {
                $userId = null;
                if (!empty($validated['new_client']['create_account'])) {
                    $user = User::create([
                        'name' => $validated['new_client']['name'],
                        'username' => $validated['new_client']['username'],
                        'password' => Hash::make($validated['new_client']['password']),
                        'is_active' => true,
                    ]);
                    $user->assignRole('Pembeli');
                    $userId = $user->id;
                }

                $client = Client::create([
                    'user_id' => $userId,
                    'name' => $validated['new_client']['name'],
                    'phone' => $validated['new_client']['phone'] ?? null,
                    'address' => $validated['new_client']['address'] ?? null,
                    'is_active' => true,
                ]);
                $clientId = $client->id;
            } else {
                $clientId = $validated['client_id'];
            }

            $sale = Sale::create([
                'invoice_no' => 'INV-' . Carbon::parse($validated['sold_at'])->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'sold_at' => $validated['sold_at'],
                'user_id' => $request->user()->id,
                'client_id' => $clientId,
                'total' => 0,
                'total_cost' => 0,
                'total_profit' => 0,
            ]);

            $this->syncItemsAndTotals($sale, $validated['items'], $validated['sold_at'], $request->user()->id);

            return redirect()->route('sales.index')->with('success', 'Transaksi penjualan berhasil disimpan.');
        });
    }

    public function edit(Request $request, Sale $sale)
    {
        $user = $request->user();
        $canEdit = $user->hasAnyRole(['Admin', 'Owner'])
            || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());

        abort_unless($canEdit, 403, 'Anda tidak memiliki izin mengubah transaksi ini.');

        $sale->load(['client', 'items.product']);

        return Inertia::render('Sales/Form', [
            'sale' => $sale,
            'products' => Product::with('category')->where('is_active', true)->orderBy('name')->get(),
            'clients' => Client::with('user')->where('is_active', true)->orderBy('name')->get(),
            'packages' => Package::with('items.product')->where('is_active', true)->orderBy('name')->get(),
            'canViewProfit' => $user->hasAnyRole(['Admin', 'Owner']),
            'defaultDate' => $sale->sold_at->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(Request $request, Sale $sale)
    {
        $user = $request->user();
        $canEdit = $user->hasAnyRole(['Admin', 'Owner'])
            || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());

        abort_unless($canEdit, 403, 'Anda tidak memiliki izin mengubah transaksi ini.');

        $validated = $request->validate([
            'sold_at' => ['required', 'date'],
            'client_id' => ['required', 'exists:clients,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.cost_price' => ['required', 'integer', 'min:0'],
            'items.*.sell_price' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($validated, $sale, $user) {
            $sale->update([
                'sold_at' => $validated['sold_at'],
                'client_id' => $validated['client_id'],
            ]);

            $sale->items()->delete();
            $this->syncItemsAndTotals($sale, $validated['items'], $validated['sold_at'], $user->id);

            return redirect()->route('sales.index')->with('success', 'Transaksi berhasil diperbarui.');
        });
    }

    public function destroy(Request $request, Sale $sale)
    {
        abort_unless($request->user()->hasAnyRole(['Admin', 'Owner']), 403);
        $sale->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }

    private function syncItemsAndTotals(Sale $sale, array $items, string $soldAt, int $userId): void
    {
        $grandTotal = 0;
        $grandCost = 0;
        $grandProfit = 0;
        $isToday = Carbon::parse($soldAt)->isToday();

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $qty = (float) $item['qty'];
            $costPrice = (int) $item['cost_price'];
            $sellPrice = (int) $item['sell_price'];

            $subtotal = (int) round($sellPrice * $qty);
            $costTotal = (int) round($costPrice * $qty);
            $profit = $subtotal - $costTotal;

            $sale->items()->create([
                'product_id' => $product->id,
                'qty' => $qty,
                'cost_price' => $costPrice,
                'sell_price' => $sellPrice,
                'subtotal' => $subtotal,
                'cost_total' => $costTotal,
                'profit' => $profit,
            ]);

            if ($isToday && ($product->cost_price !== $costPrice || $product->sell_price !== $sellPrice)) {
                $product->update([
                    'cost_price' => $costPrice,
                    'sell_price' => $sellPrice,
                ]);

                PriceHistory::create([
                    'product_id' => $product->id,
                    'cost_price' => $costPrice,
                    'sell_price' => $sellPrice,
                    'user_id' => $userId,
                ]);
            }

            $grandTotal += $subtotal;
            $grandCost += $costTotal;
            $grandProfit += $profit;
        }

        $sale->update([
            'total' => $grandTotal,
            'total_cost' => $grandCost,
            'total_profit' => $grandProfit,
        ]);
    }
}
