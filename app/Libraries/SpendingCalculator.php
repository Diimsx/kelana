<?php

namespace App\Libraries;

class SpendingCalculator
{
    /**
     * Calculate spending breakdown and total from itinerary items.
     *
     * @param array $itineraryItems
     * @return array{
     *     categories: array<string, int>,
     *     total: int
     * }
     */
    public function calculate(array $itineraryItems): array
    {
        $breakdown = [];
        $total = 0;

        foreach ($itineraryItems as $item) {
            $category = ! empty($item['category']) ? strtolower(trim((string) $item['category'])) : 'lainnya';
            $cost = isset($item['estimated_cost']) ? (int) $item['estimated_cost'] : 0;
            if ($cost < 0) {
                $cost = 0;
            }

            if (! isset($breakdown[$category])) {
                $breakdown[$category] = 0;
            }

            $breakdown[$category] += $cost;
            $total += $cost;
        }

        // Sort categories by amount descending
        arsort($breakdown);

        return [
            'categories' => $breakdown,
            'total'      => $total,
        ];
    }
}
