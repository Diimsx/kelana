<?php

namespace Tests\Unit;

use App\Libraries\Llm\LlmService;
use App\Libraries\Llm\MockProvider;
use App\Libraries\Llm\GeminiProvider;
use App\Libraries\Llm\ResponseValidator;
use App\Libraries\SpendingCalculator;
use App\Libraries\FileLock;
use App\Libraries\Llm\Exceptions\ProviderUnavailableException;
use CodeIgniter\Test\CIUnitTestCase;

class LlmServiceTest extends CIUnitTestCase
{
    public function testGenerateWithMockProviderFallbackWhenGeminiUnavailable()
    {
        $failingGemini = new GeminiProvider(
            'fake-key',
            'gemini-1.5-flash',
            10,
            0.3,
            2048,
            function () {
                throw new ProviderUnavailableException('Koneksi timeout');
            }
        );

        $mockProvider = new MockProvider();
        $service = new LlmService(
            null,
            null,
            null,
            null,
            $failingGemini,
            $mockProvider
        );

        $tripData = [
            'destination'   => 'Lombok',
            'duration_days' => 2,
            'budget'        => 3000000,
            'currency'      => 'IDR',
            'people_count'  => 2,
            'style'         => 'santai',
            'notes'         => 'Pantai',
        ];

        $res = $service->generate($tripData);

        $this->assertTrue($res['success']);
        $this->assertTrue($res['is_fallback']);
        $this->assertStringContainsString('Gemini tidak dapat dijangkau', $res['fallback_reason']);
        $this->assertEquals('mock', $res['provider']);
        $this->assertNotEmpty($res['data']['itinerary']);
        $this->assertNotEmpty($res['spending']['categories']);
        $this->assertGreaterThan(0, $res['spending']['total']);
    }

    public function testGenerateRevisionWithMock()
    {
        $failingGemini = new GeminiProvider(
            'fake-key',
            'gemini-1.5-flash',
            10,
            0.3,
            2048,
            function () {
                throw new ProviderUnavailableException('Koneksi 429');
            }
        );

        $mockProvider = new MockProvider();
        $service = new LlmService(
            null,
            null,
            null,
            null,
            $failingGemini,
            $mockProvider
        );

        $currentData = [
            'destination'   => 'Bandung',
            'duration_days' => 1,
            'summary'       => 'Liburan singkat',
            'itinerary'     => [
                [
                    'day'            => 1,
                    'time'           => '10:00',
                    'title'          => 'Kawah Putih',
                    'location'       => 'Ciwidey',
                    'category'       => 'attraction',
                    'estimated_cost' => 50000,
                    'notes'          => 'Bawa jaket',
                ]
            ],
            'worst_cases'   => [],
            'packing'       => [],
        ];

        $res = $service->generateRevision($currentData, 'Tolong tambahkan makan siang');

        $this->assertTrue($res['success']);
        $this->assertTrue($res['is_fallback']);
        $this->assertEquals('mock', $res['provider']);
        $this->assertNotEmpty($res['spending']['categories']);
    }
}
