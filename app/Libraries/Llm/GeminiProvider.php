<?php

namespace App\Libraries\Llm;

use App\Libraries\Llm\Exceptions\ProviderUnavailableException;
use App\Libraries\Llm\Exceptions\SchemaValidationException;

class GeminiProvider implements LlmProviderInterface
{
    protected string $apiKey;
    protected string $model;
    protected int $timeout;
    protected float $temperature;
    protected int $maxOutputTokens;
    protected $httpHandler = null;

    public function __construct(
        ?string $apiKey = null,
        string $model = 'gemini-3.5-flash-lite',
        int $timeout = 60,
        float $temperature = 0.3,
        int $maxOutputTokens = 4096,
        ?callable $httpHandler = null
    ) {
        $this->apiKey = $apiKey ?? (string) (getenv('llm.gemini.apiKey') ?: config('App')->geminiApiKey ?? '');
        $this->model = $model ?: (getenv('llm.gemini.model') ?: 'gemini-3.5-flash-lite');
        $this->timeout = $timeout ?: (int) (getenv('llm.gemini.timeout') ?: 60);
        $this->temperature = $temperature ?: (float) (getenv('llm.gemini.temperature') ?: 0.3);
        $this->maxOutputTokens = $maxOutputTokens ?: (int) (getenv('llm.gemini.maxOutputTokens') ?: 4096);
        $this->httpHandler = $httpHandler;
    }

    public function generate(string $prompt, array $options = []): array
    {
        if (empty(trim($this->apiKey))) {
            throw new ProviderUnavailableException('Kunci API Gemini (llm.gemini.apiKey) belum diatur.');
        }

        $startTime = microtime(true);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'      => $this->temperature,
                'maxOutputTokens'  => $this->maxOutputTokens,
                'responseMimeType' => 'application/json',
            ],
        ];

        if ($this->httpHandler !== null) {
            $resp = ($this->httpHandler)($url, $payload, $this->timeout);
            $httpCode = $resp['statusCode'] ?? 200;
            $responseBody = $resp['body'] ?? '';
            $curlError = $resp['error'] ?? '';
        } else {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $this->timeout,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-goog-api-key: ' . $this->apiKey,
                ],
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $responseBody = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
        }

        $durationMs = (int) round((microtime(true) - $startTime) * 1000);

        if ($curlError) {
            throw new ProviderUnavailableException("Koneksi Gemini gagal: {$curlError}");
        }

        if ($httpCode === 429) {
            throw new ProviderUnavailableException('Batas laju Gemini (HTTP 429 Too Many Requests) tercapai.');
        }

        if ($httpCode !== 200 || ! $responseBody) {
            $errDetail = '';
            if ($responseBody) {
                $errJson = json_decode($responseBody, true);
                $errDetail = $errJson['error']['message'] ?? $responseBody;
            }
            throw new ProviderUnavailableException("Gemini API mengembalikan kode HTTP {$httpCode}: {$errDetail}");
        }

        $result = json_decode($responseBody, true);
        if (! isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            throw new SchemaValidationException('Respon Gemini tidak memiliki bagian candidates/content/text.');
        }

        $rawText = trim($result['candidates'][0]['content']['parts'][0]['text']);

        // Clean potential markdown wrap
        if (str_starts_with($rawText, '```json')) {
            $rawText = preg_replace('/^```json\s*/', '', $rawText);
            $rawText = preg_replace('/\s*```$/', '', $rawText);
        } elseif (str_starts_with($rawText, '```')) {
            $rawText = preg_replace('/^```\s*/', '', $rawText);
            $rawText = preg_replace('/\s*```$/', '', $rawText);
        }

        $parsedJson = json_decode($rawText, true);
        if ($parsedJson === null) {
            throw new SchemaValidationException('Teks respon Gemini bukan JSON valid: ' . json_last_error_msg());
        }

        $promptTokens = $result['usageMetadata']['promptTokenCount'] ?? 0;
        $completionTokens = $result['usageMetadata']['candidatesTokenCount'] ?? 0;

        return [
            'raw_text'          => $rawText,
            'parsed_json'       => $parsedJson,
            'prompt_tokens'     => $promptTokens,
            'completion_tokens' => $completionTokens,
            'duration_ms'       => $durationMs,
            'provider'          => $this->getProviderName(),
            'model'             => $this->getModelName(),
        ];
    }

    public function getProviderName(): string
    {
        return 'gemini';
    }

    public function getModelName(): string
    {
        return $this->model;
    }
}
