<?php

namespace App\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RbaExcelExporter
{
    private const FMT_INT = '#,##0;-#,##0;0';
    private const FMT_INT_PAREN = '#,##0;[Red](#,##0);0';
    private const FMT_DEC = '#,##0.00;-#,##0.00;0.00';
    private const FMT_DEC_PAREN = '#,##0.00;[Red](#,##0.00);0.00';

    public function downloadRingkasan(array $payload, bool $isPerubahan = false): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isPerubahan ? 'Ringkasan Perubahan' : 'Ringkasan RBA');

        $tahun = $payload['tahun'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $isAllBlud = (bool) ($payload['isAllBlud'] ?? false);

        if ($isAllBlud) {
            $this->renderAggregateSheet(
                $sheet,
                $spreadsheet,
                logoFilename: 'logo_sukabumi.png',
                kopTitle: $isPerubahan ? 'REKAPITULASI RINGKASAN PERUBAHAN RBA SELURUH BLUD' : 'REKAPITULASI RINGKASAN RBA SELURUH BLUD',
                subTitleLines: [
                    $isPerubahan ? 'RINGKASAN PERUBAHAN RENCANA BISNIS DAN ANGGARAN (RBA)' : 'RINGKASAN RENCANA BISNIS DAN ANGGARAN (RBA)',
                    'PENDAPATAN, BELANJA, PEMBIAYAAN & SILPA SELURUH BLUD',
                    'TAHUN ANGGARAN ' . $tahun,
                ],
                headers: [
                    ['No', 6, Alignment::HORIZONTAL_CENTER],
                    ['Nama Puskesmas / Unit BLUD', 34, Alignment::HORIZONTAL_LEFT],
                    ['Pendapatan (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['Belanja (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['Surplus / Defisit (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['Penerimaan Pembiayaan (Rp)', 20, Alignment::HORIZONTAL_RIGHT],
                    ['Pengeluaran Pembiayaan (Rp)', 20, Alignment::HORIZONTAL_RIGHT],
                    ['Pembiayaan Netto (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['SiLPA (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                ],
                rows: $payload['agregatRingkasan'] ?? [],
                totals: $payload['totalAgregatRingkasan'] ?? [],
                valueKeys: ['pendapatan', 'belanja', 'surplus_defisit', 'penerimaan_pembiayaan', 'pengeluaran_pembiayaan', 'pembiayaan_netto', 'silpa'],
                numberFormat: self::FMT_INT,
                penandatangan: $payload['penandatangan'] ?? null,
                landscape: true
            );

            $prefix = $isPerubahan ? 'Ringkasan_RBA_Perubahan_' : 'Ringkasan_RBA_';
            return $this->streamDownload($spreadsheet, $prefix . $this->safeFilename($uptName) . '_' . $tahun . '.xlsx');
        }

        if ($isPerubahan) {
            $this->renderRingkasanPerubahanSingle($sheet, $payload);
            return $this->streamDownload($spreadsheet, 'Ringkasan_RBA_Perubahan_' . $this->safeFilename($uptName) . '_' . $tahun . '.xlsx');
        }

        $this->renderRingkasanMurniSingle($sheet, $payload);
        return $this->streamDownload($spreadsheet, 'Ringkasan_RBA_' . $this->safeFilename($uptName) . '_' . $tahun . '.xlsx');
    }

    public function downloadPendapatan(array $payload, bool $isPerubahan = false): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isPerubahan ? 'RBA Pendapatan Perubahan' : 'RBA Pendapatan');

        $tahun = $payload['tahunRba'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');

        if ($payload['isAllBlud'] ?? false) {
            $this->renderAggregateSheet(
                $sheet,
                $spreadsheet,
                logoFilename: 'logo-pemkot.png',
                kopTitle: $isPerubahan ? 'REKAPITULASI RBA PENDAPATAN PERUBAHAN SELURUH BLUD' : 'REKAPITULASI RBA PENDAPATAN SELURUH BLUD',
                subTitleLines: [
                    $isPerubahan ? 'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN (RBA)' : 'RINCIAN BISNIS DAN ANGGARAN (RBA)',
                    'DATA AGREGAT PENDAPATAN PER JENIS KODE REKENING',
                    'TAHUN ANGGARAN ' . $tahun,
                ],
                headers: [
                    ['No', 6, Alignment::HORIZONTAL_CENTER],
                    ['Nama Puskesmas / Unit BLUD', 34, Alignment::HORIZONTAL_LEFT],
                    ['JASA LAYANAN (Rp)', 20, Alignment::HORIZONTAL_RIGHT],
                    ['HIBAH (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['HASIL KERJASAMA (Rp)', 20, Alignment::HORIZONTAL_RIGHT],
                    ['APBD (Rp)', 18, Alignment::HORIZONTAL_RIGHT],
                    ['LAIN-LAIN PENDAPATAN BLUD YANG SAH (Rp)', 26, Alignment::HORIZONTAL_RIGHT],
                    ['TOTAL PENDAPATAN (Rp)', 22, Alignment::HORIZONTAL_RIGHT],
                ],
                rows: $payload['agregatPuskesmas'] ?? [],
                totals: $payload['totalAgregat'] ?? [],
                valueKeys: ['jasa_layanan', 'hibah', 'hasil_kerjasama', 'apbd', 'lain_lain', 'total'],
                numberFormat: self::FMT_INT,
                penandatangan: $payload['penandatangan'] ?? null,
                landscape: true
            );
        } else {
            $this->renderPendapatanSingle($sheet, $payload, $isPerubahan);
        }

        $prefix = $isPerubahan ? 'RBA-Perubahan-Pendapatan-' : 'RBA-Pendapatan-';
        return $this->streamDownload($spreadsheet, $prefix . $this->safeFilename($uptName) . '-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function downloadPembiayaan(array $payload, bool $isPerubahan = false): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isPerubahan ? 'RBA Pembiayaan Perubahan' : 'RBA Pembiayaan');

        $tahun = $payload['tahunRba'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');

        if ($payload['isAllBlud'] ?? false) {
            $this->renderAggregateSheet(
                $sheet,
                $spreadsheet,
                logoFilename: 'logo-pemkot.png',
                kopTitle: $isPerubahan ? 'REKAPITULASI RBA PEMBIAYAAN PERUBAHAN SELURUH BLUD' : 'REKAPITULASI RBA PEMBIAYAAN SELURUH BLUD',
                subTitleLines: [
                    $isPerubahan ? 'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN (RBA)' : 'RINCIAN BISNIS DAN ANGGARAN (RBA)',
                    'DATA AGREGAT PEMBIAYAAN PER JENIS KODE REKENING',
                    'TAHUN ANGGARAN ' . $tahun,
                ],
                headers: [
                    ['No', 6, Alignment::HORIZONTAL_CENTER],
                    ['Nama Puskesmas / Unit BLUD', 38, Alignment::HORIZONTAL_LEFT],
                    ['6.1 - PENERIMAAN PEMBIAYAAN (Rp)', 26, Alignment::HORIZONTAL_RIGHT],
                    ['6.2 - PENGELUARAN PEMBIAYAAN (Rp)', 26, Alignment::HORIZONTAL_RIGHT],
                    ['TOTAL PEMBIAYAAN (Rp)', 24, Alignment::HORIZONTAL_RIGHT],
                ],
                rows: $payload['agregatPuskesmas'] ?? [],
                totals: $payload['totalAgregat'] ?? [],
                valueKeys: ['penerimaan_pembiayaan', 'pengeluaran_pembiayaan', 'total'],
                numberFormat: self::FMT_DEC,
                penandatangan: $payload['penandatangan'] ?? null,
                landscape: true
            );
        } else {
            $this->renderPembiayaanSingle($sheet, $payload, $isPerubahan);
        }

        $prefix = $isPerubahan ? 'RBA-Perubahan-Pembiayaan-' : 'RBA-Pembiayaan-';
        return $this->streamDownload($spreadsheet, $prefix . $this->safeFilename($uptName) . '-' . $tahun . '-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function downloadBelanja(array $payload, bool $isPerubahan = false): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isPerubahan ? 'RBA Belanja Perubahan' : 'RBA Belanja');

        $tahun = $payload['tahun'] ?? $payload['tahunRba'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');

        if ($payload['isAllBlud'] ?? false) {
            $this->renderAggregateSheet(
                $sheet,
                $spreadsheet,
                logoFilename: 'logo-pemkot.png',
                kopTitle: $isPerubahan ? 'REKAPITULASI RBA BELANJA PERUBAHAN SELURUH BLUD' : 'REKAPITULASI RBA BELANJA SELURUH BLUD',
                subTitleLines: [
                    $isPerubahan ? 'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN (RBA)' : 'RINCIAN BISNIS DAN ANGGARAN (RBA)',
                    'DATA AGREGAT BELANJA PER JENIS KODE REKENING',
                    'TAHUN ANGGARAN ' . $tahun,
                ],
                headers: [
                    ['No', 6, Alignment::HORIZONTAL_CENTER],
                    ['Nama Puskesmas / Unit BLUD', 32, Alignment::HORIZONTAL_LEFT],
                    ['5.1.01 - BELANJA PEGAWAI BLUD (Rp)', 22, Alignment::HORIZONTAL_RIGHT],
                    ['5.1.02 - BELANJA BARANG DAN JASA BLUD (Rp)', 24, Alignment::HORIZONTAL_RIGHT],
                    ['5.2.02 - BELANJA MODAL PERALATAN DAN MESIN BLUD (Rp)', 24, Alignment::HORIZONTAL_RIGHT],
                    ['5.2.03 - BELANJA MODAL GEDUNG DAN BANGUNAN BLUD (Rp)', 24, Alignment::HORIZONTAL_RIGHT],
                    ['5.2.04 - BELANJA MODAL JALAN, JARINGAN DAN IRIGASI BLUD (Rp)', 24, Alignment::HORIZONTAL_RIGHT],
                    ['TOTAL BELANJA (Rp)', 22, Alignment::HORIZONTAL_RIGHT],
                ],
                rows: $payload['agregatPuskesmas'] ?? [],
                totals: $payload['totalAgregat'] ?? [],
                valueKeys: ['belanja_pegawai', 'belanja_barang_jasa', 'belanja_modal_peralatan', 'belanja_modal_gedung', 'belanja_modal_jalan', 'total'],
                numberFormat: self::FMT_INT,
                penandatangan: $payload['penandatangan'] ?? null,
                landscape: true
            );
        } elseif ($isPerubahan) {
            $this->renderBelanjaPerubahanSingle($sheet, $payload);
        } else {
            $this->renderBelanjaMurniSingle($sheet, $payload);
        }

        $prefix = $isPerubahan ? 'RBA-Perubahan-Belanja-' : 'RBA-';
        return $this->streamDownload($spreadsheet, $prefix . $this->safeFilename($uptName) . '-' . now()->format('Ymd-His') . '.xlsx');
    }

    private function renderAggregateSheet(
        Worksheet $sheet,
        Spreadsheet $spreadsheet,
        string $logoFilename,
        string $kopTitle,
        array $subTitleLines,
        array $headers,
        array $rows,
        array $totals,
        array $valueKeys,
        string $numberFormat,
        mixed $penandatangan,
        bool $landscape = true
    ): void {
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        foreach ($headers as $idx => [$label, $width, $align]) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($idx + 1))->setWidth($width);
        }

        $row = $this->writeKopHeader($sheet, $lastCol, $logoFilename, [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            $kopTitle,
            'Kota Sukabumi',
        ], $subTitleLines, logoMergeEndCol: 'B');

        $headerRow = $row;
        foreach ($headers as $idx => [$label, $width, $align]) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$row}", $label);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal($align)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        }
        $this->styleHeaderRow($sheet, "A{$headerRow}:{$lastCol}{$headerRow}", 'F2F2F2', 9.5);
        $sheet->getRowDimension($headerRow)->setRowHeight(32);
        $row++;

        $dataStartRow = $row;
        foreach ($rows as $idx => $item) {
            $sheet->setCellValueExplicit("A{$row}", (string) ($idx + 1), DataType::TYPE_NUMERIC);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue("B{$row}", (string) ($item['nama'] ?? ''));

            foreach ($valueKeys as $kIdx => $key) {
                $col = Coordinate::stringFromColumnIndex($kIdx + 3);
                $sheet->setCellValueExplicit("{$col}{$row}", (float) ($item[$key] ?? 0), DataType::TYPE_NUMERIC);
                $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode($numberFormat);
                $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                if ($kIdx === count($valueKeys) - 1) {
                    $sheet->getStyle("{$col}{$row}")->getFont()->setBold(true);
                }
            }
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        if ($row > $dataStartRow) {
            $this->applyTableGrid($sheet, "A{$dataStartRow}:{$lastCol}" . ($row - 1), 9.5);
        }

        // Total Footer
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL KESELURUHAN');
        $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach ($valueKeys as $kIdx => $key) {
            $col = Coordinate::stringFromColumnIndex($kIdx + 3);
            $sheet->setCellValueExplicit("{$col}{$row}", (float) ($totals[$key] ?? 0), DataType::TYPE_NUMERIC);
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode($numberFormat);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        $this->styleHeaderRow($sheet, "A{$row}:{$lastCol}{$row}", 'F2F2F2', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $sigStart = Coordinate::stringFromColumnIndex(max(2, $colCount - 2));
        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            $sigStart,
            $lastCol,
            'Kepala Dinas Kesehatan Kota Sukabumi',
            $penandatangan
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, $landscape);
    }

    private function renderRingkasanMurniSingle(Worksheet $sheet, array $payload): void
    {
        $tahun = $payload['tahun'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $pendapatan = $payload['pendapatan'];
        $belanja = $payload['belanja'];
        $pembiayaan = $payload['pembiayaan'];

        foreach (['A' => 6, 'B' => 6, 'C' => 7, 'D' => 56, 'E' => 24] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $alamat = $penandatangan->alamat ?? 'Jl. Raya Baros km 5 no 250 kota sukabumi kode pos 43161';
        $row = $this->writeKopHeader($sheet, 'E', 'logo_sukabumi.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $alamat,
        ], [
            'RINGKASAN RENCANA BISNIS ANGGARAN',
            'PENDAPATAN, BELANJA DAN PEMBIAYAAN',
            'TAHUN ANGGARAN ' . $tahun,
        ], logoMergeEndCol: 'B');

        // Column headers
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", 'Kode');
        $sheet->setCellValue("D{$row}", 'Uraian');
        $sheet->setCellValue("E{$row}", 'Jumlah (Rp)');
        $this->styleHeaderRow($sheet, "A{$row}:E{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", '1');
        $sheet->setCellValue("D{$row}", '2');
        $sheet->setCellValue("E{$row}", '3');
        $this->styleHeaderRow($sheet, "A{$row}:E{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $surplusDefisit = (float) $pendapatan['grandTotalJumlah'] - (float) $belanja['grandTotalJumlah'];
        $pendapatanAgg = $this->aggregateRingkasanByPrefix($pendapatan['grouped'], false, false);
        $belanjaAgg = $this->aggregateRingkasanByPrefix($belanja['grouped'], true, false);
        $pembiayaanAgg = $this->aggregateRingkasanByPrefix($pembiayaan['grouped'], false, false);
        $penerimaanPembiayaan = $pembiayaanAgg['6.1']['jumlah'] ?? 0;
        $pengeluaranPembiayaan = $pembiayaanAgg['6.2']['jumlah'] ?? 0;
        $pembiayaanNetto = $penerimaanPembiayaan - $pengeluaranPembiayaan;
        $silpa = $surplusDefisit + $pembiayaanNetto;

        $bodyStart = $row;

        // PENDAPATAN
        $this->writeCodeRow($sheet, $row++, ['4'], 'PENDAPATAN BLUD', (float) $pendapatan['grandTotalJumlah'], self::FMT_INT, bold: true, fillHex: 'DBEAFE', codeCols: 3);
        foreach ($pendapatanAgg as $group) {
            $this->writeCodeRow($sheet, $row++, $group['parts'], $group['uraian'], (float) $group['jumlah'], self::FMT_INT, bold: false, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodeRow($sheet, $row++, $child['parts'], $child['uraian'], (float) $child['jumlah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Jumlah', (float) $group['jumlah'], self::FMT_INT, 'F2F2F2');
        }

        // BELANJA
        $this->writeCodeRow($sheet, $row++, ['5'], 'BELANJA DAERAH', (float) $belanja['grandTotalJumlah'], self::FMT_INT, bold: true, fillHex: 'CFF4FC', codeCols: 3);
        foreach ($belanjaAgg as $group) {
            $this->writeCodeRow($sheet, $row++, $group['parts'], $group['uraian'], null, self::FMT_INT, bold: true, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodeRow($sheet, $row++, $child['parts'], $child['uraian'], (float) $child['jumlah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Jumlah', (float) $group['jumlah'], self::FMT_INT, 'F2F2F2');
        }
        $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Total Belanja', (float) $belanja['grandTotalJumlah'], self::FMT_INT);
        $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'SURPLUS/ DEFISIT', $surplusDefisit, self::FMT_INT);

        // PEMBIAYAAN
        $this->writeCodeRow($sheet, $row++, ['6'], 'PEMBIAYAAN', null, self::FMT_INT, bold: true, fillHex: 'D1E7DD', codeCols: 3);
        foreach ($pembiayaanAgg as $group) {
            $this->writeCodeRow($sheet, $row++, $group['parts'], $group['uraian'], null, self::FMT_INT, bold: true, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodeRow($sheet, $row++, $child['parts'], $child['uraian'], (float) $child['jumlah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Jumlah', (float) $group['jumlah'], self::FMT_INT, 'F2F2F2');
        }
        $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Pembiayaan Neto', $pembiayaanNetto, self::FMT_INT);
        $this->writeSummaryLabelRow($sheet, $row++, 'A', 'C', 'D', 'E', 'Sisa Lebih Pembiayaan Anggaran Tahun Berkenaan (SiLPA)', $silpa, self::FMT_INT);

        $this->applyTableGrid($sheet, "A{$bodyStart}:E" . ($row - 1), 10);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            'D',
            'E',
            'Kepala ' . $uptName,
            $penandatangan
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, false);
    }

    private function renderRingkasanPerubahanSingle(Worksheet $sheet, array $payload): void
    {
        $tahun = $payload['tahun'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $pendapatan = $payload['pendapatan'];
        $belanja = $payload['belanja'];
        $pembiayaan = $payload['pembiayaan'];

        foreach (['A' => 6, 'B' => 6, 'C' => 7, 'D' => 46, 'E' => 20, 'F' => 20, 'G' => 24] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $alamat = $penandatangan->alamat ?? 'Jl. Raya Baros km 5 no 250 kota sukabumi kode pos 43161';
        $row = $this->writeKopHeader($sheet, 'G', 'logo_sukabumi.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $alamat,
        ], [
            'RINGKASAN PERUBAHAN RENCANA BISNIS ANGGARAN',
            'PENDAPATAN, BELANJA DAN PEMBIAYAAN',
            'TAHUN ANGGARAN ' . $tahun,
        ], logoMergeEndCol: 'B');

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", 'Kode');
        $sheet->setCellValue("D{$row}", 'Uraian');
        $sheet->setCellValue("E{$row}", 'Sebelum Perubahan (Rp)');
        $sheet->setCellValue("F{$row}", 'Setelah Perubahan (Rp)');
        $sheet->setCellValue("G{$row}", 'Selisih Bertambah/ (Berkurang)');
        $this->styleHeaderRow($sheet, "A{$row}:G{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(28);
        $row++;

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", '1');
        $sheet->setCellValue("D{$row}", '2');
        $sheet->setCellValue("E{$row}", '3');
        $sheet->setCellValue("F{$row}", '4');
        $sheet->setCellValue("G{$row}", '5');
        $this->styleHeaderRow($sheet, "A{$row}:G{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $pendapatanAgg = $this->aggregateRingkasanByPrefix($pendapatan['grouped'], false, true);
        $totalPendapatanSebelum = array_sum(array_column($pendapatanAgg, 'jumlah_sebelum'));
        $totalPendapatanSetelah = array_sum(array_column($pendapatanAgg, 'jumlah_setelah'));

        $belanjaAgg = $this->aggregateRingkasanByPrefix($belanja['grouped'], true, true);
        $totalBelanjaSebelum = array_sum(array_column($belanjaAgg, 'jumlah_sebelum'));
        $totalBelanjaSetelah = array_sum(array_column($belanjaAgg, 'jumlah_setelah'));

        $pembiayaanAgg = $this->aggregateRingkasanByPrefix($pembiayaan['grouped'], false, true);
        $surplusDefisitSebelum = $totalPendapatanSebelum - $totalBelanjaSebelum;
        $surplusDefisitSetelah = $totalPendapatanSetelah - $totalBelanjaSetelah;
        $penerimaanSebelum = $pembiayaanAgg['6.1']['jumlah_sebelum'] ?? 0;
        $penerimaanSetelah = $pembiayaanAgg['6.1']['jumlah_setelah'] ?? 0;
        $pengeluaranSebelum = $pembiayaanAgg['6.2']['jumlah_sebelum'] ?? 0;
        $pengeluaranSetelah = $pembiayaanAgg['6.2']['jumlah_setelah'] ?? 0;
        $nettoSebelum = $penerimaanSebelum - $pengeluaranSebelum;
        $nettoSetelah = $penerimaanSetelah - $pengeluaranSetelah;
        $silpaSebelum = $surplusDefisitSebelum + $nettoSebelum;
        $silpaSetelah = $surplusDefisitSetelah + $nettoSetelah;

        $bodyStart = $row;

        // PENDAPATAN
        $this->writeCodePerubahanRow($sheet, $row++, ['4'], 'PENDAPATAN BLUD', $totalPendapatanSebelum, $totalPendapatanSetelah, self::FMT_INT, bold: true, fillHex: 'DBEAFE', codeCols: 3);
        foreach ($pendapatanAgg as $group) {
            $this->writeCodePerubahanRow($sheet, $row++, $group['parts'], $group['uraian'], $group['jumlah_sebelum'], $group['jumlah_setelah'], self::FMT_INT, bold: false, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodePerubahanRow($sheet, $row++, $child['parts'], $child['uraian'], $child['jumlah_sebelum'], $child['jumlah_setelah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Jumlah', $group['jumlah_sebelum'], $group['jumlah_setelah'], self::FMT_INT, 'F2F2F2');
        }

        // BELANJA
        $this->writeCodePerubahanRow($sheet, $row++, ['5'], 'BELANJA DAERAH', $totalBelanjaSebelum, $totalBelanjaSetelah, self::FMT_INT, bold: true, fillHex: 'CFF4FC', codeCols: 3);
        foreach ($belanjaAgg as $group) {
            $this->writeCodePerubahanRow($sheet, $row++, $group['parts'], $group['uraian'], null, null, self::FMT_INT, bold: true, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodePerubahanRow($sheet, $row++, $child['parts'], $child['uraian'], $child['jumlah_sebelum'], $child['jumlah_setelah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Jumlah', $group['jumlah_sebelum'], $group['jumlah_setelah'], self::FMT_INT, 'F2F2F2');
        }
        $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Total Belanja', $totalBelanjaSebelum, $totalBelanjaSetelah, self::FMT_INT);
        $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'SURPLUS/ DEFISIT', $surplusDefisitSebelum, $surplusDefisitSetelah, self::FMT_INT);

        // PEMBIAYAAN
        $this->writeCodePerubahanRow($sheet, $row++, ['6'], 'PEMBIAYAAN', null, null, self::FMT_INT, bold: true, fillHex: 'D1E7DD', codeCols: 3);
        foreach ($pembiayaanAgg as $group) {
            $this->writeCodePerubahanRow($sheet, $row++, $group['parts'], $group['uraian'], null, null, self::FMT_INT, bold: true, codeCols: 3);
            foreach ($group['children'] as $child) {
                $this->writeCodePerubahanRow($sheet, $row++, $child['parts'], $child['uraian'], $child['jumlah_sebelum'], $child['jumlah_setelah'], self::FMT_INT, bold: false, codeCols: 3);
            }
            $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Jumlah', $group['jumlah_sebelum'], $group['jumlah_setelah'], self::FMT_INT, 'F2F2F2');
        }
        $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Pembiayaan Neto', $nettoSebelum, $nettoSetelah, self::FMT_INT);
        $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'C', 'D', 'E', 'F', 'G', 'Sisa Lebih Pembiayaan Anggaran Tahun Berkenaan (SiLPA)', $silpaSebelum, $silpaSetelah, self::FMT_INT);

        $this->applyTableGrid($sheet, "A{$bodyStart}:G" . ($row - 1), 10);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            'E',
            'G',
            'Kepala ' . $uptName,
            $penandatangan
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, true);
    }

    private function renderPendapatanSingle(Worksheet $sheet, array $payload, bool $isPerubahan): void
    {
        $tahunRba = $payload['tahunRba'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $klasifikasi = $payload['klasifikasi'] ?? [];
        $groupedByKlasifikasi = $payload['groupedByKlasifikasi'] ?? [];
        $grouped = $payload['grouped'];
        $grandTotalJumlah = (float) ($payload['grandTotalJumlah'] ?? 0);

        $lastCol = $isPerubahan ? 'H' : 'F';
        $widths = $isPerubahan
            ? ['A' => 5, 'B' => 5, 'C' => 6, 'D' => 14, 'E' => 42, 'F' => 18, 'G' => 18, 'H' => 18]
            : ['A' => 5, 'B' => 5, 'C' => 6, 'D' => 14, 'E' => 54, 'F' => 24];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $row = $this->writeKopHeader($sheet, $lastCol, 'logo-pemkot.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $penandatangan->alamat ?? '<<Alamat Puskesmas>>',
        ], [
            $isPerubahan ? 'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN' : 'RINCIAN BISNIS DAN ANGGARAN',
            'ANGGARAN PENDAPATAN',
            'TAHUN ANGGARAN ' . $tahunRba,
        ], logoMergeEndCol: 'B');

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'Kode');
        $sheet->setCellValue("E{$row}", 'Uraian');
        if ($isPerubahan) {
            $sheet->setCellValue("F{$row}", "Sebelum\nPerubahan");
            $sheet->setCellValue("G{$row}", "Setelah\nPerubahan");
            $sheet->setCellValue("H{$row}", "Tambah/\nKurang");
        } else {
            $sheet->setCellValue("F{$row}", 'Jumlah (Rp)');
        }
        $this->styleHeaderRow($sheet, "A{$row}:{$lastCol}{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight($isPerubahan ? 28 : 22);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", '1');
        $sheet->setCellValue("E{$row}", '2');
        $sheet->setCellValue("F{$row}", '3');
        if ($isPerubahan) {
            $sheet->setCellValue("G{$row}", '4');
            $sheet->setCellValue("H{$row}", '5');
        }
        $this->styleHeaderRow($sheet, "A{$row}:{$lastCol}{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $bodyStart = $row;
        $grandTotalAwal = $isPerubahan ? (float) $grouped->flatten()->sum('jumlah') : $grandTotalJumlah;
        $grandTotalAkhir = $grandTotalJumlah;

        if ($isPerubahan) {
            $this->writeCodePerubahanRow($sheet, $row++, ['4'], 'PENDAPATAN BLUD', $grandTotalAwal, $grandTotalAkhir, self::FMT_INT, bold: true, diffFormat: self::FMT_INT_PAREN, codeCols: 4);
        } else {
            $this->writeCodeRow($sheet, $row++, ['4'], 'PENDAPATAN BLUD', $grandTotalJumlah, self::FMT_INT, bold: true, codeCols: 4);
        }

        foreach ($klasifikasi as $key => $klas) {
            $itemsInKlas = $groupedByKlasifikasi[$key] ?? collect();
            if ($itemsInKlas->isEmpty()) {
                continue;
            }
            $itemsAll = $itemsInKlas->flatten();
            $subAwal = (float) $itemsAll->sum('jumlah');
            $subAkhir = $isPerubahan
                ? (float) $itemsAll->sum(fn ($it) => $it->jumlah_perubahan ?? $it->jumlah)
                : $subAwal;

            $prefixParts = $key !== 'lainnya' ? explode('.', $klas['prefix']) : ['4', '5'];
            $label = trim((string) preg_replace('/^[0-9\.]+ - /', '', (string) $klas['label']));

            if ($isPerubahan) {
                $this->writeCodePerubahanRow($sheet, $row++, [$prefixParts[0] ?? '', $prefixParts[1] ?? ''], $label, $subAwal, $subAkhir, self::FMT_INT, bold: true, diffFormat: self::FMT_INT_PAREN, codeCols: 4);
            } else {
                $this->writeCodeRow($sheet, $row++, [$prefixParts[0] ?? '', $prefixParts[1] ?? ''], $label, $subAwal, self::FMT_INT, bold: true, codeCols: 4);
            }

            $subGroups = ($klas['prefix'] ?? '') === '4.1'
                ? $itemsAll->groupBy(fn ($item) => implode('.', array_slice(explode('.', (string) $item->kode_rek), 0, 3)))
                : collect(['' => $itemsAll]);

            foreach ($subGroups as $subPrefix => $subItems) {
                if ($subPrefix !== '') {
                    $sp = explode('.', (string) $subPrefix);
                    $subLabel = match ($subPrefix) {
                        '4.1.02' => 'Retribusi Daerah',
                        '4.1.04' => 'Lain-lain PAD yang Sah',
                        default => 'Jasa Layanan BLUD',
                    };
                    $spAwal = (float) $subItems->sum('jumlah');
                    $spAkhir = $isPerubahan
                        ? (float) $subItems->sum(fn ($it) => $it->jumlah_perubahan ?? $it->jumlah)
                        : $spAwal;
                    if ($isPerubahan) {
                        $this->writeCodePerubahanRow($sheet, $row++, [$sp[0] ?? '', $sp[1] ?? '', $sp[2] ?? ''], $subLabel, $spAwal, $spAkhir, self::FMT_INT, bold: true, diffFormat: self::FMT_INT_PAREN, codeCols: 4);
                    } else {
                        $this->writeCodeRow($sheet, $row++, [$sp[0] ?? '', $sp[1] ?? '', $sp[2] ?? ''], $subLabel, $spAwal, self::FMT_INT, bold: true, codeCols: 4);
                    }
                }

                foreach ($subItems as $item) {
                    $parts = explode('.', (string) $item->kode_rek);
                    $codeParts = [
                        $parts[0] ?? '',
                        $parts[1] ?? '',
                        $parts[2] ?? '',
                        implode('.', array_slice($parts, 3)),
                    ];
                    $itemAwal = (float) $item->jumlah;
                    if ($isPerubahan) {
                        $itemAkhir = (float) ($item->jumlah_perubahan ?? $item->jumlah);
                        $this->writeCodePerubahanRow(
                            $sheet,
                            $row++,
                            $codeParts,
                            (string) ($item->uraian_perubahan ?? $item->uraian),
                            $itemAwal,
                            $itemAkhir,
                            self::FMT_INT,
                            bold: false,
                            diffFormat: self::FMT_INT_PAREN,
                            codeCols: 4
                        );
                    } else {
                        $this->writeCodeRow($sheet, $row++, $codeParts, (string) $item->uraian, $itemAwal, self::FMT_INT, bold: false, codeCols: 4);
                    }
                }
            }
        }

        if ($isPerubahan) {
            $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'D', 'E', 'F', 'G', 'H', 'JUMLAH', $grandTotalAwal, $grandTotalAkhir, self::FMT_INT, diffFormat: self::FMT_INT_PAREN, alignLabelLeft: true);
        } else {
            $this->writeSummaryLabelRow($sheet, $row++, 'A', 'D', 'E', 'F', 'JUMLAH', $grandTotalJumlah, self::FMT_INT, alignLabelLeft: true);
        }

        $this->applyTableGrid($sheet, "A{$bodyStart}:{$lastCol}" . ($row - 1), 10);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            $isPerubahan ? 'F' : 'E',
            $lastCol,
            $isPerubahan ? 'Pemimpin BLUD' : ('Kepala ' . $uptName),
            $penandatangan,
            $isPerubahan ? ('UPTD ' . ucwords(strtolower($uptName))) : ''
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, $isPerubahan);
    }

    private function renderPembiayaanSingle(Worksheet $sheet, array $payload, bool $isPerubahan): void
    {
        $tahunRba = $payload['tahunRba'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $klasifikasi = $payload['klasifikasi'] ?? [];
        $groupedByKlasifikasi = $payload['groupedByKlasifikasi'] ?? [];
        $grouped = $payload['grouped'];
        $grandTotalJumlah = (float) ($payload['grandTotalJumlah'] ?? 0);

        $lastCol = $isPerubahan ? 'H' : 'F';
        $widths = $isPerubahan
            ? ['A' => 5, 'B' => 5, 'C' => 6, 'D' => 14, 'E' => 42, 'F' => 18, 'G' => 18, 'H' => 18]
            : ['A' => 5, 'B' => 5, 'C' => 6, 'D' => 14, 'E' => 54, 'F' => 24];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $row = $this->writeKopHeader($sheet, $lastCol, 'logo-pemkot.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $penandatangan->alamat ?? '<<Alamat Puskesmas>>',
        ], [
            $isPerubahan ? 'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN' : 'RINCIAN BISNIS DAN ANGGARAN',
            'ANGGARAN PEMBIAYAAN',
            'TAHUN ANGGARAN ' . $tahunRba,
        ], logoMergeEndCol: 'B');

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'Kode');
        $sheet->setCellValue("E{$row}", 'Uraian');
        if ($isPerubahan) {
            $sheet->setCellValue("F{$row}", "Sebelum\nPerubahan");
            $sheet->setCellValue("G{$row}", "Setelah\nPerubahan");
            $sheet->setCellValue("H{$row}", "Tambah/\nKurang");
        } else {
            $sheet->setCellValue("F{$row}", 'Jumlah (Rp)');
        }
        $this->styleHeaderRow($sheet, "A{$row}:{$lastCol}{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight($isPerubahan ? 28 : 22);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", '1');
        $sheet->setCellValue("E{$row}", '2');
        $sheet->setCellValue("F{$row}", '3');
        if ($isPerubahan) {
            $sheet->setCellValue("G{$row}", '4');
            $sheet->setCellValue("H{$row}", '5');
        }
        $this->styleHeaderRow($sheet, "A{$row}:{$lastCol}{$row}", 'FFFFFF', 10);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $bodyStart = $row;
        $grandTotalAwal = (float) $grouped->flatten()->sum('jumlah');
        $grandTotalAkhir = $isPerubahan
            ? (float) $grouped->flatten()->sum(fn ($it) => $it->jumlah_perubahan ?? $it->jumlah)
            : $grandTotalJumlah;

        if ($isPerubahan) {
            $this->writeCodePerubahanRow($sheet, $row++, ['6'], 'PEMBIAYAAN BLUD', $grandTotalAwal, $grandTotalAkhir, self::FMT_DEC, bold: true, diffFormat: self::FMT_DEC_PAREN, codeCols: 4);
        } else {
            $this->writeCodeRow($sheet, $row++, ['6'], 'PEMBIAYAAN BLUD', $grandTotalJumlah, self::FMT_DEC, bold: true, codeCols: 4);
        }

        foreach ($klasifikasi as $key => $klas) {
            $itemsInKlas = $groupedByKlasifikasi[$key] ?? collect();
            if ($itemsInKlas->isEmpty()) {
                continue;
            }
            $itemsAll = $itemsInKlas->flatten();
            $subAwal = (float) $itemsAll->sum('jumlah');
            $subAkhir = $isPerubahan
                ? (float) $itemsAll->sum(fn ($it) => $it->jumlah_perubahan ?? $it->jumlah)
                : $subAwal;

            $prefixParts = $key !== 'lainnya' ? explode('.', $klas['prefix']) : ['6', '3'];
            $label = trim((string) preg_replace('/^[0-9\.]+ - /', '', (string) $klas['label']));

            if ($isPerubahan) {
                $this->writeCodePerubahanRow($sheet, $row++, [$prefixParts[0] ?? '', $prefixParts[1] ?? ''], $label, $subAwal, $subAkhir, self::FMT_DEC, bold: true, diffFormat: self::FMT_DEC_PAREN, codeCols: 4);
            } else {
                $this->writeCodeRow($sheet, $row++, [$prefixParts[0] ?? '', $prefixParts[1] ?? ''], $label, $subAwal, self::FMT_DEC, bold: true, codeCols: 4);
            }

            foreach ($itemsAll as $item) {
                $kodeRek = $isPerubahan ? ($item->kode_rek_awal ?? $item->kode_rek) : $item->kode_rek;
                $parts = explode('.', (string) $kodeRek);
                $codeParts = [
                    $parts[0] ?? '',
                    $parts[1] ?? '',
                    $parts[2] ?? '',
                    implode('.', array_slice($parts, 3)),
                ];
                $itemAwal = (float) $item->jumlah;
                if ($isPerubahan) {
                    $itemAkhir = (float) ($item->jumlah_perubahan ?? $item->jumlah);
                    $this->writeCodePerubahanRow(
                        $sheet,
                        $row++,
                        $codeParts,
                        (string) ($item->uraian_perubahan ?? $item->uraian),
                        $itemAwal,
                        $itemAkhir,
                        self::FMT_DEC,
                        bold: false,
                        diffFormat: self::FMT_DEC_PAREN,
                        codeCols: 4
                    );
                } else {
                    $this->writeCodeRow($sheet, $row++, $codeParts, (string) $item->uraian, $itemAwal, self::FMT_DEC, bold: false, codeCols: 4);
                }
            }
        }

        if ($isPerubahan) {
            $this->writeSummaryPerubahanRow($sheet, $row++, 'A', 'D', 'E', 'F', 'G', 'H', 'JUMLAH', $grandTotalAwal, $grandTotalAkhir, self::FMT_DEC, diffFormat: self::FMT_DEC_PAREN, alignLabelLeft: true);
        } else {
            $this->writeSummaryLabelRow($sheet, $row++, 'A', 'D', 'E', 'F', 'JUMLAH', $grandTotalJumlah, self::FMT_DEC, alignLabelLeft: true);
        }

        $this->applyTableGrid($sheet, "A{$bodyStart}:{$lastCol}" . ($row - 1), 10);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            $isPerubahan ? 'F' : 'E',
            $lastCol,
            $isPerubahan ? 'Pemimpin BLUD' : ('Kepala ' . $uptName),
            $penandatangan,
            $isPerubahan ? ('UPTD ' . ucwords(strtolower($uptName))) : ''
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, $isPerubahan);
    }

    private function renderBelanjaMurniSingle(Worksheet $sheet, array $payload): void
    {
        $tahun = $payload['tahun'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $kinerja = $payload['kinerjaKegiatan'] ?? null;
        $grouped = $payload['grouped'];

        $widths = [
            'A' => 4, 'B' => 4, 'C' => 5, 'D' => 5, 'E' => 6, 'F' => 9,
            'G' => 38, 'H' => 10, 'I' => 12, 'J' => 17, 'K' => 19,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $row = $this->writeKopHeader($sheet, 'K', 'logo-pemkot.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $penandatangan->alamat ?? '<<Alamat Puskesmas>>',
        ], [
            'RINCIAN BISNIS DAN ANGGARAN',
            'ANGGARAN BELANJA',
            'TAHUN ANGGARAN ' . $tahun,
        ], logoMergeEndCol: 'C');

        $row++; // spacer matching margin-top: 10px

        // Program & Indikator Kinerja Table
        $infoStart = $row;
        $metaRows = [
            ['Program', '1.02.01 - PROGRAM PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA'],
            ['Kegiatan', '1.02.01.2.10 - Peningkatan Pelayanan BLUD'],
            ['Sub Kegiatan', '1.02.01.2.10.0001 - Pelayanan dan Penunjang Pelayanan BLUD'],
            ['Sumber Dana', 'BLUD'],
        ];
        foreach ($metaRows as [$label, $val]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->mergeCells("G{$row}:K{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("G{$row}", $val);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getRowDimension($row)->setRowHeight(19);
            $row++;
        }

        $sheet->mergeCells("A{$row}:K{$row}");
        $sheet->setCellValue("A{$row}", 'Indikator & Tolak Ukur Kinerja Kegiatan BLUD');
        $this->styleHeaderRow($sheet, "A{$row}:K{$row}", 'FFFFFF', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->mergeCells("G{$row}:I{$row}");
        $sheet->mergeCells("J{$row}:K{$row}");
        $sheet->setCellValue("A{$row}", 'Indikator');
        $sheet->setCellValue("G{$row}", 'Tolak Ukur Kinerja');
        $sheet->setCellValue("J{$row}", 'Target Kinerja');
        $this->styleHeaderRow($sheet, "A{$row}:K{$row}", 'FFFFFF', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        $indikatorRows = [
            ['Capaian Program', $kinerja->capaian_program_tolak_ukur ?? '', $kinerja->capaian_program_target ?? ''],
            ['Masukan', $kinerja->masukan_tolak_ukur ?? '', $kinerja->masukan_target ?? ''],
            ['Keluaran', $kinerja->keluaran_tolak_ukur ?? '', $kinerja->keluaran_target ?? ''],
        ];
        foreach ($indikatorRows as [$indLabel, $tolakUkur, $target]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->mergeCells("G{$row}:I{$row}");
            $sheet->mergeCells("J{$row}:K{$row}");
            $sheet->setCellValue("A{$row}", $indLabel);
            $sheet->setCellValue("G{$row}", $tolakUkur);
            $sheet->setCellValue("J{$row}", $target);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->mergeCells("G{$row}:K{$row}");
        $sheet->setCellValue("A{$row}", 'Kelompok Sasaran Kegiatan');
        $sheet->setCellValue("G{$row}", ':');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getRowDimension($row)->setRowHeight(19);
        $this->applyTableGrid($sheet, "A{$infoStart}:K{$row}", 9.5);
        $row += 2;

        // Main Rincian Belanja Header
        $sheet->mergeCells("A{$row}:K{$row}");
        $sheet->setCellValue("A{$row}", 'RINCIAN BISNIS DAN ANGGARAN PER SUB KEGIATAN');
        $this->styleHeaderRow($sheet, "A{$row}:K{$row}", 'F8F9FA', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        $h1 = $row;
        $h2 = $row + 1;
        $sheet->mergeCells("A{$h1}:F{$h2}");
        $sheet->setCellValue("A{$h1}", 'Kode');
        $sheet->mergeCells("G{$h1}:G{$h2}");
        $sheet->setCellValue("G{$h1}", 'Uraian');
        $sheet->mergeCells("H{$h1}:K{$h1}");
        $sheet->setCellValue("H{$h1}", 'Rincian Perhitungan');
        $sheet->setCellValue("H{$h2}", 'Volume');
        $sheet->setCellValue("I{$h2}", 'Satuan');
        $sheet->setCellValue("J{$h2}", 'Harga Satuan (Rp)');
        $sheet->setCellValue("K{$h2}", 'Jumlah (Rp)');
        $this->styleHeaderRow($sheet, "A{$h1}:K{$h2}", 'F8F9FA', 9.5);
        $sheet->getRowDimension($h1)->setRowHeight(20);
        $sheet->getRowDimension($h2)->setRowHeight(20);
        $row += 2;

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", '1');
        $sheet->setCellValue("G{$row}", '2');
        $sheet->setCellValue("H{$row}", '3');
        $sheet->setCellValue("I{$row}", '4');
        $sheet->setCellValue("J{$row}", '5');
        $sheet->setCellValue("K{$row}", '6');
        $this->styleHeaderRow($sheet, "A{$row}:K{$row}", 'FFFFFF', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $klasifikasi = $this->belanjaKlasifikasi();
        $groupedByKlasifikasi = $this->groupBelanjaByKlasifikasi($grouped, $klasifikasi);

        $totalBelanja = (float) $grouped->flatten()->sum('jumlah_harga');
        $totalBelanjaOperasi = (float) ($groupedByKlasifikasi['belanja_pegawai'] ?? collect())->flatten()->sum('jumlah_harga')
            + (float) ($groupedByKlasifikasi['belanja_barang_jasa'] ?? collect())->flatten()->sum('jumlah_harga');
        $totalBelanjaModal = (float) $grouped->filter(fn ($items, $akunId) => str_starts_with((string) $akunId, '5.2'))
            ->flatten()->sum('jumlah_harga');

        $bodyStart = $row;
        $grandTotal = 0.0;

        if ($totalBelanja > 0) {
            $this->writeBelanjaMurniGroupRow($sheet, $row++, ['5'], 'BELANJA', $totalBelanja, 'F8F9FA');
        }
        if ($totalBelanjaOperasi > 0) {
            $this->writeBelanjaMurniGroupRow($sheet, $row++, ['5', '1'], 'BELANJA OPERASI', $totalBelanjaOperasi, 'F8F9FA');
        }

        $printedModal = false;
        foreach ($klasifikasi as $key => $klas) {
            if (str_starts_with($klas['prefix'], '5.2') && !$printedModal && $totalBelanjaModal > 0) {
                $this->writeBelanjaMurniGroupRow($sheet, $row++, ['5', '2'], 'BELANJA MODAL', $totalBelanjaModal, 'F8F9FA');
                $printedModal = true;
            }
            $itemsInKlas = $groupedByKlasifikasi[$key] ?? collect();
            if ($itemsInKlas->isEmpty()) {
                continue;
            }
            $subtotalKlas = (float) $itemsInKlas->flatten()->sum('jumlah_harga');
            $p = explode('.', $klas['prefix']);
            $label = trim((string) preg_replace('/^[0-9\.]+ - /', '', $klas['label']));
            $this->writeBelanjaMurniGroupRow($sheet, $row++, [$p[0] ?? '', $p[1] ?? '', $p[2] ?? ''], $label, $subtotalKlas, 'F8F9FA');

            foreach ($itemsInKlas as $klaster => $items) {
                $subtotal = (float) $items->sum('jumlah_harga');
                $grandTotal += $subtotal;
                $uraian = optional($items->first()->akuns)->uraian ?: '-';
                $parts = explode('.', (string) $klaster);
                $codeParts = [
                    $parts[0] ?? '', $parts[1] ?? '', $parts[2] ?? '',
                    $parts[3] ?? '', $parts[4] ?? '', implode('.', array_slice($parts, 5)),
                ];
                $this->writeBelanjaMurniGroupRow($sheet, $row++, $codeParts, $uraian, $subtotal);

                foreach ($items as $item) {
                    $itemText = (string) $item->uraian;
                    if (!empty($item->spesifikasi)) {
                        $itemText .= "\nSpesifikasi: " . $item->spesifikasi;
                    }
                    $sheet->setCellValue("G{$row}", $itemText);
                    $sheet->getStyle("G{$row}")->getAlignment()->setWrapText(true);
                    $sheet->setCellValueExplicit("H{$row}", (float) $item->jumlah, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValue("I{$row}", (string) $item->satuan);
                    $sheet->getStyle("I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValueExplicit("J{$row}", (float) $item->harga_satuan, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->setCellValueExplicit("K{$row}", (float) $item->jumlah_harga, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($itemText, 36));
                    $row++;
                }
            }
        }

        // Grand Total
        $sheet->mergeCells("A{$row}:J{$row}");
        $sheet->setCellValue("A{$row}", 'JUMLAH');
        $sheet->getStyle("A{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValueExplicit("K{$row}", $grandTotal, DataType::TYPE_NUMERIC);
        $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $this->styleHeaderRow($sheet, "A{$row}:K{$row}", 'F8F9FA', 9.5);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $this->applyTableGrid($sheet, "A{$bodyStart}:K{$row}", 9.5);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            'H',
            'K',
            'Kepala ' . $uptName,
            $penandatangan
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_A4, (bool) ($payload['isAllBlud'] ?? false));
    }

    private function renderBelanjaPerubahanSingle(Worksheet $sheet, array $payload): void
    {
        $tahun = $payload['tahun'] ?? date('Y');
        $uptName = (string) ($payload['uptName'] ?? '-');
        $penandatangan = $payload['penandatangan'] ?? null;
        $kinerja = $payload['kinerjaKegiatan'] ?? null;
        $grouped = $payload['grouped'];
        $klasifikasi = $payload['klasifikasi'] ?? $this->belanjaKlasifikasi();
        $groupedByKlasifikasi = $payload['groupedByKlasifikasi'] ?? $this->groupBelanjaByKlasifikasi($grouped, $klasifikasi);

        $widths = [
            'A' => 4, 'B' => 4, 'C' => 5, 'D' => 5, 'E' => 6, 'F' => 9,
            'G' => 34,
            'H' => 9, 'I' => 11, 'J' => 15, 'K' => 17,
            'L' => 9, 'M' => 11, 'N' => 15, 'O' => 17,
            'P' => 17,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $row = $this->writeKopHeader($sheet, 'P', 'logo-pemkot.png', [
            'PEMERINTAH KOTA SUKABUMI',
            'DINAS KESEHATAN',
            'BLUD UPTD ' . strtoupper($uptName),
            $penandatangan->alamat ?? '<<Alamat Puskesmas>>',
        ], [
            'RINCIAN PERUBAHAN BISNIS DAN ANGGARAN',
            'ANGGARAN BELANJA',
            'TAHUN ANGGARAN ' . $tahun,
        ], logoMergeEndCol: 'D');

        $row++;

        // Program metadata
        $metaStart = $row;
        $metaRows = [
            ['Program', '1.02.01 - PROGRAM PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA'],
            ['Kegiatan', '1.02.01.2.10 - Peningkatan Pelayanan BLUD'],
            ['Sub Kegiatan', '1.02.01.2.10.0001 - Pelayanan dan Penunjang Pelayanan BLUD'],
            ['Sumber Dana', 'BLUD'],
        ];
        foreach ($metaRows as [$label, $val]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->mergeCells("G{$row}:P{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("G{$row}", $val);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }
        $this->applyTableGrid($sheet, "A{$metaStart}:P" . ($row - 1), 9);

        $row++;

        // Indikator Kinerja Perubahan table
        $indStart = $row;
        $sheet->mergeCells("A{$row}:P{$row}");
        $sheet->setCellValue("A{$row}", 'Indikator & Tolak Ukur Kinerja Kegiatan BLUD');
        $this->styleHeaderRow($sheet, "A{$row}:P{$row}", 'FFFFFF', 9);
        $sheet->getRowDimension($row)->setRowHeight(19);
        $row++;

        $ih1 = $row;
        $ih2 = $row + 1;
        $sheet->mergeCells("A{$ih1}:F{$ih2}");
        $sheet->setCellValue("A{$ih1}", 'Indikator');
        $sheet->mergeCells("G{$ih1}:K{$ih1}");
        $sheet->setCellValue("G{$ih1}", 'Sebelum Perubahan');
        $sheet->mergeCells("L{$ih1}:P{$ih1}");
        $sheet->setCellValue("L{$ih1}", 'Setelah Perubahan');
        $sheet->mergeCells("G{$ih2}:I{$ih2}");
        $sheet->setCellValue("G{$ih2}", 'Tolak Ukur Kinerja');
        $sheet->mergeCells("J{$ih2}:K{$ih2}");
        $sheet->setCellValue("J{$ih2}", 'Target Kinerja');
        $sheet->mergeCells("L{$ih2}:N{$ih2}");
        $sheet->setCellValue("L{$ih2}", 'Tolak Ukur Kinerja');
        $sheet->mergeCells("O{$ih2}:P{$ih2}");
        $sheet->setCellValue("O{$ih2}", 'Target Kinerja');
        $this->styleHeaderRow($sheet, "A{$ih1}:P{$ih2}", 'FFFFFF', 9);
        $sheet->getRowDimension($ih1)->setRowHeight(18);
        $sheet->getRowDimension($ih2)->setRowHeight(18);
        $row += 2;

        $indRows = [
            [
                'Capaian Program',
                $kinerja->capaian_program_tolak_ukur ?? '',
                $kinerja->capaian_program_target ?? '',
                $kinerja->capaian_program_tolak_ukur_perubahan ?? $kinerja->capaian_program_tolak_ukur ?? '',
                $kinerja->capaian_program_target_perubahan ?? $kinerja->capaian_program_target ?? '',
            ],
            [
                'Masukan',
                $kinerja->masukan_tolak_ukur ?? '',
                $kinerja->masukan_target ?? '',
                $kinerja->masukan_tolak_ukur_perubahan ?? $kinerja->masukan_tolak_ukur ?? '',
                $kinerja->masukan_target_perubahan ?? $kinerja->masukan_target ?? '',
            ],
            [
                'Keluaran',
                $kinerja->keluaran_tolak_ukur ?? '',
                $kinerja->keluaran_target ?? '',
                $kinerja->keluaran_tolak_ukur_perubahan ?? $kinerja->keluaran_tolak_ukur ?? '',
                $kinerja->keluaran_target_perubahan ?? $kinerja->keluaran_target ?? '',
            ],
        ];
        foreach ($indRows as [$indLabel, $tu1, $t1, $tu2, $t2]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->mergeCells("G{$row}:I{$row}");
            $sheet->mergeCells("J{$row}:K{$row}");
            $sheet->mergeCells("L{$row}:N{$row}");
            $sheet->mergeCells("O{$row}:P{$row}");
            $sheet->setCellValue("A{$row}", $indLabel);
            $sheet->setCellValue("G{$row}", $tu1);
            $sheet->setCellValue("J{$row}", $t1);
            $sheet->setCellValue("L{$row}", $tu2);
            $sheet->setCellValue("O{$row}", $t2);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("J{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("O{$row}:P{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight(19);
            $row++;
        }

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->mergeCells("G{$row}:P{$row}");
        $sheet->setCellValue("A{$row}", 'Kelompok Sasaran Kegiatan');
        $sheet->setCellValue("G{$row}", ': ');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $this->applyTableGrid($sheet, "A{$indStart}:P{$row}", 9);
        $row++;

        // Main Rincian Header
        $sheet->mergeCells("A{$row}:P{$row}");
        $sheet->setCellValue("A{$row}", 'RINCIAN BISNIS DAN ANGGARAN PER SUB KEGIATAN');
        $this->styleHeaderRow($sheet, "A{$row}:P{$row}", 'F8F9FA', 9);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        $h1 = $row;
        $h2 = $row + 1;
        $sheet->mergeCells("A{$h1}:F{$h2}");
        $sheet->setCellValue("A{$h1}", 'Kode');
        $sheet->mergeCells("G{$h1}:G{$h2}");
        $sheet->setCellValue("G{$h1}", 'Uraian');
        $sheet->mergeCells("H{$h1}:K{$h1}");
        $sheet->setCellValue("H{$h1}", 'Rincian Perhitungan Sebelum Perubahan');
        $sheet->mergeCells("L{$h1}:O{$h1}");
        $sheet->setCellValue("L{$h1}", 'Rincian Perhitungan Setelah Perubahan');
        $sheet->mergeCells("P{$h1}:P{$h2}");
        $sheet->setCellValue("P{$h1}", 'Lebih/Kurang (Rp)');

        foreach (['H' => 'Volume', 'I' => 'Satuan', 'J' => 'Harga Satuan (Rp)', 'K' => 'Jumlah (Rp)', 'L' => 'Volume', 'M' => 'Satuan', 'N' => 'Harga Satuan (Rp)', 'O' => 'Jumlah (Rp)'] as $c => $lbl) {
            $sheet->setCellValue("{$c}{$h2}", $lbl);
        }
        $this->styleHeaderRow($sheet, "A{$h1}:P{$h2}", 'F8F9FA', 9);
        $sheet->getRowDimension($h1)->setRowHeight(22);
        $sheet->getRowDimension($h2)->setRowHeight(24);
        $row += 2;

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", '1');
        foreach (range('G', 'P') as $i => $c) {
            $sheet->setCellValue("{$c}{$row}", (string) ($i + 2));
        }
        $this->styleHeaderRow($sheet, "A{$row}:P{$row}", 'FFFFFF', 9);
        $sheet->getRowDimension($row)->setRowHeight(17);
        $row++;

        $totalBelanjaAwal = (float) $grouped->flatten()->sum('jumlah_harga');
        $totalBelanjaAkhir = (float) $grouped->flatten()->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga);
        $totalBelanjaOperasiAwal = (float) ($groupedByKlasifikasi['belanja_pegawai'] ?? collect())->flatten()->sum('jumlah_harga')
            + (float) ($groupedByKlasifikasi['belanja_barang_jasa'] ?? collect())->flatten()->sum('jumlah_harga');
        $totalBelanjaOperasiAkhir = (float) ($groupedByKlasifikasi['belanja_pegawai'] ?? collect())->flatten()->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga)
            + (float) ($groupedByKlasifikasi['belanja_barang_jasa'] ?? collect())->flatten()->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga);

        $isModalFilter = fn ($items) => str_starts_with((string) (optional($items->first()?->akuns)->kode_rek ?? ''), '5.2');
        $totalBelanjaModalAwal = (float) $grouped->filter($isModalFilter)->flatten()->sum('jumlah_harga');
        $totalBelanjaModalAkhir = (float) $grouped->filter($isModalFilter)->flatten()->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga);

        $bodyStart = $row;

        if ($totalBelanjaAwal > 0 || $totalBelanjaAkhir > 0) {
            $this->writeBelanjaPerubahanGroupRow($sheet, $row++, ['5'], 'BELANJA', $totalBelanjaAwal, $totalBelanjaAkhir, 'F8F9FA');
        }
        if ($totalBelanjaOperasiAwal > 0 || $totalBelanjaOperasiAkhir > 0) {
            $this->writeBelanjaPerubahanGroupRow($sheet, $row++, ['5', '1'], 'BELANJA OPERASI', $totalBelanjaOperasiAwal, $totalBelanjaOperasiAkhir, 'F8F9FA');
        }

        $printedModal = false;
        foreach ($klasifikasi as $key => $klas) {
            if (str_starts_with($klas['prefix'], '5.2') && !$printedModal && ($totalBelanjaModalAwal > 0 || $totalBelanjaModalAkhir > 0)) {
                $this->writeBelanjaPerubahanGroupRow($sheet, $row++, ['5', '2'], 'BELANJA MODAL', $totalBelanjaModalAwal, $totalBelanjaModalAkhir, 'F8F9FA');
                $printedModal = true;
            }
            $itemsInKlas = $groupedByKlasifikasi[$key] ?? collect();
            if ($itemsInKlas->isEmpty()) {
                continue;
            }
            $subKlasAwal = (float) $itemsInKlas->flatten()->sum('jumlah_harga');
            $subKlasAkhir = (float) $itemsInKlas->flatten()->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga);
            $p = explode('.', $klas['prefix']);
            $label = trim((string) preg_replace('/^[0-9\.]+ - /', '', $klas['label']));
            $this->writeBelanjaPerubahanGroupRow($sheet, $row++, [$p[0] ?? '', $p[1] ?? '', $p[2] ?? ''], $label, $subKlasAwal, $subKlasAkhir, 'F1F3F5');

            foreach ($itemsInKlas as $items) {
                $subAwal = (float) $items->sum('jumlah_harga');
                $subAkhir = (float) $items->sum(fn ($it) => $it->jumlah_harga_perubahan ?? $it->jumlah_harga);
                $uraian = optional($items->first()?->akuns)->uraian ?: '-';
                $kodeRek = optional($items->first()?->akuns)->kode_rek ?? '';
                $parts = explode('.', (string) $kodeRek);
                $codeParts = [
                    $parts[0] ?? '', $parts[1] ?? '', $parts[2] ?? '',
                    $parts[3] ?? '', $parts[4] ?? '', implode('.', array_slice($parts, 5)),
                ];
                $this->writeBelanjaPerubahanGroupRow($sheet, $row++, $codeParts, $uraian, $subAwal, $subAkhir);

                foreach ($items as $item) {
                    $jumlahAwal = (float) $item->jumlah_harga;
                    $jumlahAkhir = (float) ($item->jumlah_harga_perubahan ?? $item->jumlah_harga);
                    $volAkhir = (float) ($item->jumlah_perubahan ?? $item->jumlah);
                    $satuanAkhir = (string) ($item->satuan_perubahan ?? $item->satuan);
                    $hargaAkhir = (float) ($item->harga_satuan_perubahan ?? $item->harga_satuan);

                    $itemText = (string) ($item->uraian_perubahan ?? $item->uraian);
                    if (!empty($item->spesifikasi)) {
                        $itemText .= "\nSpesifikasi: " . $item->spesifikasi;
                    }
                    $sheet->setCellValue("G{$row}", $itemText);
                    $sheet->getStyle("G{$row}")->getAlignment()->setWrapText(true);

                    $sheet->setCellValueExplicit("H{$row}", (float) $item->jumlah, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValue("I{$row}", (string) $item->satuan);
                    $sheet->getStyle("I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValueExplicit("J{$row}", (float) $item->harga_satuan, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->setCellValueExplicit("K{$row}", $jumlahAwal, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    $sheet->setCellValueExplicit("L{$row}", $volAkhir, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("L{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValue("M{$row}", $satuanAkhir);
                    $sheet->getStyle("M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->setCellValueExplicit("N{$row}", $hargaAkhir, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("N{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("N{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->setCellValueExplicit("O{$row}", $jumlahAkhir, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("O{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
                    $sheet->getStyle("O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    $sheet->setCellValueExplicit("P{$row}", $jumlahAkhir - $jumlahAwal, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("P{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT_PAREN);
                    $sheet->getStyle("P{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($itemText, 32));
                    $row++;
                }
            }
        }

        // Grand Total
        $sheet->mergeCells("A{$row}:J{$row}");
        $sheet->setCellValue("A{$row}", 'JUMLAH');
        $sheet->getStyle("A{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValueExplicit("K{$row}", $totalBelanjaAwal, DataType::TYPE_NUMERIC);
        $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->mergeCells("L{$row}:N{$row}");
        $sheet->setCellValueExplicit("O{$row}", $totalBelanjaAkhir, DataType::TYPE_NUMERIC);
        $sheet->getStyle("O{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValueExplicit("P{$row}", $totalBelanjaAkhir - $totalBelanjaAwal, DataType::TYPE_NUMERIC);
        $sheet->getStyle("P{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT_PAREN);
        $sheet->getStyle("P{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $this->styleHeaderRow($sheet, "A{$row}:P{$row}", 'F8F9FA', 9);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $this->applyTableGrid($sheet, "A{$bodyStart}:P{$row}", 9);

        $this->writeSignatureBlock(
            $sheet,
            $row + 2,
            'M',
            'P',
            'Kepala ' . $uptName,
            $penandatangan
        );

        $this->configurePageSetup($sheet, PageSetup::PAPERSIZE_LEGAL, true);
    }

    private function writeKopHeader(
        Worksheet $sheet,
        string $lastCol,
        string $logoFilename,
        array $headerLines,
        array $subTitleLines,
        string $logoMergeEndCol = 'B'
    ): int {
        $textStartCol = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($logoMergeEndCol) + 1);

        $sheet->mergeCells("A1:{$logoMergeEndCol}4");
        $sheet->mergeCells("{$textStartCol}1:{$lastCol}1");
        $sheet->mergeCells("{$textStartCol}2:{$lastCol}2");
        $sheet->mergeCells("{$textStartCol}3:{$lastCol}3");
        $sheet->mergeCells("{$textStartCol}4:{$lastCol}4");

        foreach ([1 => 11, 2 => 11, 3 => 12.5, 4 => 9.5] as $r => $size) {
            $sheet->setCellValue("{$textStartCol}{$r}", $headerLines[$r - 1] ?? '');
            $font = $sheet->getStyle("{$textStartCol}{$r}")->getFont();
            $font->setSize($size)->setBold($r <= 3);
            $sheet->getStyle("{$textStartCol}{$r}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getRowDimension($r)->setRowHeight($r === 3 ? 21 : 18);
        }

        $logoPath = public_path('images/' . $logoFilename);
        if (!is_file($logoPath)) {
            $logoPath = public_path('images/logo-pemkot.png');
        }
        if (is_file($logoPath)) {
            $drawing = new Drawing();
            $drawing->setName('Logo');
            $drawing->setPath($logoPath);
            $drawing->setHeight(62);
            $drawing->setCoordinates('A1');
            $drawing->setOffsetX(8);
            $drawing->setOffsetY(6);
            $drawing->setWorksheet($sheet);
        }

        $subStart = 5;
        $r = $subStart;
        foreach ($subTitleLines as $idx => $line) {
            $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
            $sheet->setCellValue("A{$r}", $line);
            $sheet->getStyle("A{$r}")->getFont()->setSize($idx === 0 ? 11 : 10)->setBold(true);
            $sheet->getStyle("A{$r}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($r)->setRowHeight(18);
            $r++;
        }

        // Outer border around Kop + top border separator above subtitle
        $sheet->getStyle("A1:{$lastCol}" . ($r - 1))->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$subStart}:{$lastCol}{$subStart}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);

        return $r;
    }

    private function writeCodeRow(
        Worksheet $sheet,
        int $row,
        array $codeParts,
        string $uraian,
        ?float $amount,
        string $format,
        bool $bold = false,
        ?string $fillHex = null,
        int $codeCols = 4
    ): void {
        for ($i = 0; $i < $codeCols; $i++) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $val = (string) ($codeParts[$i] ?? '');
            $sheet->setCellValueExplicit("{$col}{$row}", $val, DataType::TYPE_STRING);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $uraianCol = Coordinate::stringFromColumnIndex($codeCols + 1);
        $amountCol = Coordinate::stringFromColumnIndex($codeCols + 2);
        $sheet->setCellValue("{$uraianCol}{$row}", $uraian);
        $sheet->getStyle("{$uraianCol}{$row}")->getAlignment()->setWrapText(true);

        if ($amount !== null) {
            $sheet->setCellValueExplicit("{$amountCol}{$row}", $amount, DataType::TYPE_NUMERIC);
            $sheet->getStyle("{$amountCol}{$row}")->getNumberFormat()->setFormatCode($format);
            $sheet->getStyle("{$amountCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        if ($bold) {
            $sheet->getStyle("A{$row}:{$amountCol}{$row}")->getFont()->setBold(true);
        }
        if ($fillHex !== null) {
            $sheet->getStyle("A{$row}:{$amountCol}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($uraian, 48));
    }

    private function writeCodePerubahanRow(
        Worksheet $sheet,
        int $row,
        array $codeParts,
        string $uraian,
        ?float $sebelum,
        ?float $setelah,
        string $format,
        bool $bold = false,
        ?string $fillHex = null,
        ?string $diffFormat = null,
        int $codeCols = 4
    ): void {
        for ($i = 0; $i < $codeCols; $i++) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit("{$col}{$row}", (string) ($codeParts[$i] ?? ''), DataType::TYPE_STRING);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $uraianCol = Coordinate::stringFromColumnIndex($codeCols + 1);
        $colSeb = Coordinate::stringFromColumnIndex($codeCols + 2);
        $colSet = Coordinate::stringFromColumnIndex($codeCols + 3);
        $colSel = Coordinate::stringFromColumnIndex($codeCols + 4);

        $sheet->setCellValue("{$uraianCol}{$row}", $uraian);
        $sheet->getStyle("{$uraianCol}{$row}")->getAlignment()->setWrapText(true);

        if ($sebelum !== null && $setelah !== null) {
            $sheet->setCellValueExplicit("{$colSeb}{$row}", $sebelum, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("{$colSet}{$row}", $setelah, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("{$colSel}{$row}", $setelah - $sebelum, DataType::TYPE_NUMERIC);
            $sheet->getStyle("{$colSeb}{$row}:{$colSet}{$row}")->getNumberFormat()->setFormatCode($format);
            $sheet->getStyle("{$colSel}{$row}")->getNumberFormat()->setFormatCode($diffFormat ?? $format);
            $sheet->getStyle("{$colSeb}{$row}:{$colSel}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        if ($bold) {
            $sheet->getStyle("A{$row}:{$colSel}{$row}")->getFont()->setBold(true);
        }
        if ($fillHex !== null) {
            $sheet->getStyle("A{$row}:{$colSel}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($uraian, 42));
    }

    private function writeSummaryLabelRow(
        Worksheet $sheet,
        int $row,
        string $mergeStart,
        string $mergeEnd,
        string $labelCol,
        string $amountCol,
        string $label,
        float $amount,
        string $format,
        ?string $fillHex = null,
        bool $alignLabelLeft = false
    ): void {
        $sheet->mergeCells("{$mergeStart}{$row}:{$mergeEnd}{$row}");
        $sheet->setCellValue("{$labelCol}{$row}", $label);
        $sheet->getStyle("{$labelCol}{$row}")->getAlignment()
            ->setHorizontal($alignLabelLeft ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->setCellValueExplicit("{$amountCol}{$row}", $amount, DataType::TYPE_NUMERIC);
        $sheet->getStyle("{$amountCol}{$row}")->getNumberFormat()->setFormatCode($format);
        $sheet->getStyle("{$amountCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("{$mergeStart}{$row}:{$amountCol}{$row}")->getFont()->setBold(true);
        if ($fillHex !== null) {
            $sheet->getStyle("{$mergeStart}{$row}:{$amountCol}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight(20);
    }

    private function writeSummaryPerubahanRow(
        Worksheet $sheet,
        int $row,
        string $mergeStart,
        string $mergeEnd,
        string $labelCol,
        string $colSeb,
        string $colSet,
        string $colSel,
        string $label,
        float $sebelum,
        float $setelah,
        string $format,
        ?string $fillHex = null,
        ?string $diffFormat = null,
        bool $alignLabelLeft = false
    ): void {
        $sheet->mergeCells("{$mergeStart}{$row}:{$mergeEnd}{$row}");
        $sheet->setCellValue("{$labelCol}{$row}", $label);
        $sheet->getStyle("{$labelCol}{$row}")->getAlignment()
            ->setHorizontal($alignLabelLeft ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->setCellValueExplicit("{$colSeb}{$row}", $sebelum, DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit("{$colSet}{$row}", $setelah, DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit("{$colSel}{$row}", $setelah - $sebelum, DataType::TYPE_NUMERIC);
        $sheet->getStyle("{$colSeb}{$row}:{$colSet}{$row}")->getNumberFormat()->setFormatCode($format);
        $sheet->getStyle("{$colSel}{$row}")->getNumberFormat()->setFormatCode($diffFormat ?? $format);
        $sheet->getStyle("{$colSeb}{$row}:{$colSel}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("{$mergeStart}{$row}:{$colSel}{$row}")->getFont()->setBold(true);
        if ($fillHex !== null) {
            $sheet->getStyle("{$mergeStart}{$row}:{$colSel}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight(20);
    }

    private function writeBelanjaMurniGroupRow(Worksheet $sheet, int $row, array $codeParts, string $uraian, float $amount, ?string $fillHex = null): void
    {
        for ($i = 0; $i < 6; $i++) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit("{$col}{$row}", (string) ($codeParts[$i] ?? ''), DataType::TYPE_STRING);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->setCellValue("G{$row}", $uraian);
        $sheet->getStyle("G{$row}")->getAlignment()->setWrapText(true);
        $sheet->mergeCells("H{$row}:J{$row}");
        $sheet->setCellValueExplicit("K{$row}", $amount, DataType::TYPE_NUMERIC);
        $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A{$row}:K{$row}")->getFont()->setBold(true);
        if ($fillHex !== null) {
            $sheet->getStyle("A{$row}:K{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($uraian, 36));
    }

    private function writeBelanjaPerubahanGroupRow(Worksheet $sheet, int $row, array $codeParts, string $uraian, float $awal, float $akhir, ?string $fillHex = null): void
    {
        for ($i = 0; $i < 6; $i++) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit("{$col}{$row}", (string) ($codeParts[$i] ?? ''), DataType::TYPE_STRING);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->setCellValue("G{$row}", $uraian);
        $sheet->getStyle("G{$row}")->getAlignment()->setWrapText(true);
        $sheet->mergeCells("H{$row}:J{$row}");
        $sheet->setCellValueExplicit("K{$row}", $awal, DataType::TYPE_NUMERIC);
        $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->mergeCells("L{$row}:N{$row}");
        $sheet->setCellValueExplicit("O{$row}", $akhir, DataType::TYPE_NUMERIC);
        $sheet->getStyle("O{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT);
        $sheet->getStyle("O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValueExplicit("P{$row}", $akhir - $awal, DataType::TYPE_NUMERIC);
        $sheet->getStyle("P{$row}")->getNumberFormat()->setFormatCode(self::FMT_INT_PAREN);
        $sheet->getStyle("P{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A{$row}:P{$row}")->getFont()->setBold(true);
        if ($fillHex !== null) {
            $sheet->getStyle("A{$row}:P{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        }
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($uraian, 32));
    }

    private function writeSignatureBlock(
        Worksheet $sheet,
        int $startRow,
        string $colStart,
        string $colEnd,
        string $jabatanLine,
        mixed $penandatangan,
        string $extraLine = ''
    ): void {
        $tanggal = Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y');
        $lines = [
            "Sukabumi, {$tanggal}",
            $jabatanLine,
        ];
        if ($extraLine !== '') {
            $lines[] = $extraLine;
        }
        $row = $startRow;
        foreach ($lines as $line) {
            $sheet->mergeCells("{$colStart}{$row}:{$colEnd}{$row}");
            $sheet->setCellValue("{$colStart}{$row}", $line);
            $sheet->getStyle("{$colStart}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colStart}{$row}")->getFont()->setSize(10);
            $row++;
        }

        $row += 3;
        $sheet->mergeCells("{$colStart}{$row}:{$colEnd}{$row}");
        $sheet->setCellValue("{$colStart}{$row}", $penandatangan->kepala ?? 'Nama Lengkap');
        $sheet->getStyle("{$colStart}{$row}")->getFont()->setSize(10)->setBold(true)->setUnderline(true);
        $sheet->getStyle("{$colStart}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("{$colStart}{$row}:{$colEnd}{$row}");
        $sheet->setCellValue("{$colStart}{$row}", 'NIP. ' . ($penandatangan->nip_kapus ?? '_______________'));
        $sheet->getStyle("{$colStart}{$row}")->getFont()->setSize(10);
        $sheet->getStyle("{$colStart}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function styleHeaderRow(Worksheet $sheet, string $range, string $fillHex, float $fontSize): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setSize($fontSize);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fillHex);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function applyTableGrid(Worksheet $sheet, string $range, float $fontSize): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setSize($fontSize);
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function configurePageSetup(Worksheet $sheet, int $paperSize, bool $landscape): void
    {
        $setup = $sheet->getPageSetup();
        $setup->setPaperSize($paperSize);
        $setup->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
    }

    private function estimateRowHeight(string $text, int $wrapChars): float
    {
        $lines = 0;
        foreach (explode("\n", $text) as $segment) {
            $lines += max(1, (int) ceil(mb_strlen($segment) / max(1, $wrapChars)));
        }
        return max(19, $lines * 14.5 + 4);
    }

    private function belanjaKlasifikasi(): array
    {
        return [
            'belanja_pegawai'         => ['prefix' => '5.1.01', 'label' => '5.1.01 - Belanja Pegawai BLUD'],
            'belanja_barang_jasa'     => ['prefix' => '5.1.02', 'label' => '5.1.02 - Belanja Barang dan Jasa BLUD'],
            'belanja_modal_peralatan' => ['prefix' => '5.2.02', 'label' => '5.2.02 - Belanja Modal Peralatan dan Mesin BLUD'],
            'belanja_modal_gedung'    => ['prefix' => '5.2.03', 'label' => '5.2.03 - Belanja Modal Gedung dan Bangunan BLUD'],
            'belanja_modal_jalan'     => ['prefix' => '5.2.04', 'label' => '5.2.04 - Belanja Modal Jalan, Jaringan dan Irigasi BLUD'],
        ];
    }

    private function groupBelanjaByKlasifikasi($grouped, array $klasifikasi): array
    {
        $groupedByKlasifikasi = [];
        foreach ($klasifikasi as $key => $klas) {
            $groupedByKlasifikasi[$key] = $grouped->filter(
                fn ($items, $akunId) => str_starts_with((string) $akunId, $klas['prefix'])
            );
        }
        return $groupedByKlasifikasi;
    }

    private function aggregateRingkasanByPrefix($groupedData, bool $isBelanja, bool $isPerubahan): array
    {
        $aggregated = [];
        foreach ($groupedData as $items) {
            foreach ($items as $item) {
                if ($isBelanja) {
                    $kodeFull = optional($item->akuns)->kode_rek ?? '';
                    $sebelum = (float) $item->jumlah_harga;
                    $setelah = $isPerubahan ? (float) ($item->proposed_jumlah_harga ?? $item->jumlah_harga) : $sebelum;
                } else {
                    $kodeFull = (string) $item->kode_rek;
                    $sebelum = (float) $item->jumlah;
                    $setelah = $isPerubahan ? (float) ($item->jumlah_perubahan ?? $item->jumlah) : $sebelum;
                }
                if ($kodeFull === '') {
                    continue;
                }
                $parts = explode('.', $kodeFull);
                $prefix2 = implode('.', array_slice($parts, 0, 2));
                $prefix3 = implode('.', array_slice($parts, 0, 3));

                if (!isset($aggregated[$prefix2])) {
                    $label2 = match ($prefix2) {
                        '5.1' => 'BELANJA OPERASI',
                        '5.2' => 'BELANJA MODAL',
                        '5.3' => 'BELANJA TAK TERDUGA',
                        '5.4' => 'BELANJA TRANSFER',
                        '4.1' => 'JASA LAYANAN',
                        '4.2' => 'HIBAH',
                        '4.3' => 'HASIL KERJASAMA',
                        '4.4' => 'APBD',
                        '4.5' => 'Lain-lain Pendapatan BLUD yang Sah',
                        '6.1' => 'PENERIMAAN PEMBIAYAAN',
                        '6.2' => 'PENGELUARAN PEMBIAYAAN',
                        default => 'AKUMULASI ' . $prefix2,
                    };
                    $aggregated[$prefix2] = [
                        'kode_rek' => $prefix2,
                        'parts' => array_slice($parts, 0, 2),
                        'uraian' => $label2,
                        'jumlah' => 0.0,
                        'jumlah_sebelum' => 0.0,
                        'jumlah_setelah' => 0.0,
                        'children' => [],
                    ];
                }

                if (!isset($aggregated[$prefix2]['children'][$prefix3])) {
                    $label3 = match ($prefix3) {
                        '5.1.01' => 'Belanja Pegawai BLUD',
                        '5.1.02' => 'Belanja Barang dan Jasa BLUD',
                        '5.2.02' => 'Belanja Modal Peralatan dan Mesin BLUD',
                        '5.2.03' => 'Belanja Modal Gedung dan Bangunan BLUD',
                        '5.2.04' => 'Belanja Modal Jalan, Jaringan dan Irigasi BLUD',
                        '4.1.02' => 'Retribusi Daerah',
                        '4.1.04' => 'Lain-lain PAD yang Sah',
                        default => match (true) {
                            $prefix2 === '4.1' => 'Jasa Layanan BLUD',
                            $prefix2 === '4.2' => 'Hibah BLUD',
                            $prefix2 === '4.3' => 'Hasil Kerjasama BLUD',
                            $prefix2 === '4.4' => 'APBD BLUD',
                            $prefix2 === '4.5' => 'Lain-lain Pendapatan BLUD yang Sah',
                            $prefix2 === '6.1' => 'Penerimaan Pembiayaan BLUD',
                            $prefix2 === '6.2' => 'Pengeluaran Pembiayaan BLUD',
                            default => 'Akumulasi ' . $prefix3,
                        },
                    };
                    $aggregated[$prefix2]['children'][$prefix3] = [
                        'kode_rek' => $prefix3,
                        'parts' => array_slice($parts, 0, 3),
                        'uraian' => $label3,
                        'jumlah' => 0.0,
                        'jumlah_sebelum' => 0.0,
                        'jumlah_setelah' => 0.0,
                    ];
                }

                $val = $isPerubahan ? $setelah : $sebelum;
                $aggregated[$prefix2]['jumlah'] += $val;
                $aggregated[$prefix2]['jumlah_sebelum'] += $sebelum;
                $aggregated[$prefix2]['jumlah_setelah'] += $setelah;
                $aggregated[$prefix2]['children'][$prefix3]['jumlah'] += $val;
                $aggregated[$prefix2]['children'][$prefix3]['jumlah_sebelum'] += $sebelum;
                $aggregated[$prefix2]['children'][$prefix3]['jumlah_setelah'] += $setelah;
            }
        }

        ksort($aggregated);
        foreach ($aggregated as &$group) {
            ksort($group['children']);
        }
        return $aggregated;
    }

    private function safeFilename(string $name): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9\-_]+/', '_', $name), '_') ?: 'BLUD';
    }

    private function streamDownload(Spreadsheet $spreadsheet, string $filename): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'rba_xlsx_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
