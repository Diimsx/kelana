<?php

namespace App\Libraries\Llm;

interface LlmProviderInterface
{
    /**
     * Generate structured response from LLM.
     *
     * @param string $prompt
     * @param array  $options
     * @return array{
     *     raw_text: string,
     *     parsed_json: array|null,
     *     prompt_tokens: int,
     *     completion_tokens: int,
     *     duration_ms: int,
     *     provider: string,
     *     model: string
     * }
     */
    public function generate(string $prompt, array $options = []): array;

    public function getProviderName(): string;

    public function getModelName(): string;
}
