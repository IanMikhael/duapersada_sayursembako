<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 18px; }
        .card { border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; }
        .header-table { width: 100%; border-bottom: 2px solid #059669; padding-bottom: 14px; margin-bottom: 16px; }
        .logo-box { width: 48px; height: 48px; border-radius: 10px; background-color: #059669; color: #ffffff; font-weight: bold; font-size: 16px; text-align: center; line-height: 48px; overflow: hidden; }
        .brand { font-size: 17px; font-weight: bold; color: #065f46; margin: 0; }
        .tagline { font-size: 10.5px; color: #059669; font-weight: bold; margin-top: 2px; }
        .sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }
        .badge { display: inline-block; background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 6px; font-size: 9px; font-weight: bold; letter-spacing: 0.5px; }
        .inv-no { font-family: monospace; font-size: 11.5px; font-weight: bold; color: #0f172a; margin-top: 5px; }
        .status-badge { display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 8.5px; font-weight: bold; letter-spacing: 0.4px; margin-top: 4px; }
        .status-paid { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .status-partial { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .status-unpaid { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .info-box { width: 100%; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 16px; }
        .info-box td { vertical-align: top; font-size: 10.5px; line-height: 1.45; }
        .label { font-size: 8.5px; text-transform: uppercase; color: #64748b; font-weight: bold; letter-spacing: 0.5px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th { background-color: #f1f5f9; color: #475569; font-weight: bold; text-align: left; padding: 8px; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; font-size: 10px; }
        .items-table td { padding: 8px; border-bottom: 1px solid #f1f5f9; font-size: 10.5px; }
        .right { text-align: right; }
        .total-table { width: 100%; border-top: 2px dashed #cbd5e1; padding-top: 12px; margin-top: 4px; }
        .total-label { font-size: 11px; font-weight: bold; color: #475569; text-transform: uppercase; }
        .total-val { font-size: 17px; font-weight: bold; color: #047857; text-align: right; }
        .pay-box { width: 100%; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 9px 12px; margin-top: 12px; font-size: 10px; }
        .pay-box td { padding: 2px 0; }
        .pay-notes { margin-top: 6px; padding-top: 6px; border-top: 1px dashed #cbd5e1; color: #475569; font-size: 9.5px; }
        .history-title { font-size: 9.5px; font-weight: bold; color: #065f46; text-transform: uppercase; letter-spacing: 0.4px; margin: 14px 0 6px 0; }
        .history-table { width: 100%; border-collapse: collapse; font-size: 9.5px; }
        .history-table th { background-color: #ecfdf5; color: #065f46; font-weight: bold; text-align: left; padding: 5px 7px; border: 1px solid #a7f3d0; font-size: 8.5px; }
        .history-table td { padding: 5px 7px; border: 1px solid #e2e8f0; vertical-align: top; }
        .footer { margin-top: 20px; text-align: center; font-size: 9.5px; color: #94a3b8; }
    </style>
</head>
<body>
    @php
        $logoFullPath = !empty($settings['business_logo']) ? storage_path('app/public/' . $settings['business_logo']) : null;
        $logoBase64 = null;
        if ($logoFullPath && file_exists($logoFullPath)) {
            $ext = pathinfo($logoFullPath, PATHINFO_EXTENSION);
            $logoBase64 = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($logoFullPath));
        }
        $soldAtLocal = $sale->sold_at->copy()->timezone('Asia/Jakarta');

        $statusMap = [
            'paid' => ['label' => 'LUNAS', 'class' => 'status-paid'],
            'partial' => ['label' => 'BAYAR SEBAGIAN', 'class' => 'status-partial'],
            'unpaid' => ['label' => 'UTANG / BELUM LUNAS', 'class' => 'status-unpaid'],
        ];
        $payStatus = $statusMap[$sale->payment_status ?? 'paid'] ?? ['label' => strtoupper($sale->payment_status ?? 'LUNAS'), 'class' => 'status-paid'];

        $methodMap = [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'credit' => 'Kredit',
            'kasbon' => 'Kasbon',
        ];
        $payMethod = $methodMap[$sale->payment_method ?? 'cash'] ?? ucfirst($sale->payment_method ?? 'Tunai');

        $paidAmount = (int) ($sale->paid_amount ?? ($sale->payment_status === 'paid' ? $sale->total : 0));
        $remainingAmount = (int) ($sale->remaining_amount ?? max(0, $sale->total - $paidAmount));
        $payments = $sale->payments ? $sale->payments->sortBy('paid_at') : collect();
    @endphp

    <div class="card">
        <table class="header-table">
            <tr>
                <td style="width: 56px; vertical-align: middle;">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover;" />
                    @else
                        <div class="logo-box">{{ strtoupper(substr($settings['business_name'] ?? 'DP', 0, 2)) }}</div>
                    @endif
                </td>
                <td style="vertical-align: middle; padding-left: 6px;">
                    <div class="brand">{{ $settings['business_name'] ?? 'Dua Persada' }}</div>
                    <div class="tagline">{{ $settings['business_tagline'] ?? 'Sayur & Sembako' }}</div>
                    @if(!empty($settings['business_address']) || !empty($settings['business_phone']))
                        <div class="sub">
                            {{ $settings['business_address'] ?? '' }}
                            {{ (!empty($settings['business_address']) && !empty($settings['business_phone'])) ? ' • ' : '' }}
                            {{ !empty($settings['business_phone']) ? 'WA: ' . $settings['business_phone'] : '' }}
                        </div>
                    @endif
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="badge">NOTA BELANJA</span>
                    <div class="inv-no">{{ $sale->invoice_no }}</div>
                    <span class="status-badge {{ $payStatus['class'] }}">{{ $payStatus['label'] }}</span>
                </td>
            </tr>
        </table>

        <table class="info-box">
            <tr>
                <td style="width: 55%; padding-right: 10px;">
                    <div class="label">Pelanggan / Client</div>
                    <div style="font-weight: bold; font-size: 12px; color: #0f172a; margin-top: 2px;">{{ $sale->client?->name ?? 'Pelanggan Umum' }}</div>
                    @if($sale->client?->phone) <div style="color: #475569;">Telp: {{ $sale->client->phone }}</div> @endif
                    @if($sale->client?->address) <div style="color: #475569;">{{ $sale->client->address }}</div> @endif
                </td>
                <td style="width: 45%; text-align: right;">
                    <div class="label">Waktu Transaksi</div>
                    <div style="font-weight: bold; color: #1e293b; margin-top: 2px;">{{ $soldAtLocal->format('d M Y, H:i') }} WIB</div>
                    <div style="color: #64748b; margin-top: 2px;">Kasir: {{ $sale->user?->name ?? '-' }}</div>
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th>Nama Barang</th>
                    <th class="right">Jumlah</th>
                    <th class="right">Harga</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $idx => $item)
                <tr>
                    <td style="color: #64748b;">{{ $idx + 1 }}</td>
                    <td style="font-weight: bold; color: #0f172a;">{{ $item->product?->name ?? '-' }}</td>
                    <td class="right">{{ rtrim(rtrim(number_format($item->qty, 3, ',', '.'), '0'), ',') }} {{ $item->product?->unit ?? '' }}</td>
                    <td class="right">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td>
                    <td class="right" style="font-weight: bold; color: #0f172a;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="total-table">
            <tr>
                <td class="total-label">Total Tagihan</td>
                <td class="total-val">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
            </tr>
        </table>

        <table class="pay-box">
            <tr>
                <td style="color: #64748b; width: 40%;">Status Pembayaran</td>
                <td class="right" style="font-weight: bold;">
                    <span class="status-badge {{ $payStatus['class'] }}" style="margin-top: 0;">{{ $payStatus['label'] }}</span>
                </td>
            </tr>
            <tr>
                <td style="color: #64748b;">Metode Pembayaran</td>
                <td class="right" style="font-weight: bold; color: #0f172a;">{{ $payMethod }}</td>
            </tr>
            @if(($sale->payment_status ?? 'paid') !== 'paid' || $remainingAmount > 0)
            <tr>
                <td style="color: #64748b;">Sudah Dibayar</td>
                <td class="right" style="font-weight: bold; color: #047857;">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="color: #64748b;">Sisa Tagihan / Utang</td>
                <td class="right" style="font-weight: bold; color: #b91c1c;">Rp {{ number_format($remainingAmount, 0, ',', '.') }}</td>
            </tr>
            @endif
            @if(!empty($sale->due_date) && $remainingAmount > 0)
            <tr>
                <td style="color: #64748b;">Jatuh Tempo</td>
                <td class="right" style="font-weight: bold; color: #b45309;">{{ \Carbon\Carbon::parse($sale->due_date)->format('d M Y') }}</td>
            </tr>
            @endif
            @if(!empty($sale->payment_notes))
            <tr>
                <td colspan="2" class="pay-notes">
                    <strong>Catatan:</strong> {{ $sale->payment_notes }}
                </td>
            </tr>
            @endif
        </table>

        @if($payments->count() > 0)
            <div class="history-title">Riwayat Pembayaran / Cicilan ({{ $payments->count() }})</div>
            <table class="history-table">
                <thead>
                    <tr>
                        <th style="width: 24px; text-align: center;">No</th>
                        <th style="width: 27%;">Tanggal</th>
                        <th style="width: 17%;">Metode</th>
                        <th>Catatan / Penerima</th>
                        <th class="right" style="width: 22%;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments->values() as $pIdx => $payment)
                    <tr>
                        <td style="text-align: center; color: #64748b;">{{ $pIdx + 1 }}</td>
                        <td>{{ $payment->paid_at ? $payment->paid_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}</td>
                        <td>{{ $methodMap[$payment->payment_method ?? 'cash'] ?? ucfirst($payment->payment_method ?? '-') }}</td>
                        <td style="color: #475569;">
                            {{ $payment->notes ?: '-' }}
                            @if($payment->user?->name)
                                <div style="font-size: 8px; color: #94a3b8;">Oleh: {{ $payment->user->name }}</div>
                            @endif
                        </td>
                        <td class="right" style="font-weight: bold; color: #047857;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="footer">
            Terima kasih telah berbelanja di {{ $settings['business_name'] ?? 'Dua Persada' }}.
        </div>
    </div>
</body>
</html>
