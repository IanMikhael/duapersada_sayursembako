<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\StockMovement;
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
        $canViewProfit = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner']);
        $isPembeli = $user->hasRole('Pembeli');

        $query = Sale::with(['client', 'items.product', 'user', 'payments.user'])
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
            ->when($request->payment_status, fn ($q, $st) => $q->where('payment_status', $st))
            ->when($request->payment_method, fn ($q, $pm) => $q->where('payment_method', $pm))
            ->latest('sold_at')
            ->latest('id');

        $sales = $query->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))->withQueryString()->through(function ($sale) use ($user, $canViewProfit) {
            if (!$canViewProfit) {
                $sale->makeHidden(['total_cost', 'total_profit']);
                $sale->items->each->makeHidden(['cost_price', 'cost_total', 'profit']);
            }

            $sale->can_edit = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner'])
                || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());
            $sale->can_delete = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner']);

            return $sale;
        });

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'filters' => $request->only(['search', 'date', 'payment_status', 'payment_method']),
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

        $sale->load(['client', 'items.product', 'user', 'payments.user']);
        $settings = Setting::getAllCached();

        $pdf = Pdf::loadView('exports.invoice', [
            'sale' => $sale,
            'settings' => $settings,
        ])->setPaper('a5', 'portrait');

        return $pdf->download('Nota-' . $sale->invoice_no . '.pdf');
    }

    public function create(Request $request)
    {
        $canViewProfit = $request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner']);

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

            'payment_method' => ['required', 'in:cash,transfer,credit,kasbon'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'payment_notes' => ['nullable', 'string', 'max:500'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.is_custom' => ['boolean'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.item_unit' => ['nullable', 'string', 'max:30'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.cost_price' => ['required', 'integer', 'min:0'],
            'items.*.sell_price' => ['required', 'integer', 'min:0'],
        ]);

        // Validasi manual: jika bukan custom, product_id wajib; jika custom, item_name wajib
        foreach ($validated['items'] as $idx => $item) {
            $isCustom = !empty($item['is_custom']);
            if ($isCustom && empty(trim($item['item_name'] ?? ''))) {
                return back()->withErrors(["items.{$idx}.item_name" => 'Nama barang custom baris #' . ($idx + 1) . ' wajib diisi.'])->withInput();
            }
            if (!$isCustom && empty($item['product_id'])) {
                return back()->withErrors(["items.{$idx}.product_id" => 'Pilih barang pada baris #' . ($idx + 1) . ' atau aktifkan mode Tanpa Stok / Custom.'])->withInput();
            }
        }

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
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'paid',
                'paid_amount' => 0,
                'remaining_amount' => 0,
                'due_date' => in_array($validated['payment_method'], ['credit', 'kasbon']) ? ($validated['due_date'] ?? null) : null,
                'payment_notes' => $validated['payment_notes'] ?? null,
            ]);

            $this->syncItemsAndTotals(
                $sale,
                $validated['items'],
                $validated['sold_at'],
                $request->user()->id,
                $validated['payment_method'],
                $validated['paid_amount'] ?? null,
                $validated['payment_notes'] ?? null,
                true
            );

            return redirect()->route('sales.index')->with('success', 'Transaksi penjualan berhasil disimpan.');
        });
    }

    public function edit(Request $request, Sale $sale)
    {
        $user = $request->user();
        $canEdit = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner'])
            || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());

        abort_unless($canEdit, 403, 'Anda tidak memiliki izin mengubah transaksi ini.');

        $sale->load(['client', 'items.product', 'payments.user']);

        return Inertia::render('Sales/Form', [
            'sale' => $sale,
            'products' => Product::with('category')->where('is_active', true)->orderBy('name')->get(),
            'clients' => Client::with('user')->where('is_active', true)->orderBy('name')->get(),
            'packages' => Package::with('items.product')->where('is_active', true)->orderBy('name')->get(),
            'canViewProfit' => $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner']),
            'defaultDate' => $sale->sold_at->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(Request $request, Sale $sale)
    {
        $user = $request->user();
        $canEdit = $user->isSuperAdmin() || $user->hasAnyRole(['Admin', 'Owner'])
            || ($user->hasRole('Staf') && $sale->user_id === $user->id && $sale->sold_at->isToday());

        abort_unless($canEdit, 403, 'Anda tidak memiliki izin mengubah transaksi ini.');

        $validated = $request->validate([
            'sold_at' => ['required', 'date'],
            'client_id' => ['required', 'exists:clients,id'],
            'payment_method' => ['required', 'in:cash,transfer,credit,kasbon'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'payment_notes' => ['nullable', 'string', 'max:500'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.is_custom' => ['boolean'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.item_unit' => ['nullable', 'string', 'max:30'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.cost_price' => ['required', 'integer', 'min:0'],
            'items.*.sell_price' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($validated, $sale, $user) {
            $sale->update([
                'sold_at' => $validated['sold_at'],
                'client_id' => $validated['client_id'],
                'payment_method' => $validated['payment_method'],
                'due_date' => in_array($validated['payment_method'], ['credit', 'kasbon']) ? ($validated['due_date'] ?? null) : null,
                'payment_notes' => $validated['payment_notes'] ?? null,
            ]);

            foreach ($sale->items as $oldItem) {
                if (!$oldItem->is_custom && $oldItem->product_id) {
                    $oldProd = Product::find($oldItem->product_id);
                    if ($oldProd && $oldProd->track_stock) {
                        $before = (float) $oldProd->stock;
                        $oldProd->increment('stock', (float) $oldItem->qty);
                        StockMovement::create([
                            'product_id' => $oldProd->id,
                            'user_id' => auth()->id(),
                            'type' => 'in',
                            'qty' => (float) $oldItem->qty,
                            'stock_before' => $before,
                            'stock_after' => $before + (float) $oldItem->qty,
                            'reference' => $sale->invoice_no,
                            'notes' => 'Pengembalian stok (edit/hapus transaksi)',
                        ]);
                    }
                }
            }
            $sale->items()->delete();
            $this->syncItemsAndTotals(
                $sale,
                $validated['items'],
                $validated['sold_at'],
                $user->id,
                $validated['payment_method'],
                $validated['paid_amount'] ?? null,
                $validated['payment_notes'] ?? null,
                false
            );

            return redirect()->route('sales.index')->with('success', 'Transaksi berhasil diperbarui.');
        });
    }

    public function addPayment(Request $request, Sale $sale)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner', 'Staf']) || $request->user()->canAccessPage('sales.index'), 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($sale->remaining_amount <= 0) {
            return back()->withErrors(['amount' => 'Transaksi ini sudah lunas.']);
        }

        if ($validated['amount'] > $sale->remaining_amount) {
            return back()->withErrors(['amount' => 'Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($sale->remaining_amount, 0, ',', '.') . ').']);
        }

        DB::transaction(function () use ($validated, $sale, $request) {
            SalePayment::create([
                'sale_id' => $sale->id,
                'user_id' => $request->user()->id,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'paid_at' => $validated['paid_at'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $newPaid = (int) $sale->paid_amount + (int) $validated['amount'];
            $newRemaining = max(0, (int) $sale->total - $newPaid);
            $newStatus = $newRemaining === 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

            $sale->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
                'payment_status' => $newStatus,
            ]);
        });

        return back()->with('success', 'Pembayaran / cicilan berhasil dicatat.');
    }

    public function destroy(Request $request, Sale $sale)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasAnyRole(['Admin', 'Owner']), 403);
        DB::transaction(function () use ($sale) {
            $sale->loadMissing('items');
            foreach ($sale->items as $oldItem) {
                if (!$oldItem->is_custom && $oldItem->product_id) {
                    $oldProd = Product::find($oldItem->product_id);
                    if ($oldProd && $oldProd->track_stock) {
                        $before = (float) $oldProd->stock;
                        $oldProd->increment('stock', (float) $oldItem->qty);
                        StockMovement::create([
                            'product_id' => $oldProd->id,
                            'user_id' => auth()->id(),
                            'type' => 'in',
                            'qty' => (float) $oldItem->qty,
                            'stock_before' => $before,
                            'stock_after' => $before + (float) $oldItem->qty,
                            'reference' => $sale->invoice_no,
                            'notes' => 'Pengembalian stok (edit/hapus transaksi)',
                        ]);
                    }
                }
            }
            $sale->delete();
        });

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }

    private function syncItemsAndTotals(
        Sale $sale,
        array $items,
        string $soldAt,
        int $userId,
        string $paymentMethod,
        ?int $inputPaidAmount,
        ?string $paymentNotes,
        bool $recordInitialPayment
    ): void {
        $grandTotal = 0;
        $grandCost = 0;
        $grandProfit = 0;
        $isToday = Carbon::parse($soldAt)->isToday();

        foreach ($items as $item) {
            $isCustom = !empty($item['is_custom']);
            $qty = (float) $item['qty'];
            $costPrice = (int) $item['cost_price'];
            $sellPrice = (int) $item['sell_price'];

            $subtotal = (int) round($sellPrice * $qty);
            $costTotal = (int) round($costPrice * $qty);
            $profit = $subtotal - $costTotal;

            if ($isCustom) {
                $sale->items()->create([
                    'product_id' => null,
                    'is_custom' => true,
                    'item_name' => trim($item['item_name'] ?? 'Item Tanpa Stok'),
                    'item_unit' => trim($item['item_unit'] ?? 'pcs') ?: 'pcs',
                    'qty' => $qty,
                    'cost_price' => $costPrice,
                    'sell_price' => $sellPrice,
                    'subtotal' => $subtotal,
                    'cost_total' => $costTotal,
                    'profit' => $profit,
                ]);
            } else {
                $product = Product::findOrFail($item['product_id']);
                if ($product->track_stock) {
                    $before = (float) $product->stock;
                    $product->decrement('stock', $qty);
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'type' => 'out',
                        'qty' => $qty,
                        'stock_before' => $before,
                        'stock_after' => $before - $qty,
                        'reference' => $sale->invoice_no,
                        'notes' => 'Penjualan transaksi',
                    ]);
                }
                $sale->items()->create([
                    'product_id' => $product->id,
                    'is_custom' => false,
                    'item_name' => $product->name,
                    'item_unit' => $product->unit,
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
            }

            $grandTotal += $subtotal;
            $grandCost += $costTotal;
            $grandProfit += $profit;
        }

        // Hitung status & nominal pembayaran
        if (in_array($paymentMethod, ['cash', 'transfer'])) {
            $paidAmount = $grandTotal;
        } else {
            $paidAmount = min($grandTotal, max(0, (int) ($inputPaidAmount ?? 0)));
        }

        $remainingAmount = max(0, $grandTotal - $paidAmount);
        $paymentStatus = $remainingAmount === 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

        $sale->update([
            'total' => $grandTotal,
            'total_cost' => $grandCost,
            'total_profit' => $grandProfit,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_status' => $paymentStatus,
        ]);

        if ($recordInitialPayment && $paidAmount > 0) {
            SalePayment::create([
                'sale_id' => $sale->id,
                'user_id' => $userId,
                'amount' => $paidAmount,
                'payment_method' => in_array($paymentMethod, ['cash', 'transfer']) ? $paymentMethod : 'cash',
                'paid_at' => $soldAt,
                'notes' => $paymentNotes ?: (in_array($paymentMethod, ['cash', 'transfer']) ? 'Pembayaran Lunas Awal' : 'DP / Pembayaran Awal'),
            ]);
        }
    }
}
