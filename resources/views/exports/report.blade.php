<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - {{ $settings['business_name'] ?? 'Dua Persada' }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #059669;
            margin-bottom: 16px;
        }
        .kop-table td {
            border: none;
            padding: 0 0 12px 0;
            vertical-align: middle;
        }
        .logo-fallback {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            background-color: #059669;
            color: #ffffff;
            font-weight: bold;
            font-size: 17px;
            text-align: center;
            line-height: 52px;
        }
        .biz-name {
            font-size: 17px;
            font-weight: bold;
            color: #065f46;
            margin: 0;
        }
        .biz-tagline {
            font-size: 10.5px;
            font-weight: bold;
            color: #059669;
            margin-top: 2px;
        }
        .biz-contact {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }
        .doc-badge {
            display: inline-block;
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .doc-meta {
            font-size: 9px;
            color: #475569;
            margin-top: 5px;
            line-height: 1.45;
        }

        /* KPI Summary Cards */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 18px -6px;
        }
        .kpi-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 10px;
            vertical-align: top;
            width: 20%;
        }
        .kpi-card-highlight {
            background-color: #059669;
            border: 1px solid #047857;
            border-radius: 8px;
            padding: 9px 10px;
            vertical-align: top;
            width: 20%;
            color: #ffffff;
        }
        .kpi-title {
            font-size: 8.5px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }
        .kpi-card-highlight .kpi-title {
            color: #d1fae5;
        }
        .kpi-value {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .kpi-card-highlight .kpi-value {
            color: #ffffff;
            font-size: 12.5px;
        }

        .section-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 8px;
            padding-left: 8px;
            border-left: 3.5px solid #059669;
        }

        /* Main Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .data-table th {
            background-color: #065f46;
            color: #ffffff;
            font-weight: bold;
            font-size: 9.5px;
            padding: 8px 8px;
            border: 1px solid #065f46;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            vertical-align: top;
            font-size: 9.5px;
        }
        .row-even {
            background-color: #f8fafc;
        }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .green { color: #059669; }
        .red { color: #dc2626; }
        .inv-pill {
            display: inline-block;
            background-color: #ecfdf5;
            color: #047857;
            padding: 1px 5px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 8.5px;
            font-weight: bold;
            margin-top: 2px;
        }
        .item-list {
            margin: 4px 0 0 0;
            padding-left: 13px;
            color: #475569;
            font-size: 9px;
            line-height: 1.4;
        }
        .total-row td {
            background-color: #ecfdf5;
            border-top: 2px solid #059669;
            border-bottom: 2px solid #059669;
            font-weight: bold;
            color: #065f46;
            font-size: 10px;
            padding: 9px 8px;
        }
        .footer-sign {
            width: 100%;
            margin-top: 20px;
            font-size: 9.5px;
            color: #475569;
        }
        .footer-sign td {
            border: none;
            vertical-align: top;
        }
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
    @endphp

    <!-- Kop Laporan Resmi -->
    <table class="kop-table">
        <tr>
            <td style="width: 60px;">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" style="width: 52px; height: 52px; border-radius: 10px; object-fit: cover; border: 1px solid #cbd5e1;" />
                @else
                    <div class="logo-fallback">{{ strtoupper(substr($settings['business_name'] ?? 'DP', 0, 2)) }}</div>
                @endif
            </td>
            <td style="padding-left: 8px;">
                <div class="biz-name">{{ $settings['business_name'] ?? 'Dua Persada' }}</div>
                <div class="biz-tagline">{{ $settings['business_tagline'] ?? 'Sayur & Sembako' }}</div>
                @if(!empty($settings['business_address']) || !empty($settings['business_phone']))
                    <div class="biz-contact">
                        {{ $settings['business_address'] ?? '' }}
                        {{ (!empty($settings['business_address']) && !empty($settings['business_phone'])) ? ' • ' : '' }}
                        {{ !empty($settings['business_phone']) ? 'Telp/WA: ' . $settings['business_phone'] : '' }}
                    </div>
                @endif
            </td>
            <td style="text-align: right;">
                <span class="doc-badge">LAPORAN KEUANGAN</span>
                <div class="doc-meta">
                    <strong>Periode:</strong> {{ $periodLabel }}<br>
                    <strong>Dicetak:</strong> {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                </div>
            </td>
        </tr>
    </table>

    <!-- 5 Kartu Ringkasan KPI -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-title">Omzet Penjualan</div>
                <div class="kpi-value">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Total Modal</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Untung Penjualan</div>
                <div class="kpi-value" style="color: #0369a1;">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Barang Rusak</div>
                <div class="kpi-value red">- Rp {{ number_format($summary['waste_loss'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card-highlight">
                <div class="kpi-title">Untung Bersih</div>
                <div class="kpi-value">Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    @php
        $payStatusMap = [
            'paid' => ['label' => 'LUNAS', 'bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
            'partial' => ['label' => 'SEBAGIAN', 'bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
            'unpaid' => ['label' => 'UTANG', 'bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
        ];
        $payMethodMap = [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'credit' => 'Kredit',
            'kasbon' => 'Kasbon',
        ];
    @endphp

    <!-- Rincian Transaksi Per Client -->
    <div class="section-title">Rincian Transaksi Penjualan Per Client ({{ count($clientTransactions) }} Transaksi)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="center" style="width: 4%;">No</th>
                <th style="width: 17%;">Tanggal & Nota</th>
                <th style="width: 29%;">Client & Detail Barang Dibeli</th>
                <th class="center" style="width: 11%;">Pembayaran</th>
                <th class="right" style="width: 10%;">Omzet</th>
                <th class="right" style="width: 10%;">Modal</th>
                <th class="right" style="width: 9%;">Untung</th>
                <th class="right" style="width: 10%;">Sisa Utang</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clientTransactions as $idx => $tx)
            @php
                $stKey = $tx['payment_status'] ?? 'paid';
                $st = $payStatusMap[$stKey] ?? ['label' => strtoupper($stKey), 'bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#cbd5e1'];
                $mt = $payMethodMap[$tx['payment_method'] ?? 'cash'] ?? ucfirst($tx['payment_method'] ?? '-');
                $sisa = (int) ($tx['remaining_amount'] ?? 0);
            @endphp
            <tr class="{{ $idx % 2 === 1 ? 'row-even' : '' }}">
                <td class="center" style="color: #64748b;">{{ $idx + 1 }}</td>
                <td>
                    <strong>{{ $tx['sold_date_only'] }} WIB</strong><br>
                    <span class="inv-pill">{{ $tx['invoice_no'] }}</span><br>
                    <span style="font-size: 8.5px; color: #64748b;">Kasir: {{ $tx['cashier_name'] }}</span>
                </td>
                <td>
                    <strong style="font-size: 9.5px; color: #0f172a;">{{ $tx['client_name'] }}</strong>
                    <ul class="item-list">
                        @foreach($tx['items'] as $item)
                            <li>
                                {{ $item['product_name'] }} —
                                <strong>{{ rtrim(rtrim(number_format($item['qty'], 3, ',', '.'), '0'), ',') }} {{ $item['unit'] }}</strong>
                                @ Rp {{ number_format($item['sell_price'], 0, ',', '.') }}
                                (Rp {{ number_format($item['subtotal'], 0, ',', '.') }})
                            </li>
                        @endforeach
                    </ul>
                </td>
                <td class="center">
                    <span style="display:inline-block; padding:1px 5px; border-radius:4px; font-size:8px; font-weight:bold; background-color:{{ $st['bg'] }}; color:{{ $st['color'] }}; border:1px solid {{ $st['border'] }};">
                        {{ $st['label'] }}
                    </span>
                    <div style="font-size: 8.5px; color: #475569; margin-top: 2px;">{{ $mt }}</div>
                    @if(!empty($tx['due_date']) && $sisa > 0)
                        <div style="font-size: 7.5px; color: #b45309; margin-top: 1px;">JT: {{ $tx['due_date'] }}</div>
                    @endif
                </td>
                <td class="right bold">Rp {{ number_format($tx['omzet'], 0, ',', '.') }}</td>
                <td class="right" style="color: #475569;">Rp {{ number_format($tx['modal'], 0, ',', '.') }}</td>
                <td class="right bold {{ $tx['profit'] < 0 ? 'red' : 'green' }}">Rp {{ number_format($tx['profit'], 0, ',', '.') }}</td>
                <td class="right bold {{ $sisa > 0 ? 'red' : 'green' }}">
                    Rp {{ number_format($sisa, 0, ',', '.') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="center" style="padding: 18px; color: #94a3b8;">Tidak ada transaksi penjualan pada periode ini.</td>
            </tr>
            @endforelse

            @if(count($clientTransactions) > 0)
            <tr class="total-row">
                <td colspan="4" class="right">TOTAL KESELURUHAN PERIODE INI</td>
                <td class="right">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</td>
                <td class="right {{ ($summary['total_remaining'] ?? 0) > 0 ? 'red' : '' }}">Rp {{ number_format($summary['total_remaining'] ?? 0, 0, ',', '.') }}</td>
            </tr>
            @endif
        </tbody>
    </table>

    <table class="footer-sign">
        <tr>
            <td style="width: 65%; font-size: 8.5px; color: #94a3b8;">
                * Catatan: Untung Bersih dihitung dari Untung Penjualan dikurangi Nilai Barang Rusak/Susut (belum dikurangi biaya operasional).<br>
                * Dokumen ini dibuat secara otomatis oleh sistem {{ $settings['business_name'] ?? 'Dua Persada' }}.
            </td>
            <td style="width: 35%; text-align: center;">
                Mengetahui,<br>
                <strong>Pimpinan / Owner {{ $settings['business_name'] ?? 'Dua Persada' }}</strong>
                <div style="height: 46px;"></div>
                ( ........................................ )
            </td>
        </tr>
    </table>
</body>
</html>
