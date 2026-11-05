<?php

namespace Tests\Unit;

use App\Libraries\Llm\GeminiProvider;
use App\Libraries\Llm\Exceptions\ProviderUnavailableException;
use App\Libraries\Llm\Exceptions\SchemaValidationException;
use CodeIgniter\Test\CIUnitTestCase;

class GeminiProviderTest extends CIUnitTestCase
{
    public function testMissingApiKeyThrowsException()
    {
        $this->expectException(ProviderUnavailableException::class);
        $provider = new GeminiProvider('', 'gemini-1.5-flash');
        $provider->generate('Halo Gemini');
    }

    public function testSuccessfulJsonResponse()
    {
        $mockJson = json_encode([
            'summary'     => 'Liburan seru ke Bali',
            'itinerary'   => [],
            'worst_cases' => [],
            'packing'     => [],
        ]);

        $mockResponseBody = json_encode([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $mockJson]
                        ]
                    ]
                ]
            ],
            'usageMetadata' => [
                'promptTokenCount'     => 120,
                'candidatesTokenCount' => 250,
            ]
        ]);

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) use ($mockResponseBody) {
                return [
                    'statusCode' => 200,
                    'body'       => $mockResponseBody,
                    'error'      => '',
                ];
            }
        );

        $res = $provider->generate('Buatkan itinerary Bali');
        $this->assertEquals('gemini', $res['provider']);
        $this->assertEquals('gemini-1.5-flash', $res['model']);
        $this->assertEquals('Liburan seru ke Bali', $res['parsed_json']['summary']);
        $this->assertEquals(120, $res['prompt_tokens']);
        $this->assertEquals(250, $res['completion_tokens']);
    }

    public function testMarkdownWrappedJsonResponse()
    {
        $innerJson = '{"summary":"Yogyakarta Santai","itinerary":[],"worst_cases":[],"packing":[]}';
        $wrappedText = "```json\n" . $innerJson . "\n```";

        $mockResponseBody = json_encode([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $wrappedText]
                        ]
                    ]
                ]
            ]
        ]);

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) use ($mockResponseBody) {
                return [
                    'statusCode' => 200,
                    'body'       => $mockResponseBody,
                    'error'      => '',
                ];
            }
        );

        $res = $provider->generate('Buatkan itinerary Jogja');
        $this->assertEquals('Yogyakarta Santai', $res['parsed_json']['summary']);
    }

    public function testHttp429ThrowsProviderUnavailable()
    {
        $this->expectException(ProviderUnavailableException::class);
        $this->expectExceptionMessage('Batas laju Gemini (HTTP 429 Too Many Requests) tercapai.');

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) {
                return [
                    'statusCode' => 429,
                    'body'       => '{"error": {"message": "Resource has been exhausted (e.g. check quota)."}}',
                    'error'      => '',
                ];
            }
        );

        $provider->generate('Test rate limit');
    }

    public function testHttp500ThrowsProviderUnavailable()
    {
        $this->expectException(ProviderUnavailableException::class);

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) {
                return [
                    'statusCode' => 500,
                    'body'       => '{"error": {"message": "Internal server error occurred."}}',
                    'error'      => '',
                ];
            }
        );

        $provider->generate('Test server error');
    }

    public function testNetworkCurlErrorThrowsProviderUnavailable()
    {
        $this->expectException(ProviderUnavailableException::class);
        $this->expectExceptionMessage('Koneksi Gemini gagal: Connection timed out after 30000 milliseconds');

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) {
                return [
                    'statusCode' => 0,
                    'body'       => '',
                    'error'      => 'Connection timed out after 30000 milliseconds',
                ];
            }
        );

        $provider->generate('Test timeout');
    }

    public function testMalformedJsonInResponseThrowsSchemaValidationException()
    {
        $this->expectException(SchemaValidationException::class);

        $mockResponseBody = json_encode([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Bukan JSON sama sekali, hanya teks biasa']
                        ]
                    ]
                ]
            ]
        ]);

        $provider = new GeminiProvider(
            'fake-test-key-12345',
            'gemini-1.5-flash',
            30,
            0.3,
            4096,
            function ($url, $payload, $timeout) use ($mockResponseBody) {
                return [
                    'statusCode' => 200,
                    'body'       => $mockResponseBody,
                    'error'      => '',
                ];
            }
        );

        $provider->generate('Test malformed');
    }
}
