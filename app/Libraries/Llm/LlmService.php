<?php

namespace App\Libraries\Llm;

use App\Libraries\FileLock;
use App\Libraries\SpendingCalculator;
use App\Libraries\Llm\Exceptions\ProviderUnavailableException;
use App\Libraries\Llm\Exceptions\SchemaValidationException;
use Exception;

class LlmService
{
    protected PromptBuilder $promptBuilder;
    protected ResponseValidator $validator;
    protected SpendingCalculator $calculator;
    protected FileLock $fileLock;
    protected LlmProviderInterface $geminiProvider;
    protected LlmProviderInterface $mockProvider;

    public function __construct(
        ?PromptBuilder $promptBuilder = null,
        ?ResponseValidator $validator = null,
        ?SpendingCalculator $calculator = null,
        ?FileLock $fileLock = null,
        ?LlmProviderInterface $geminiProvider = null,
        ?LlmProviderInterface $mockProvider = null
    ) {
        $this->promptBuilder  = $promptBuilder ?? new PromptBuilder();
        $this->validator      = $validator ?? new ResponseValidator();
        $this->calculator     = $calculator ?? new SpendingCalculator();
        $this->fileLock       = $fileLock ?? new FileLock();
        $this->geminiProvider = $geminiProvider ?? new GeminiProvider();
        $this->mockProvider   = $mockProvider ?? new MockProvider();
    }

    /**
     * Get remaining daily quota for user.
     *
     * @param int $userId
     * @return array{
     *     quota_limit: int,
     *     used: int,
     *     remaining: int,
     *     resets_at: string
     * }
     */
    public function getQuotaStatus(int $userId): array
    {
        $db = \Config\Database::connect();
        $quotaSetting = $db->table('settings')->where('class', 'Kelana')->where('key', 'daily_quota')->get()->getRow();
        $limit = $quotaSetting ? (int) $quotaSetting->value : 5;

        $today = date('Y-m-d 00:00:00');
        $used = $db->table('llm_logs')
            ->where('user_id', $userId)
            ->where('provider', 'gemini')
            ->where('status', 'success')
            ->where('created_at >=', $today)
            ->countAllResults();

        $remaining = max(0, $limit - $used);

        return [
            'quota_limit' => $limit,
            'used'        => $used,
            'remaining'   => $remaining,
            'resets_at'   => '00:00 WIB',
        ];
    }

    /**
     * Generate full travel itinerary with fallback and spending calculation.
     *
     * @param array    $tripData
     * @param int|null $userId
     * @param int|null $tripId
     * @return array{
     *     success: bool,
     *     data: array,
     *     spending: array,
     *     provider: string,
     *     model: string,
     *     is_fallback: bool,
     *     fallback_reason: string|null,
     *     error: string|null
     * }
     */
    public function generate(array $tripData, ?int $userId = null, ?int $tripId = null): array
    {
        $lockKey = 'generate_' . ($userId ? "user_{$userId}" : "trip_{$tripId}");
        if (! $this->fileLock->acquire($lockKey)) {
            return [
                'success'         => false,
                'data'            => [],
                'spending'        => [],
                'provider'        => 'unknown',
                'model'           => 'unknown',
                'is_fallback'     => false,
                'fallback_reason' => null,
                'error'           => 'Proses generate lain sedang berlangsung. Mohon tunggu beberapa saat.',
            ];
        }

        try {
            // Check quota if user provided
            if ($userId) {
                $quota = $this->getQuotaStatus($userId);
                if ($quota['remaining'] <= 0) {
                    return [
                        'success'         => false,
                        'data'            => [],
                        'spending'        => [],
                        'provider'        => 'none',
                        'model'           => 'none',
                        'is_fallback'     => false,
                        'fallback_reason' => null,
                        'error'           => "Kuota harian Anda telah habis ({$quota['used']}/{$quota['quota_limit']}). Kuota akan direset pada {$quota['resets_at']}.",
                    ];
                }
            }

            // Check system LLM mode
            $db = \Config\Database::connect();
            $modeSetting = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
            $systemMode = $modeSetting ? trim((string) $modeSetting->value) : 'gemini';

            $prompt = $this->promptBuilder->buildGeneratePrompt($tripData);
            $durationDays = (int) ($tripData['duration_days'] ?? 1);

            $isFallback = false;
            $fallbackReason = null;
            $result = null;

            if ($systemMode === 'mock') {
                $isFallback = true;
                $fallbackReason = 'Sistem sedang berjalan dalam mode Mock atas pengaturan administrator.';
                $result = $this->mockProvider->generate($prompt);
                $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);
            } else {
                try {
                    // Try Gemini
                    $result = $this->geminiProvider->generate($prompt);

                    // Validate output
                    if (! $this->validator->validate($result['parsed_json'], $durationDays)) {
                        // Retry once with validation hint
                        $retryPrompt = $prompt . "\nPERHATIAN: Keluaran sebelumnya memiliki kesalahan: " . implode('; ', $this->validator->getErrors()) . ". Perbaiki format JSON.";
                        $result = $this->geminiProvider->generate($retryPrompt);

                        if (! $this->validator->validate($result['parsed_json'], $durationDays)) {
                            throw new SchemaValidationException('Validasi skema gagal setelah 1x percobaan ulang: ' . implode(', ', $this->validator->getErrors()));
                        }
                    }

                    // Success with Gemini! Log it
                    $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);

                } catch (Exception $e) {
                    // Fallback to Mock
                    $isFallback = true;
                    $fallbackReason = 'Layanan AI Gemini tidak dapat dijangkau atau mengalami kendala: ' . $e->getMessage();
                    $this->logCall($userId, $tripId, 'gemini', $this->geminiProvider->getModelName(), 'failed', 0, 0, 0, $e->getMessage());

                    // Execute mock provider
                    $result = $this->mockProvider->generate($prompt);
                    $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);
                }
            }

            // Recalculate spending items via pure PHP with trip budget context
            $budgetLimit = isset($tripData['budget']) && (int) $tripData['budget'] > 0
                ? (int) $tripData['budget']
                : null;
            $spending = $this->calculator->calculate($result['parsed_json']['itinerary'], $budgetLimit);

            if (! empty($spending['is_over_budget'])) {
                $result['parsed_json']['worst_cases'] = $this->ensureBudgetWorstCase(
                    $result['parsed_json']['worst_cases'] ?? [],
                    (int) $spending['total'],
                    (int) $budgetLimit
                );
            }

            return [
                'success'         => true,
                'data'            => $result['parsed_json'],
                'spending'        => $spending,
                'provider'        => $result['provider'],
                'model'           => $result['model'],
                'is_fallback'     => $isFallback,
                'fallback_reason' => $fallbackReason,
                'error'           => null,
            ];
        } finally {
            $this->fileLock->release($lockKey);
        }
    }

    /**
     * Generate revision from existing version and user prompt.
     *
     * @param array    $currentTripData
     * @param string   $instruction
     * @param int|null $userId
     * @param int|null $tripId
     * @return array
     */
    public function generateRevision(array $currentTripData, string $instruction, ?int $userId = null, ?int $tripId = null): array
    {
        $lockKey = 'revision_' . ($userId ? "user_{$userId}" : "trip_{$tripId}");
        if (! $this->fileLock->acquire($lockKey)) {
            return [
                'success' => false,
                'error'   => 'Proses revisi lain sedang berjalan. Mohon tunggu.',
            ];
        }

        try {
            if ($userId) {
                $quota = $this->getQuotaStatus($userId);
                if ($quota['remaining'] <= 0) {
                    return [
                        'success' => false,
                        'error'   => "Kuota harian Anda telah habis ({$quota['used']}/{$quota['quota_limit']}). Tidak dapat merevisi.",
                    ];
                }
            }

            $prompt = $this->promptBuilder->buildRevisionPrompt($currentTripData, $instruction);

            $db = \Config\Database::connect();
            $modeSetting = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
            $systemMode = $modeSetting ? trim((string) $modeSetting->value) : 'gemini';

            $isFallback = false;
            $fallbackReason = null;
            $result = null;

            if ($systemMode === 'mock') {
                $isFallback = true;
                $fallbackReason = 'Mode Mock aktif.';
                $result = $this->mockProvider->generate($prompt);
                $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);
            } else {
                try {
                    $result = $this->geminiProvider->generate($prompt);
                    if (! $this->validator->validate($result['parsed_json'])) {
                        throw new SchemaValidationException('Hasil revisi tidak memenuhi skema: ' . implode(', ', $this->validator->getErrors()));
                    }
                    $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);
                } catch (Exception $e) {
                    $isFallback = true;
                    $fallbackReason = 'Revisi Gemini dialihkan ke Mock: ' . $e->getMessage();
                    $this->logCall($userId, $tripId, 'gemini', $this->geminiProvider->getModelName(), 'failed', 0, 0, 0, $e->getMessage());

                    $result = $this->mockProvider->generate($prompt);
                    $this->logCall($userId, $tripId, $result['provider'], $result['model'], 'success', $result['prompt_tokens'], $result['completion_tokens'], $result['duration_ms']);
                }
            }

            $budgetLimit = isset($currentTripData['budget']) && (int) $currentTripData['budget'] > 0
                ? (int) $currentTripData['budget']
                : null;
            $spending = $this->calculator->calculate($result['parsed_json']['itinerary'], $budgetLimit);

            if (! empty($spending['is_over_budget'])) {
                $result['parsed_json']['worst_cases'] = $this->ensureBudgetWorstCase(
                    $result['parsed_json']['worst_cases'] ?? [],
                    (int) $spending['total'],
                    (int) $budgetLimit
                );
            }

            return [
                'success'         => true,
                'data'            => $result['parsed_json'],
                'spending'        => $spending,
                'provider'        => $result['provider'],
                'model'           => $result['model'],
                'is_fallback'     => $isFallback,
                'fallback_reason' => $fallbackReason,
                'error'           => null,
            ];
        } finally {
            $this->fileLock->release($lockKey);
        }
    }

    /**
     * Guarantee at least one concrete over-budget worst-case mitigation entry whenever spending exceeds budget.
     *
     * @param array<int, array<string, string>> $worstCases
     * @return array<int, array<string, string>>
     */
    protected function ensureBudgetWorstCase(array $worstCases, int $totalEstimated, int $budgetLimit): array
    {
        foreach ($worstCases as $wc) {
            $scenario = strtolower((string) ($wc['scenario'] ?? ''));
            if (str_contains($scenario, 'budget') || str_contains($scenario, 'anggaran') || str_contains($scenario, 'biaya')) {
                return $worstCases;
            }
        }

        $overAmount = max(0, $totalEstimated - $budgetLimit);
        $budgetWc = [
            'scenario'    => 'Kelebihan Budget (Over-Budget Rp ' . number_format($overAmount, 0, ',', '.') . ')',
            'impact'      => 'Total estimasi biaya (Rp ' . number_format($totalEstimated, 0, ',', '.') . ') melampaui batas anggaran Anda (Rp ' . number_format($budgetLimit, 0, ',', '.') . ').',
            'backup_plan' => 'Turunkan kategori penginapan ke homestay hemat, pangkas pos belanja opsional, atau klik tombol Atasi Kelebihan Budget untuk penyesuaian otomatis.',
        ];

        array_unshift($worstCases, $budgetWc);

        return $worstCases;
    }

    protected function logCall(?int $userId, ?int $tripId, string $provider, string $model, string $status, int $promptTokens, int $completionTokens, int $durationMs, ?string $error = null): void
    {
        try {
            $db = \Config\Database::connect();
            $db->table('llm_logs')->insert([
                'user_id'           => $userId,
                'trip_id'           => $tripId,
                'provider'          => $provider,
                'model'             => $model,
                'status'            => $status,
                'prompt_tokens'     => $promptTokens,
                'completion_tokens' => $completionTokens,
                'duration_ms'       => $durationMs,
                'error_message'     => $error,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            // Do not break execution if logging fails
            log_message('error', 'Gagal mencatat llm_log: ' . $e->getMessage());
        }
    }
}
