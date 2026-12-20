<?php

namespace App\Services\PropertyCruise\Parser;

use Carbon\Carbon;

/**
 * Line-oriented dealer message parser. Each listing line is parsed independently so
 * plot, demand, size and features are not accidentally shared across a whole message.
 */
class SingleDealerMessageParser
{
    public function __construct(private readonly DhaReferenceData $reference) {}

    public function parse(string $message): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $message));
        $phase = $this->reference->detectPhase($text);
        $subProject = $this->reference->detectSubProject($text, $phase);
        $phone = $this->extractPhone($text);
        $dealer = $this->extractDealerName($text, $phone);
        $estate = $this->extractEstateName($text);
        $date = Carbon::now(config('property_cruise_parser.timezone', 'Asia/Karachi'))->format('d/m/Y');

        $inventory = [];
        $currentPhase = $phase;
        $currentSubProject = $subProject;
        foreach (preg_split('/\n+/', $text) as $line) {
            $line = trim(strip_tags($line), " \t\n\r\0\x0B*`•-");
            if ($line === '') continue;

            $linePhase = $this->reference->detectPhase($line);
            if ($linePhase) {
                $currentPhase = $linePhase;
                $currentSubProject = $this->reference->detectSubProject($line, $linePhase) ?? $currentSubProject;
            }
            $parsed = $this->parseListingLine($line);
            if (!$parsed) continue;

            $inventory[] = [
                'Date' => $date,
                'Phase' => $currentPhase,
                'Block' => $parsed['block'],
                'Plot No.' => $parsed['plot'],
                'Demand' => $parsed['demand'],
                'Size' => $parsed['size'] ?? null,
                'Corner/Road' => $parsed['features'] ? implode(', ', $parsed['features']) : null,
                'Name' => $dealer,
                'Estate Name' => $estate,
                'Contact Number' => $phone,
                'Remarks' => $parsed['remarks'] ? implode('; ', $parsed['remarks']) : null,
                '_meta' => ['sub_project' => $currentSubProject, 'review_status' => 'pending_review'],
            ];
        }

        $reviewReasons = [];
        if (!$currentPhase) $reviewReasons[] = 'phase_missing_or_ambiguous';
        if (!$inventory) $reviewReasons[] = 'listing_lines_not_detected';
        if (!$phone) $reviewReasons[] = 'dealer_phone_not_detected';

        return [
            'raw_message' => $text,
            'phase' => $phase,
            'sub_project' => $subProject,
            'dealer' => ['name' => $dealer, 'estate_name' => $estate, 'phone' => $phone],
            'inventory' => $inventory,
            'review_required' => true,
            'review_reasons' => $reviewReasons ?: ['human_verification_required'],
        ];
    }

    private function parseListingLine(string $line): ?array
    {
        // Demand must be on the same line as the listing. Ambiguous/offer-only lines are skipped.
        $demand = null;
        if (preg_match('/@\s*(\d+(?:\.\d+)?)\s*(crore|cr|lacs?|lakhs?)?/i', $line, $dm)) {
            $demand = (int) round((float) $dm[1] * (in_array(strtolower($dm[2] ?? ''), ['crore','cr'], true) ? 100 : 1));
        } elseif (preg_match('/=\s*(\d+(?:\.\d+)?)\s*(crore|cr|lacs?|lakhs?)?/i', $line, $dm)) {
            $demand = (int) round((float) $dm[1] * (in_array(strtolower($dm[2] ?? ''), ['crore','cr'], true) ? 100 : 1));
        } elseif (preg_match('/\|\s*(\d{2,4})\s*lac/i', $line, $dm)) {
            $demand = (int) $dm[1];
        }
        if ($demand === null) return null;

        $block = $plot = null;
        // Block first: A-44@715, Y_3677/9 = 225lac, T 1687 @ 595 Lac, G 108,109@815lac.
        if (preg_match('/^([A-Z]{1,3}\d?)\s*[-_. ]\s*(\d+(?:\/\d+)?(?:\s*(?:\+|&|,)\s*\d+(?:\/\d+)?)*)\s*(?:@|=)/i', $line, $m)) {
            $block = strtoupper($m[1]);
            $plot = preg_replace('/\s+/', '', str_replace('&', '+', $m[2]));
        // Plot first: 379-A, 244/2-C.
        } elseif (preg_match('/(?:^|\s)(\d+(?:\/\d+)?(?:\+\d+(?:\/\d+)?)*)\s*[-–]\s*([A-Z]{1,3}\d?)\b/i', $line, $m)) {
            $plot = $m[1];
            $block = strtoupper($m[2]);
        }
        if (!$plot || !$block) return null;

        preg_match('/(\d+(?:\.\d+)?\s*(?:\+\s*\d+\s*)?(?:marla|kanal))/i', $line, $sm);
        $features = [];
        if (preg_match('/\bcorner\b/i', $line)) $features[] = 'Corner';
        if (preg_match('/\bpark\s*facing\b/i', $line)) $features[] = 'Park Facing';
        if (preg_match('/\bnear\s+park\b/i', $line)) $features[] = 'Near Park';
        if (preg_match('/\b(\d{2,3})\s*[\'\"]?\s*ft\s*(?:road|rd)?\b/i', $line, $rm)) $features[] = $rm[1] . 'FT Road';
        $remarks = [];
        foreach (['NDC','DB Pole Clear','DP Pole Clear','Paper available','Affidavit','Paid','Non possession','Commercial','Direct','Possession'] as $term) {
            if (stripos($line, $term) !== false) $remarks[] = $term;
        }
        return ['block' => $block, 'plot' => $plot, 'demand' => $demand, 'size' => $sm[1] ?? null, 'features' => array_values(array_unique($features)), 'remarks' => array_values(array_unique($remarks))];
    }

    private function extractPhone(string $text): ?string
    {
        if (!preg_match_all('/(?<!\d)(?:\+?92|0)?[-\s()]?3\d{2}[-\s()]?\d{7}(?!\d)/', $text, $m)) return null;
        $numbers = [];
        foreach ($m[0] as $raw) {
            $digits = preg_replace('/\D+/', '', $raw);
            if (str_starts_with($digits, '92')) $digits = '0' . substr($digits, 2);
            $numbers[] = $digits;
        }
        return implode(', ', array_unique($numbers));
    }

    private function extractDealerName(string $text, ?string $phone): ?string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
        foreach (array_slice(array_reverse($lines), 0, 12) as $line) {
            if (preg_match('/\d{5,}|estate|properties|marketing|network|phase|dha|plot|marla|kanal|lac|crore/i', $line)) continue;
            $line = trim($line, "* _\t•");
            if (mb_strlen($line) >= 3 && mb_strlen($line) <= 45) return $line;
        }
        return null;
    }

    private function extractEstateName(string $text): ?string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
        foreach (array_reverse($lines) as $line) {
            $line = trim($line, "* _\t•");
            if (preg_match('/\b(estate|properties|marketing network|real estate)\b/i', $line) && !preg_match('/trusted|partner|details|direct deals/i', $line)) return $line;
        }
        return null;
    }
}
