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

    public function testCalculateWithBudgetDetectsOverBudgetAndLodgingTotal()
    {
        $calculator = new SpendingCalculator();
        $items = [
            ['category' => 'food', 'estimated_cost' => 400000],
            ['category' => 'lodging', 'estimated_cost' => 1200000],
            ['category' => 'shopping', 'estimated_cost' => 300000],
        ];

        $result = $calculator->calculate($items, 1500000);

        $this->assertSame(1900000, $result['total']);
        $this->assertSame(1200000, $result['lodging_total']);
        $this->assertTrue($result['is_over_budget']);
        $this->assertSame(400000, $result['over_amount']);
        $this->assertSame(-400000, $result['remaining']);
    }

    public function testAutoBalanceItineraryReducesOverBudgetToSafeLimit()
    {
        $calculator = new SpendingCalculator();
        $items = [
            ['day' => 1, 'time' => '09:00', 'title' => 'Sarapan', 'category' => 'food', 'estimated_cost' => 150000, 'notes' => ''],
            ['day' => 1, 'time' => '14:00', 'title' => 'Belanja Batik', 'category' => 'shopping', 'estimated_cost' => 450000, 'notes' => ''],
            ['day' => 1, 'time' => '20:00', 'title' => 'Hotel Mewah', 'category' => 'lodging', 'estimated_cost' => 1400000, 'notes' => ''],
        ];

        $balanced = $calculator->autoBalanceItinerary($items, 1200000);

        $this->assertTrue($balanced['balanced']);
        $this->assertLessThanOrEqual(1200000, $balanced['after_total']);
        $this->assertGreaterThan(0, $balanced['saved']);
        $this->assertFalse($balanced['spending']['is_over_budget']);
        $this->assertSame(0, $balanced['items'][1]['estimated_cost']);
    }
}
