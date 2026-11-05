<?php

namespace App\Libraries\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ExcelExporter
{
    /**
     * Generate XLSX binary content for a trip version.
     *
     * @param array $trip
     * @param array $version
     * @param array $itinerary
     * @param array $worstCases
     * @param array $packing
     * @param array $spending
     * @return string
     */
    public function generate(array $trip, array $version, array $itinerary, array $worstCases, array $packing, array $spending): string
    {
        $spreadsheet = new Spreadsheet();

        // 1. Sheet: Itinerary
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Itinerary');

        // Header info
        $sheet->setCellValueExplicit('A1', 'KELANA - RENCANA PERJALANAN', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', 'Destinasi: ' . $trip['destination'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A3', 'Periode: ' . $trip['start_date'] . ' s/d ' . $trip['end_date'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A4', 'Anggaran: ' . $trip['currency'] . ' ' . number_format((float)$trip['budget'], 0, ',', '.'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A5', 'Jumlah Orang: ' . $trip['people_count'], DataType::TYPE_STRING);

        $headers = ['Hari', 'Waktu', 'Kegiatan', 'Lokasi', 'Kategori', 'Estimasi Biaya (' . $trip['currency'] . ')', 'Catatan'];
        $colIndex = 1;
        foreach ($headers as $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex++);
            $sheet->setCellValueExplicit($colLetter . '7', $h, DataType::TYPE_STRING);
        }

        $row = 8;
        foreach ($itinerary as $item) {
            $sheet->setCellValueExplicit('A' . $row, (string) $item['day'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B' . $row, (string) $item['time'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $row, (string) $item['title'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $row, (string) $item['location'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $row, (string) $item['category'], DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $row, (float) $item['estimated_cost']);
            $sheet->setCellValueExplicit('G' . $row, (string) ($item['notes'] ?? ''), DataType::TYPE_STRING);
            $row++;
        }

        // Auto-fit columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // 2. Sheet: Worst Cases
        $worstSheet = $spreadsheet->createSheet();
        $worstSheet->setTitle('Worst Cases');
        $worstSheet->setCellValueExplicit('A1', 'Skenario Risiko', DataType::TYPE_STRING);
        $worstSheet->setCellValueExplicit('B1', 'Dampak', DataType::TYPE_STRING);
        $worstSheet->setCellValueExplicit('C1', 'Rencana Cadangan (Backup Plan)', DataType::TYPE_STRING);

        $wRow = 2;
        foreach ($worstCases as $wc) {
            $worstSheet->setCellValueExplicit('A' . $wRow, (string) $wc['scenario'], DataType::TYPE_STRING);
            $worstSheet->setCellValueExplicit('B' . $wRow, (string) $wc['impact'], DataType::TYPE_STRING);
            $worstSheet->setCellValueExplicit('C' . $wRow, (string) $wc['backup_plan'], DataType::TYPE_STRING);
            $wRow++;
        }
        foreach (range('A', 'C') as $col) {
            $worstSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // 3. Sheet: Packing
        $packingSheet = $spreadsheet->createSheet();
        $packingSheet->setTitle('Smart Packing');
        $packingSheet->setCellValueExplicit('A1', 'Kategori', DataType::TYPE_STRING);
        $packingSheet->setCellValueExplicit('B1', 'Nama Barang', DataType::TYPE_STRING);

        $pRow = 2;
        foreach ($packing as $pi) {
            $packingSheet->setCellValueExplicit('A' . $pRow, (string) $pi['category'], DataType::TYPE_STRING);
            $packingSheet->setCellValueExplicit('B' . $pRow, (string) $pi['item_name'], DataType::TYPE_STRING);
            $pRow++;
        }
        foreach (range('A', 'B') as $col) {
            $packingSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // 4. Sheet: Spending
        $spendingSheet = $spreadsheet->createSheet();
        $spendingSheet->setTitle('Spending Rekap');
        $spendingSheet->setCellValueExplicit('A1', 'Kategori', DataType::TYPE_STRING);
        $spendingSheet->setCellValueExplicit('B1', 'Total Biaya (' . $trip['currency'] . ')', DataType::TYPE_STRING);

        $sRow = 2;
        $totalSpent = 0;
        foreach ($spending as $sp) {
            $spendingSheet->setCellValueExplicit('A' . $sRow, (string) ucfirst($sp['category']), DataType::TYPE_STRING);
            $spendingSheet->setCellValue('B' . $sRow, (float) $sp['total_amount']);
            $totalSpent += (float) $sp['total_amount'];
            $sRow++;
        }
        $spendingSheet->setCellValueExplicit('A' . $sRow, 'TOTAL PENGELUARAN', DataType::TYPE_STRING);
        $spendingSheet->setCellValue('B' . $sRow, $totalSpent);

        foreach (range('A', 'B') as $col) {
            $spendingSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean();
    }
}
