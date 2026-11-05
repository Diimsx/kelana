<?php

namespace Tests\Unit;

use App\Libraries\SpendingCalculator;
use CodeIgniter\Test\CIUnitTestCase;

class SpendingCalculatorTest extends CIUnitTestCase
{
    public function testCalculationMatchesExactSum()
    {
        $calculator = new SpendingCalculator();

        $items = [
            ['category' => 'food', 'estimated_cost' => 50000],
            ['category' => 'food', 'estimated_cost' => 75000],
            ['category' => 'transport', 'estimated_cost' => 120000],
            ['category' => 'attraction', 'estimated_cost' => 30000],
        ];

        $result = $calculator->calculate($items);

        $this->assertSame(275000, $result['total']);
        $this->assertSame(125000, $result['categories']['food']);
        $this->assertSame(120000, $result['categories']['transport']);
        $this->assertSame(30000, $result['categories']['attraction']);
    }

    public function testHandlesEmptyAndNegativeValues()
    {
        $calculator = new SpendingCalculator();
        $items = [
            ['category' => 'food', 'estimated_cost' => -1000],
            ['category' => 'transport', 'estimated_cost' => 0],
        ];

        $result = $calculator->calculate($items);
        $this->assertSame(0, $result['total']);
    }
}
