<?php

namespace Tests\Unit;

use App\Libraries\Llm\ResponseValidator;
use CodeIgniter\Test\CIUnitTestCase;

class ResponseValidatorTest extends CIUnitTestCase
{
    protected ResponseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ResponseValidator();
    }

    public function testValidDataPasses()
    {
        $validData = [
            'summary'     => 'Liburan santai di Yogyakarta.',
            'itinerary'   => [
                [
                    'day'            => 1,
                    'time'           => '09:00',
                    'title'          => 'Sarapan Gudeg Yu Djum',
                    'location'       => 'Jl. Wijilan',
                    'category'       => 'food',
                    'estimated_cost' => 35000,
                    'notes'          => 'Pilih gudeg basah atau kering sesuai selera.',
                ],
                [
                    'day'            => 1,
                    'time'           => '13:00',
                    'title'          => 'Kraton Yogyakarta',
                    'location'       => 'Kraton',
                    'category'       => 'attraction',
                    'estimated_cost' => 20000,
                    'notes'          => 'Gunakan pemandu lokal.',
                ],
            ],
            'worst_cases' => [
                [
                    'scenario'    => 'Hujan deras',
                    'impact'      => 'Aktivitas luar basah',
                    'backup_plan' => 'Beralih ke mall atau museum indoor',
                ],
            ],
            'packing'     => [
                ['category' => 'Pakaian', 'item_name' => 'Baju katun adem'],
            ],
        ];

        $this->assertTrue($this->validator->validate($validData, 1));
        $this->assertEmpty($this->validator->getErrors());
    }

    public function testMissingTopLevelKeyFails()
    {
        $invalid = [
            'summary'   => 'Test',
            'itinerary' => [],
            // missing worst_cases and packing
        ];

        $this->assertFalse($this->validator->validate($invalid));
        $this->assertNotEmpty($this->validator->getErrors());
    }

    public function testInvalidTimeFormatFails()
    {
        $data = [
            'summary'     => 'Test',
            'itinerary'   => [
                [
                    'day'            => 1,
                    'time'           => '9am', // Invalid format
                    'title'          => 'Test',
                    'location'       => 'Test',
                    'category'       => 'food',
                    'estimated_cost' => 10000,
                ],
            ],
            'worst_cases' => [
                ['scenario' => 'A', 'backup_plan' => 'B'],
            ],
            'packing'     => [
                ['category' => 'A', 'item_name' => 'B'],
            ],
        ];

        $this->assertFalse($this->validator->validate($data, 1));
        $this->assertStringContainsString('Format jam', implode(' ', $this->validator->getErrors()));
    }
}
