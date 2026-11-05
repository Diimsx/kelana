<?php

namespace App\Libraries\Llm;

use Config\Destinations;

class QuickPromptParser
{
    /**
     * Parse natural language user prompt into structured trip parameters.
     *
     * @param string $prompt e.g. "Liburan 3 hari ke Bali budget 3 juta berdua suka pantai dan seafood"
     * @return array{
     *     destination: string,
     *     duration_days: int,
     *     start_date: string,
     *     end_date: string,
     *     budget: int,
     *     people_count: int,
     *     notes: string,
     *     style: array
     * }
     */
    public function parse(string $prompt): array
    {
        $text = trim($prompt);
        $lower = strtolower($text);

        // 1. Destination Extraction
        $destination = 'Bali'; // Default
        $knownDests = [
            'Raja Ampat'  => '/raja\s*ampat/i',
            'Labuan Bajo' => '/(labuan\s*bajo|komodo|padar)/i',
            'Danau Toba'  => '/(danau\s*toba|toba|samosir)/i',
            'Yogyakarta'  => '/(yogyakarta|jogja|yogya|malioboro)/i',
            'Bandung'     => '/(bandung|lembang|ciwidey)/i',
            'Malang'      => '/(malang|bromo|batu)/i',
            'Lombok'      => '/(lombok|gili|rinjani|mandalika)/i',
            'Banyuwangi'  => '/(banyuwangi|ijen|baluran)/i',
            'Belitung'    => '/(belitung|laskar\s*pelangi)/i',
            'Derawan'     => '/(derawan|maratua|kakaban)/i',
            'Banda Neira' => '/banda\s*neira/i',
            'Tana Toraja' => '/(toraja|makale|rantepao)/i',
            'Semarang'    => '/semarang/i',
            'Surabaya'    => '/surabaya/i',
            'Solo'        => '/(solo|surakarta)/i',
            'Bali'        => '/(bali|ubud|kuta|canggu|sanur|uluwatu|seminyak|penida)/i',
        ];

        foreach ($knownDests as $name => $pattern) {
            if (preg_match($pattern, $text)) {
                $destination = $name;
                break;
            }
        }

        // If not in primary known regex, search in allIndonesia autocomplete list
        if ($destination === 'Bali' && !preg_match('/bali/i', $text)) {
            $allDests = (new Destinations())->allIndonesia;
            foreach ($allDests as $d) {
                if (stripos($text, $d) !== false) {
                    $destination = $d;
                    break;
                }
            }
        }

        // 2. Duration Extraction (e.g. "3 hari", "4D3N", "2 malam", "seminggu")
        $days = 3; // Default
        if (preg_match('/(\d+)\s*(hari|day|d)/i', $text, $m)) {
            $days = (int) $m[1];
        } elseif (preg_match('/(\d+)\s*(malam|night)/i', $text, $m)) {
            $days = ((int) $m[1]) + 1;
        } elseif (preg_match('/seminggu/i', $text)) {
            $days = 7;
        }

        if ($days < 1) $days = 1;
        if ($days > 7) $days = 7;

        $startDate = date('Y-m-d', strtotime('+7 days'));
        $endDate   = date('Y-m-d', strtotime("+".(6 + $days)." days"));

        // 3. People Count (e.g. "2 orang", "berdua", "solo", "keluarga 4 orang")
        $people = 1;
        if (preg_match('/(\d+)\s*(orang|org|pax|jiwa|people)/i', $text, $m)) {
            $people = (int) $m[1];
        } elseif (preg_match('/(berdua|sama pacar|sama istri|sama suami|pasangan|couple)/i', $text)) {
            $people = 2;
        } elseif (preg_match('/(bertiga|3 orang)/i', $text)) {
            $people = 3;
        } elseif (preg_match('/(berempat|keluarga kecil)/i', $text)) {
            $people = 4;
        } elseif (preg_match('/(rombongan|keluarga besar)/i', $text)) {
            $people = 5;
        }

        if ($people < 1) $people = 1;
        if ($people > 20) $people = 20;

        // 4. Budget Extraction (e.g. "3 juta", "3.5jt", "500rb", "Rp 2.000.000")
        $budget = 2500000 * $people; // sensible default
        if (preg_match('/(?:budget|anggaran|biaya|rp\.?|uang)?\s*([0-9]+(?:[\.,][0-9]+)?)\s*(juta|jt)/i', $text, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);
            $budget = (int) round($val * 1000000);
        } elseif (preg_match('/(?:budget|anggaran|biaya|rp\.?|uang)?\s*([0-9]+(?:[\.,][0-9]+)?)\s*(ribu|rb|k)/i', $text, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);
            $budget = (int) round($val * 1000);
        } elseif (preg_match('/(?:rp\.?\s*)?([0-9]{1,3}(?:\.[0-9]{3})+)/i', $text, $m)) {
            $cleanNum = str_replace('.', '', $m[1]);
            $budget = (int) $cleanNum;
        }

        if ($budget < 100000) $budget = 500000;

        // 5. Styles & Preferences
        $styles = [];
        if (preg_match('/(pantai|bahari|snorkeling|diving|laut|ombak|surfing)/i', $text)) {
            $styles[] = 'Pantai';
        }
        if (preg_match('/(gunung|alam|trekking|hiking|bukit|kawah|hutan|safari)/i', $text)) {
            $styles[] = 'Alam & Pegunungan';
        }
        if (preg_match('/(kuliner|makan|food|jajanan|seafood|kopi|ngopi)/i', $text)) {
            $styles[] = 'Kuliner';
        }
        if (preg_match('/(candi|kraton|budaya|sejarah|museum|tradisi)/i', $text)) {
            $styles[] = 'Budaya & Sejarah';
        }
        if (preg_match('/(belanja|mall|shopping|oleh-oleh)/i', $text)) {
            $styles[] = 'Belanja';
        }
        if (preg_match('/(santai|healing|relaksasi|spa|resort)/i', $text)) {
            $styles[] = 'Santai';
        }

        if (empty($styles)) {
            $styles = ['Wisata Ikonik', 'Kuliner Khas'];
        }

        return [
            'destination'   => $destination,
            'duration_days' => $days,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'budget'        => $budget,
            'people_count'  => $people,
            'notes'         => $text,
            'style'         => $styles,
        ];
    }
}
