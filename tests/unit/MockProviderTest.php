<?php

namespace Tests\Unit;

use App\Libraries\Llm\MockProvider;
use App\Libraries\Llm\ResponseValidator;
use CodeIgniter\Test\CIUnitTestCase;

class MockProviderTest extends CIUnitTestCase
{
    public function testMockReturnsValidStructure()
    {
        $mock = new MockProvider();
        $validator = new ResponseValidator();

        $prompt = "Destinasi: Bandung\nPeriode: 2026-12-01 s/d 2026-12-03 (3 hari)\nTotal Anggaran: IDR 2.000.000";
        $result = $mock->generate($prompt);

        $this->assertSame('mock', $result['provider']);
        $this->assertNotEmpty($result['parsed_json']);
        $this->assertTrue($validator->validate($result['parsed_json'], 3));
    }
}
