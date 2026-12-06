<?php

namespace App\Libraries;

class SpendingCalculator
{
    /**
     * Calculate spending breakdown, lodging total, and optional over-budget status from itinerary items.
     *
     * @param array    $itineraryItems
     * @param int|null $budgetLimit Optional trip budget ceiling (IDR)
     * @return array<string, mixed>
     */
    public function calculate(array $itineraryItems, ?int $budgetLimit = null): array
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

        $lodgingTotal = (int) (($breakdown['lodging'] ?? 0) + ($breakdown['penginapan'] ?? 0));

        $result = [
            'categories'    => $breakdown,
            'total'         => $total,
            'lodging_total' => $lodgingTotal,
        ];

        if ($budgetLimit !== null) {
            $result['budget_limit']   = $budgetLimit;
            $result['remaining']      = $budgetLimit - $total;
            $result['is_over_budget'] = $budgetLimit > 0 && $total > $budgetLimit;
            $result['over_amount']    = ($budgetLimit > 0 && $total > $budgetLimit) ? ($total - $budgetLimit) : 0;
        }

        return $result;
    }

    /**
     * Automatically balance itinerary item costs so total estimated cost fits within budgetLimit.
     * Prioritizes trimming optional shopping & downgrading expensive lodging before scaling activities.
     *
     * @param array $itineraryItems
     * @param int   $budgetLimit
     * @return array<string, mixed>
     */
    public function autoBalanceItinerary(array $itineraryItems, int $budgetLimit): array
    {
        $budgetLimit = max(0, $budgetLimit);
        $beforeSpending = $this->calculate($itineraryItems, $budgetLimit);
        $beforeTotal = $beforeSpending['total'];

        if ($budgetLimit <= 0 || $beforeTotal <= $budgetLimit) {
            return [
                'balanced'     => false,
                'items'        => $itineraryItems,
                'changes'      => [],
                'before_total' => $beforeTotal,
                'after_total'  => $beforeTotal,
                'saved'        => 0,
                'spending'     => $beforeSpending,
            ];
        }

        $items = array_values($itineraryItems);
        $changes = [];

        $recalcTotal = static function (array $rows): int {
            $sum = 0;
            foreach ($rows as $row) {
                $sum += max(0, (int) ($row['estimated_cost'] ?? 0));
            }
            return $sum;
        };

        $appendNote = static function (?string $existing, string $addition): string {
            $existing = trim((string) $existing);
            if ($existing === '') {
                return $addition;
            }
            if (str_contains($existing, '[Penyesuaian Hemat]')) {
                return $existing;
            }
            return $existing . ' | ' . $addition;
        };

        // Pass 1: Trim discretionary shopping/souvenir budgets to zero first
        foreach ($items as $idx => $item) {
            $cat = strtolower(trim((string) ($item['category'] ?? '')));
            $cost = max(0, (int) ($item['estimated_cost'] ?? 0));
            if ($cost > 0 && in_array($cat, ['shopping', 'belanja'], true)) {
                $items[$idx]['estimated_cost'] = 0;
                $items[$idx]['notes'] = $appendNote($item['notes'] ?? '', '[Penyesuaian Hemat] Dialihkan ke jalan santai / window shopping');
                $changes[] = [
                    'title' => (string) ($item['title'] ?? 'Belanja'),
                    'from'  => $cost,
                    'to'    => 0,
                    'saved' => $cost,
                ];
                if ($recalcTotal($items) <= $budgetLimit) {
                    break;
                }
            }
        }

        // Pass 2: Cap lodging / accommodation share to affordable portion (<= 35% of budget)
        $currentTotal = $recalcTotal($items);
        if ($currentTotal > $budgetLimit) {
            $lodgingIndices = [];
            $lodgingSum = 0;
            foreach ($items as $idx => $item) {
                $cat = strtolower(trim((string) ($item['category'] ?? '')));
                $cost = max(0, (int) ($item['estimated_cost'] ?? 0));
                if ($cost > 0 && in_array($cat, ['lodging', 'penginapan'], true)) {
                    $lodgingIndices[] = $idx;
                    $lodgingSum += $cost;
                }
            }

            if ($lodgingSum > 0) {
                $neededCut = $currentTotal - $budgetLimit;
                $targetLodgingCap = max((int) round($budgetLimit * 0.35), $lodgingSum - $neededCut);
                if ($targetLodgingCap < $lodgingSum) {
                    $ratio = $targetLodgingCap / $lodgingSum;
                    foreach ($lodgingIndices as $idx) {
                        $oldCost = max(0, (int) ($items[$idx]['estimated_cost'] ?? 0));
                        $newCost = (int) (floor(($oldCost * $ratio) / 10000) * 10000);
                        $newCost = max(0, min($oldCost, $newCost));
                        if ($newCost < $oldCost) {
                            $items[$idx]['estimated_cost'] = $newCost;
                            $items[$idx]['notes'] = $appendNote($items[$idx]['notes'] ?? '', '[Penyesuaian Hemat] Beralih ke penginapan homestay/budget');
                            $changes[] = [
                                'title' => (string) ($items[$idx]['title'] ?? 'Penginapan'),
                                'from'  => $oldCost,
                                'to'    => $newCost,
                                'saved' => $oldCost - $newCost,
                            ];
                        }
                    }
                }
            }
        }

        // Pass 3: Proportionally scale remaining paid items down to fit strictly <= $budgetLimit
        $currentTotal = $recalcTotal($items);
        if ($currentTotal > $budgetLimit && $currentTotal > 0) {
            $scale = $budgetLimit / $currentTotal;
            $runningSum = 0;
            $lastPaidIdx = null;

            foreach ($items as $idx => $item) {
                $oldCost = max(0, (int) ($item['estimated_cost'] ?? 0));
                if ($oldCost <= 0) {
                    continue;
                }
                $lastPaidIdx = $idx;
                $newCost = (int) (floor(($oldCost * $scale) / 5000) * 5000);
                if ($newCost > $oldCost) {
                    $newCost = $oldCost;
                }
                $runningSum += $newCost;
                if ($newCost < $oldCost) {
                    $items[$idx]['estimated_cost'] = $newCost;
                    $items[$idx]['notes'] = $appendNote($items[$idx]['notes'] ?? '', '[Penyesuaian Hemat] Opsi menu/tiket paling ekonomis');
                    $changes[] = [
                        'title' => (string) ($item['title'] ?? 'Aktivitas'),
                        'from'  => $oldCost,
                        'to'    => $newCost,
                        'saved' => $oldCost - $newCost,
                    ];
                }
            }

            // Guarantee strictly <= budgetLimit after rounding
            $currentTotal = $recalcTotal($items);
            if ($currentTotal > $budgetLimit && $lastPaidIdx !== null) {
                $excess = $currentTotal - $budgetLimit;
                $lastCost = max(0, (int) $items[$lastPaidIdx]['estimated_cost']);
                $items[$lastPaidIdx]['estimated_cost'] = max(0, $lastCost - $excess);
            }
        }

        $afterSpending = $this->calculate($items, $budgetLimit);

        return [
            'balanced'     => true,
            'items'        => $items,
            'changes'      => $changes,
            'before_total' => $beforeTotal,
            'after_total'  => $afterSpending['total'],
            'saved'        => max(0, $beforeTotal - $afterSpending['total']),
            'spending'     => $afterSpending,
        ];
    }
}
