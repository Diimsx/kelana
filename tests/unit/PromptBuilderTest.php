<?php

namespace Tests\Unit;

use App\Libraries\Llm\PromptBuilder;
use CodeIgniter\Test\CIUnitTestCase;

class PromptBuilderTest extends CIUnitTestCase
{
    public function testBuildGeneratePromptContainsEssentialDetails()
    {
        $builder = new PromptBuilder();
        $trip = [
            'destination'   => 'Lombok',
            'start_date'    => '2026-11-10',
            'end_date'      => '2026-11-13',
            'duration_days' => 4,
            'budget'        => 3500000,
            'currency'      => 'IDR',
            'people_count'  => 2,
            'filters'       => [
                'style'   => ['Pantai', 'Snorkeling'],
                'pace'    => 'Santai',
                'dietary' => ['Seafood'],
            ],
            'notes'         => 'Ingin melihat sunset terbaik.',
        ];

        $prompt = $builder->buildGeneratePrompt($trip);

        $this->assertStringContainsString('Lombok', $prompt);
        $this->assertStringContainsString('4 hari', $prompt);
        $this->assertStringContainsString('2 orang', $prompt);
        $this->assertStringContainsString('Seafood', $prompt);
        $this->assertStringContainsString('Ingin melihat sunset terbaik.', $prompt);
    }
}
