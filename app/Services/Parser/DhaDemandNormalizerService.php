<?php

namespace App\Services\Parser;

class DhaDemandNormalizerService
{
    /**
     * Normalize demand strictly into numeric LAC.
     *
     * @return array{demand_lac: ?float, demand_raw: ?string, ambiguous: bool, offer_required: bool, is_final: bool}
     */
    public function normalize(string $line, ?string $plotNumber = null): array
    {
        if (preg_match('/\b(?:offer|demand)\s*required\b/i', $line)) {
            return ['demand_lac' => null, 'demand_raw' => 'Offer Required', 'ambiguous' => false, 'offer_required' => true, 'is_final' => false];
        }

        // Work with the tail after the LAST "@" when multiple "@" exist (e.g. "Z2@1492@330")
        $target = $line;
        if (substr_count($line, '@') >= 2) {
            $lastAt = strrpos($line, '@');
            if ($lastAt !== false) {
                $target = substr($line, $lastAt);
            }
        }

        // 1. Compound Crore & Lac: e.g. "Demand=8 Crore & 15 Lac", "Demand=7 Crore & 60 Lac only"
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:crores?|cror|caror|karor|cr)\s*(?:&|and|,)?\s*(\d+(?:\.\d+)?)\s*(?:lacs?|lakhs?|lqc)\b/i', $target, $m)) {
            $lac = round(((float) $m[1] * 100) + (float) $m[2], 2);
            return ['demand_lac' => $lac, 'demand_raw' => trim($m[0]), 'ambiguous' => false, 'offer_required' => false, 'is_final' => false];
        }

        // 2. Slash Crore shorthand: "22/50 CR" -> 2250 Lac
        if (preg_match('/\b(\d{1,2})\/(\d{2})\s*(?:cr|crores?|cror|caror)\b/i', $target, $m)) {
            $lac = (float) ($m[1] . $m[2]);
            return ['demand_lac' => $lac, 'demand_raw' => trim($m[0]), 'ambiguous' => false, 'offer_required' => false, 'is_final' => false];
        }

        // 3. Explicit "@ 12/25" or "= 1/70" shorthand
        if (preg_match('/[@=]\s*(\d+)\/(\d+)\b/', $target, $m)) {
            $pair = $m[1] . '/' . $m[2];
            $combined = (float) ($m[1] . $m[2]);
            $isConfirmed = ($pair === '12/25');
            return [
                'demand_lac' => $combined,
                'demand_raw' => $pair,
                'ambiguous' => ! $isConfirmed,
                'offer_required' => false,
                'is_final' => false,
            ];
        }

        // 4. Bare slash shorthand at end of line after block+plot: "X. 8. 2k. 12/25"
        if ($plotNumber && ! str_contains($plotNumber, '/') && preg_match('/\s(\d{1,2})\/(\d{2})\s*$/', trim($target), $m)) {
            $pair = $m[1] . '/' . $m[2];
            return [
                'demand_lac' => (float) ($m[1] . $m[2]),
                'demand_raw' => $pair,
                'ambiguous' => $pair !== '12/25',
                'offer_required' => false,
                'is_final' => false,
            ];
        }

        // 5. Explicit Crore / Lac unit anywhere on line (handles "15.5.Crore", "590.Lac", "1126..470 Lac", "X-573#415 lac", "12 core", "18 caror", "875 Lqc", "180 F Lac", "5.50 Cr")
        if (preg_match('/(?:[@=#]|\.{2,}|[—–\-\s\/]|^)\s*(\d+(?:\.\d+)?)\s*(?:(F)\b\s*)?\.?\s*(crores?|cror|caror|karor|core|cr|lacs?|lakhs?|lqc)\b/i', $target, $m)) {
            $val = (float) $m[1];
            $u = strtolower($m[3]);
            $isCrore = str_starts_with($u, 'c') || str_starts_with($u, 'k');
            $lac = $isCrore ? round($val * 100, 2) : round($val, 2);
            return [
                'demand_lac' => $lac,
                'demand_raw' => trim($m[1] . ' ' . $m[3]),
                'ambiguous' => false,
                'offer_required' => false,
                'is_final' => ! empty($m[2]),
            ];
        }

        // 6. Explicit "@" or "=" numeric demand without unit (takes LAST occurrence on line; handles "@142DPC", "@570f", "@14.00.", "@. 200")
        if (preg_match_all('/[@=]\s*\.*(\d+(?:\.\d+)?)\s*(f\b)?/i', $target, $allM, PREG_SET_ORDER)) {
            $last = end($allM);
            $rawNum = $last[1];
            $val = round((float) $rawNum, 2);
            $ambig = str_contains($rawNum, '.') && $val < 25;
            return [
                'demand_lac' => $val,
                'demand_raw' => $rawNum,
                'ambiguous' => $ambig,
                'offer_required' => false,
                'is_final' => ! empty($last[2]),
            ];
        }

        // 7. Masked bare numeric demand (for lines without @/= or Lac/Cr keywords, e.g. "C667... 320", "422-423-Z-1250", "M 24 440")
        $masked = $target;
        if ($plotNumber) {
            foreach (explode('+', $plotNumber) as $part) {
                $masked = preg_replace('/(?<!\d)' . preg_quote(trim($part), '/') . '(?!\d)/', ' ', $masked, 1) ?? $masked;
            }
        }
        // Strip sizes, road widths, feature/remark tokens, and trailing dashes before checking bare numeric demand
        $masked = preg_replace('/\b\d+(?:\.\d+)?\s*(?:[\'\"]?\s*(?:ft|feet|rd|road)|marlas?|marle|mrla|kanal|sq\.?\s*ft|sqf|k\b|m\b|bed|story)\b/i', ' ', $masked) ?? $masked;
        $masked = preg_replace('/\(\s*\d+(?:\.\d+)?\s*\)/', ' ', $masked) ?? $masked; // e.g. "(8)" or "(6.5)" Marla shorthand
        $masked = preg_replace('/\b(?:corner\s*plot|corner|coner|cor\.?|plot|facing\s*park|park\s*facing|near\s*park|main\s*road)\b/i', ' ', $masked) ?? $masked;
        $masked = trim(preg_replace('/[\s\-–—.]+$/u', '', $masked) ?? $masked);
        if (preg_match('/(?:[-–—.\s\/]|\b)\s*(\d{2,4}(?:\.\d+)?)\s*(?:(f\b|final\b|almost\b|almost\s*final\b|adc|poss|possession|clear|offer|biana|paid|demand)?)?$/i', $masked, $m)) {
            $val = round((float) $m[1], 2);
            if ($val >= 25 && $val <= 9999) {
                return [
                    'demand_lac' => $val,
                    'demand_raw' => $m[1],
                    'ambiguous' => false,
                    'offer_required' => false,
                    'is_final' => ! empty($m[2]) && preg_match('/^(?:f|final)$/i', $m[2]) === 1,
                ];
            }
        }

        return ['demand_lac' => null, 'demand_raw' => null, 'ambiguous' => false, 'offer_required' => false, 'is_final' => false];
    }
}
