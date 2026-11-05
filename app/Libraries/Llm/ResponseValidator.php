<?php

namespace App\Libraries\Llm;

class ResponseValidator
{
    public const ALLOWED_CATEGORIES = [
        'food', 'transport', 'attraction', 'lodging', 'activity', 'shopping', 'other',
        'kuliner', 'transportasi', 'wisata', 'penginapan', 'belanja', 'lainnya'
    ];

    /**
     * @var list<string>
     */
    protected array $errors = [];

    /**
     * Validate itinerary output array.
     *
     * @param array $data
     * @param int|null $expectedDays
     * @return bool
     */
    public function validate(array $data, ?int $expectedDays = null): bool
    {
        $this->errors = [];

        // 1. Check required top-level keys
        $requiredKeys = ['summary', 'itinerary', 'worst_cases', 'packing'];
        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $data)) {
                $this->errors[] = "Field wajib '{$key}' tidak ditemukan pada respon LLM.";
            }
        }

        if (! empty($this->errors)) {
            return false;
        }

        // 2. Validate summary
        if (! is_string($data['summary']) || trim($data['summary']) === '') {
            $this->errors[] = "Field 'summary' harus berupa teks tidak kosong.";
        }

        // 3. Validate itinerary
        if (! is_array($data['itinerary']) || empty($data['itinerary'])) {
            $this->errors[] = "Field 'itinerary' harus berupa list array kegiatan tidak kosong.";
        } else {
            $daysFound = [];
            foreach ($data['itinerary'] as $idx => $item) {
                $itemNum = $idx + 1;
                if (! is_array($item)) {
                    $this->errors[] = "Item itinerary #{$itemNum} bukan array objek.";
                    continue;
                }

                $itemReq = ['day', 'time', 'title', 'location', 'category', 'estimated_cost'];
                foreach ($itemReq as $rk) {
                    if (! array_key_exists($rk, $item)) {
                        $this->errors[] = "Item itinerary #{$itemNum} kehilangan field '{$rk}'.";
                    }
                }

                if (isset($item['day'])) {
                    $dayInt = filter_var($item['day'], FILTER_VALIDATE_INT);
                    if ($dayInt === false || $dayInt < 1) {
                        $this->errors[] = "Hari pada item #{$itemNum} harus bilangan bulat >= 1.";
                    } else {
                        $daysFound[$dayInt] = true;
                        if ($expectedDays !== null && $dayInt > $expectedDays) {
                            $this->errors[] = "Hari ke-{$dayInt} pada item #{$itemNum} melebihi durasi trip ({$expectedDays} hari).";
                        }
                    }
                }

                if (isset($item['time'])) {
                    // Expect format HH:MM (e.g. 09:00 or 14:30)
                    if (! preg_match('/^(?:2[0-3]|[01][0-9]):[0-5][0-9]$/', trim((string) $item['time']))) {
                        $this->errors[] = "Format jam '{$item['time']}' pada item #{$itemNum} tidak valid (harus HH:MM).";
                    }
                }

                if (isset($item['category'])) {
                    $cat = strtolower(trim((string) $item['category']));
                    if (! in_array($cat, self::ALLOWED_CATEGORIES, true)) {
                        $this->errors[] = "Kategori '{$item['category']}' pada item #{$itemNum} tidak dikenali.";
                    }
                }

                if (isset($item['estimated_cost'])) {
                    if (! is_numeric($item['estimated_cost']) || (float) $item['estimated_cost'] < 0) {
                        $this->errors[] = "Estimasi biaya pada item #{$itemNum} harus berupa angka positif atau nol.";
                    }
                }
            }

            if ($expectedDays !== null && ! empty($daysFound)) {
                $maxDay = max(array_keys($daysFound));
                if ($maxDay < $expectedDays) {
                    $this->errors[] = "Itinerary hanya mencakup {$maxDay} hari dari total {$expectedDays} hari yang diminta.";
                }
            }
        }

        // 4. Validate worst_cases
        if (! is_array($data['worst_cases'])) {
            $this->errors[] = "Field 'worst_cases' harus berupa array.";
        } else {
            foreach ($data['worst_cases'] as $idx => $wc) {
                $itemNum = $idx + 1;
                if (! is_array($wc) || empty($wc['scenario']) || empty($wc['backup_plan'])) {
                    $this->errors[] = "Item worst_cases #{$itemNum} harus memiliki 'scenario' dan 'backup_plan'.";
                }
            }
        }

        // 5. Validate packing
        if (! is_array($data['packing'])) {
            $this->errors[] = "Field 'packing' harus berupa array.";
        } else {
            foreach ($data['packing'] as $idx => $pi) {
                $itemNum = $idx + 1;
                if (! is_array($pi) || empty($pi['item_name'])) {
                    $this->errors[] = "Item packing #{$itemNum} harus memiliki 'item_name'.";
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * @return list<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
