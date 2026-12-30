<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class ReportExport implements FromArray, ShouldAutoSize, WithEvents, WithColumnFormatting, WithDrawings, WithCustomStartCell, WithStrictNullComparison
{
    public function __construct(
        protected array $summary,
        protected array $clientTransactions,
        protected string $periodLabel,
        protected array $settings = []
    ) {}

    public function startCell(): string
    {
        return 'A11';
    }

    public function drawings(): BaseDrawing|array
    {
        $logoPath = !empty($this->settings['business_logo'])
            ? storage_path('app/public/' . $this->settings['business_logo'])
            : null;

        if (!$logoPath || !file_exists($logoPath)) {
            return [];
        }

        $drawing = new Drawing();
        $drawing->setName('Logo Usaha');
        $drawing->setDescription($this->settings['business_name'] ?? 'Logo');
        $drawing->setPath($logoPath);
        $drawing->setHeight(52);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(8);
        $drawing->setOffsetY(4);

        return [$drawing];
    }

    public function array(): array
    {
        $statusMap = [
            'paid' => 'LUNAS',
            'partial' => 'SEBAGIAN',
            'unpaid' => 'UTANG',
        ];
        $methodMap = [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'credit' => 'Kredit',
            'kasbon' => 'Kasbon',
        ];

        $rows = [];
        foreach ($this->clientTransactions as $idx => $tx) {
            $itemsSummary = collect($tx['items'])
                ->map(fn ($i) => "• {$i['product_name']} ({$i['qty']} {$i['unit']} @ Rp " . number_format($i['sell_price'], 0, ',', '.') . ")")
                ->implode("\n");

            $stKey = $tx['payment_status'] ?? 'paid';
            $mtKey = $tx['payment_method'] ?? 'cash';
            $sisa = (int) ($tx['remaining_amount'] ?? 0);
            $jatuhTempo = ($sisa > 0 && !empty($tx['due_date'])) ? $tx['due_date'] : '-';

            $rows[] = [
                $idx + 1,
                $tx['sold_at_formatted'],
                $tx['invoice_no'],
                $tx['client_name'],
                $itemsSummary,
                $statusMap[$stKey] ?? strtoupper($stKey),
                $methodMap[$mtKey] ?? ucfirst($mtKey),
                $jatuhTempo,
                (int) $tx['omzet'],
                (int) $tx['modal'],
                (int) $tx['profit'],
                $sisa,
            ];
        }

        $count = count($rows);
        if ($count > 0) {
            $startRow = 11;
            $endRow = 10 + $count;
            $rows[] = [
                '',
                '',
                '',
                '',
                'TOTAL KESELURUHAN',
                '',
                '',
                '',
                "=SUM(I{$startRow}:I{$endRow})",
                "=SUM(J{$startRow}:J{$endRow})",
                "=SUM(K{$startRow}:K{$endRow})",
                "=SUM(L{$startRow}:L{$endRow})",
            ];
        } else {
            $rows[] = ['', 'Tidak ada transaksi penjualan pada periode ini.', '', '', '', '', '', '', 0, 0, 0, 0];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'I' => '"Rp "#,##0',
            'J' => '"Rp "#,##0',
            'K' => '"Rp "#,##0',
            'L' => '"Rp "#,##0',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $bizName = strtoupper($this->settings['business_name'] ?? 'DUA PERSADA');
                $tagline = $this->settings['business_tagline'] ?? 'Sayur & Sembako';
                $contact = trim(
                    ($this->settings['business_address'] ?? '') .
                    (!empty($this->settings['business_address']) && !empty($this->settings['business_phone']) ? ' • ' : '') .
                    (!empty($this->settings['business_phone']) ? 'WA: ' . $this->settings['business_phone'] : '')
                );

                // 1. Kop Surat Resmi (Baris 1-3)
                $sheet->mergeCells('B1:L1');
                $sheet->mergeCells('B2:L2');
                $sheet->mergeCells('B3:L3');

                $sheet->setCellValue('B1', 'LAPORAN KEUANGAN & TRANSAKSI PER CLIENT — ' . $bizName);
                $sheet->setCellValue('B2', $tagline . ($contact ? ' | ' . $contact : ''));
                $sheet->setCellValue('B3', 'Periode: ' . $this->periodLabel . '  |  Dicetak: ' . now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB');

                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(10);

                $sheet->getStyle('B1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('065F46');
                $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('059669');
                $sheet->getStyle('B3')->getFont()->setSize(9.5)->getColor()->setRGB('64748B');
                $sheet->getStyle('A3:L3')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('059669');

                // 2. Ringkasan Keuangan (Baris 5-7)
                $sheet->mergeCells('A5:L5');
                $sheet->setCellValue('A5', 'RINGKASAN KEUANGAN PERIODE INI');
                $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
                $sheet->getRowDimension(5)->setRowHeight(20);

                $summaryHeaders = [
                    'A6' => 'Omzet Penjualan',
                    'B6' => 'Total Modal',
                    'C6' => 'Untung Penjualan',
                    'D6' => 'Nilai Barang Rusak',
                    'E6' => 'Untung Bersih',
                    'F6' => 'Total Sisa Utang',
                ];
                foreach ($summaryHeaders as $cell => $label) {
                    $sheet->setCellValue($cell, $label);
                }

                $sheet->getStyle('A6:F6')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(6)->setRowHeight(24);

                $totalRemaining = (int) ($this->summary['total_remaining'] ?? collect($this->clientTransactions)->sum('remaining_amount'));

                $sheet->setCellValue('A7', (int) $this->summary['omzet']);
                $sheet->setCellValue('B7', (int) $this->summary['total_cost']);
                $sheet->setCellValue('C7', (int) $this->summary['gross_profit']);
                $sheet->setCellValue('D7', (int) $this->summary['waste_loss']);
                $sheet->setCellValue('E7', (int) $this->summary['net_profit']);
                $sheet->setCellValue('F7', $totalRemaining);

                $sheet->getStyle('A7:F7')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A7:F7')->getNumberFormat()->setFormatCode('"Rp "#,##0');
                $sheet->getStyle('E7')->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                    'font' => ['bold' => true, 'color' => ['rgb' => '047857'], 'size' => 12],
                ]);
                if ($totalRemaining > 0) {
                    $sheet->getStyle('F7')->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                        'font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C'], 'size' => 11],
                    ]);
                }
                $sheet->getRowDimension(7)->setRowHeight(25);
                $sheet->getRowDimension(8)->setRowHeight(12);

                // 3. Header Tabel Rincian Transaksi Per Client (Baris 9-10)
                $sheet->mergeCells('A9:L9');
                $sheet->setCellValue('A9', 'RINCIAN TRANSAKSI PER CLIENT');
                $sheet->getStyle('A9')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
                $sheet->getRowDimension(9)->setRowHeight(20);

                $tableHeaders = [
                    'A10' => 'No',
                    'B10' => 'Tanggal Dilakukan',
                    'C10' => 'No. Nota',
                    'D10' => 'Nama Client',
                    'E10' => 'Rincian Barang Dibeli',
                    'F10' => 'Status Bayar',
                    'G10' => 'Metode Bayar',
                    'H10' => 'Jatuh Tempo',
                    'I10' => 'Omzet (Rp)',
                    'J10' => 'Total Modal (Rp)',
                    'K10' => 'Untung (Rp)',
                    'L10' => 'Sisa Utang (Rp)',
                ];
                foreach ($tableHeaders as $cell => $label) {
                    $sheet->setCellValue($cell, $label);
                }

                $sheet->getStyle('A10:L10')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F10:H10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('I10:L10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getRowDimension(10)->setRowHeight(25);

                // 4. Styling Isi Tabel (Mulai Baris 11)
                $txCount = count($this->clientTransactions);
                if ($txCount > 0) {
                    $lastDataRow = 10 + $txCount;
                    $totalRow = $lastDataRow + 1;

                    $sheet->getStyle("A11:L{$lastDataRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                    ]);
                    $sheet->getStyle("E11:E{$lastDataRow}")->getAlignment()->setWrapText(true);
                    $sheet->getStyle("A11:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F11:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    for ($r = 11; $r <= $lastDataRow; $r++) {
                        $tx = $this->clientTransactions[$r - 11];
                        $itemCount = count($tx['items'] ?? []);
                        $sheet->getRowDimension($r)->setRowHeight(max(22, $itemCount * 17));
                        if ($r % 2 === 0) {
                            $sheet->getStyle("A{$r}:L{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        // Warna status bayar
                        $stKey = $tx['payment_status'] ?? 'paid';
                        $stColor = match ($stKey) {
                            'unpaid' => 'B91C1C',
                            'partial' => 'B45309',
                            default => '047857',
                        };
                        $sheet->getStyle("F{$r}")->getFont()->setBold(true)->getColor()->setRGB($stColor);

                        // Warna sisa utang & jatuh tempo
                        $sisa = (int) ($tx['remaining_amount'] ?? 0);
                        if ($sisa > 0) {
                            $sheet->getStyle("L{$r}")->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
                            $sheet->getStyle("H{$r}")->getFont()->getColor()->setRGB('B45309');
                        } else {
                            $sheet->getStyle("L{$r}")->getFont()->getColor()->setRGB('047857');
                        }
                    }

                    $sheet->getStyle("A{$totalRow}:L{$totalRow}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => '065F46'], 'size' => 11],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '059669']],
                            'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '059669']],
                        ],
                    ]);
                    $sheet->getStyle("E{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    if ($totalRemaining > 0) {
                        $sheet->getStyle("L{$totalRow}")->getFont()->getColor()->setRGB('B91C1C');
                    }
                    $sheet->getRowDimension($totalRow)->setRowHeight(26);
                }
            },
        ];
    }
}
