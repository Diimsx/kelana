<?php

namespace App\Commands;

use App\Libraries\Llm\GeminiProvider;
use App\Libraries\Llm\MockProvider;
use App\Libraries\Llm\PromptBuilder;
use App\Libraries\Llm\ResponseValidator;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Exception;

class LlmPing extends BaseCommand
{
    protected $group       = 'Kelana';
    protected $name        = 'llm:ping';
    protected $description = 'Periksa koneksi, kunci API, dan uji generate LLM Gemini atau Mock.';

    public function run(array $params)
    {
        CLI::write("=== KELANA LLM DIAGNOSTIC & PING ===", 'yellow');

        $apiKey = (string) (getenv('llm.gemini.apiKey') ?: '');
        $model = (string) (getenv('llm.gemini.model') ?: 'gemini-3.5-flash-lite');

        CLI::write("Model Terkonfigurasi: {$model}", 'cyan');
        CLI::write("Status API Key: " . (! empty($apiKey) ? '[TERISI - ' . substr($apiKey, 0, 6) . '...' . substr($apiKey, -4) . ']' : '[KOSONG / BELUM DIATUR]'), ! empty($apiKey) ? 'green' : 'red');

        $promptBuilder = new PromptBuilder();
        $validator = new ResponseValidator();

        $sampleTrip = [
            'destination'   => 'Yogyakarta & Magelang',
            'start_date'    => date('Y-m-d', strtotime('+7 days')),
            'end_date'      => date('Y-m-d', strtotime('+13 days')),
            'duration_days' => 7,
            'budget'        => 5000000,
            'currency'      => 'IDR',
            'people_count'  => 2,
            'filters'       => [
                'style'   => ['Budaya & Sejarah', 'Kuliner'],
                'pace'    => 'Sedang',
                'dietary' => ['Halal'],
            ],
            'notes'         => 'Uji benchmark UAS 7 hari',
        ];

        $prompt = $promptBuilder->buildGeneratePrompt($sampleTrip);

        if (! empty($apiKey)) {
            CLI::write("\n[1/2] Mencoba panggilan ke Gemini API ({$model})...", 'cyan');
            try {
                $gemini = new GeminiProvider($apiKey, $model);
                $start = microtime(true);
                $res = $gemini->generate($prompt);
                $duration = (int) round((microtime(true) - $start) * 1000);

                $isValid = $validator->validate($res['parsed_json'], 7);

                CLI::write("✔ Gemini API Berhasil!", 'green');
                CLI::write("- Durasi: {$duration} ms (" . round($duration / 1000, 2) . " detik)");
                CLI::write("- Prompt Tokens: {$res['prompt_tokens']}");
                CLI::write("- Completion Tokens: {$res['completion_tokens']}");
                CLI::write("- Validasi Skema 7 Hari: " . ($isValid ? 'LOLOS (100%)' : 'GAGAL: ' . implode(', ', $validator->getErrors())), $isValid ? 'green' : 'red');
            } catch (Exception $e) {
                CLI::write("✖ Gemini Gagal: " . $e->getMessage(), 'red');
                CLI::write("Menguji fallback MockProvider...", 'yellow');
            }
        } else {
            CLI::write("\n[1/2] API Key Gemini tidak terisi, melewati tes Gemini langsung ke MockProvider.", 'yellow');
        }

        CLI::write("\n[2/2] Menguji MockProvider (Jaring Pengaman Demo UAS)...", 'cyan');
        $mock = new MockProvider();
        $start = microtime(true);
        $mockRes = $mock->generate($prompt);
        $duration = (int) round((microtime(true) - $start) * 1000);
        $isValidMock = $validator->validate($mockRes['parsed_json'], 7);

        CLI::write("✔ MockProvider Berhasil!", 'green');
        CLI::write("- Durasi: {$duration} ms");
        CLI::write("- Validasi Skema 7 Hari: " . ($isValidMock ? 'LOLOS (100%)' : 'GAGAL'), $isValidMock ? 'green' : 'red');

        CLI::write("\nDiagnostik Selesai. Sistem siap digunakan.", 'green');
    }
}
