<?php

namespace Tests\Unit;

use App\Libraries\Export\ExcelExporter;
use App\Libraries\Export\PdfExporter;
use CodeIgniter\Test\CIUnitTestCase;

class ExportTest extends CIUnitTestCase
{
    public function testPdfExportGeneratesBinaryPdf()
    {
        $exporter = new PdfExporter();
        $trip = [
            'destination'  => 'Yogyakarta',
            'start_date'   => '2026-11-10',
            'end_date'     => '2026-11-12',
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
        ];
        $version = [
            'version_no' => 1,
            'source'     => 'llm',
            'model'      => 'gemini-1.5-flash',
            'summary'    => 'Liburan seru ke Jogja',
        ];
        $itinerary = [
            [
                'day'            => 1,
                'time'           => '09:00',
                'title'          => 'Sarapan Gudeg',
                'location'       => 'Wijilan',
                'category'       => 'food',
                'estimated_cost' => 35000,
                'notes'          => 'Enak dan murah',
            ],
        ];
        $worstCases = [
            [
                'scenario'    => 'Hujan',
                'impact'      => 'Basah',
                'backup_plan' => 'Bawa payung',
            ],
        ];
        $packing = [
            ['category' => 'Pakaian', 'item_name' => 'Jaket'],
        ];
        $spending = [
            ['category' => 'food', 'total_amount' => 35000],
        ];

        $pdf = $exporter->generate($trip, $version, $itinerary, $worstCases, $packing, $spending);

        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function testExcelExportGeneratesBinaryXlsx()
    {
        $exporter = new ExcelExporter();
        $trip = [
            'destination'  => 'Bandung',
            'start_date'   => '2026-12-01',
            'end_date'     => '2026-12-02',
            'budget'       => 1500000,
            'currency'     => 'IDR',
            'people_count' => 1,
        ];
        $version = [
            'version_no' => 1,
            'source'     => 'llm',
            'model'      => 'mock',
            'summary'    => 'Jalan-jalan ke Bandung',
        ];
        $itinerary = [
            [
                'day'            => 1,
                'time'           => '10:00',
                'title'          => 'Jalan Braga',
                'location'       => 'Braga',
                'category'       => 'attraction',
                'estimated_cost' => 25000,
                'notes'          => null,
            ],
        ];
        $worstCases = [
            ['scenario' => 'Macet', 'impact' => 'Terlambat', 'backup_plan' => 'Gunakan motor'],
        ];
        $packing = [
            ['category' => 'Elektronik', 'item_name' => 'Kamera'],
        ];
        $spending = [
            ['category' => 'attraction', 'total_amount' => 25000],
        ];

        $xlsx = $exporter->generate($trip, $version, $itinerary, $worstCases, $packing, $spending);

        $this->assertNotEmpty($xlsx);
        // XLSX starts with PK (zip format header)
        $this->assertStringStartsWith('PK', $xlsx);
    }
}
