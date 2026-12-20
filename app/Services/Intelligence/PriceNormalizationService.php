<?php

namespace App\Services\Intelligence;

class PriceNormalizationService
{
    public const UNIT_MULTIPLIERS = [
        'lac' => 100000.0,
        'lacs' => 100000.0,
        'lakh' => 100000.0,
        'lakhs' => 100000.0,
        'crore' => 10000000.0,
        'crores' => 10000000.0,
        'cr' => 10000000.0,
        'thousand' => 1000.0,
        'k' => 1000.0,
        'million' => 1000000.0,
        'm' => 1000000.0,
        'billion' => 1000000000.0,
        'b' => 1000000000.0,
    ];

    /**
     * Normalize price strictly using Laravel math without cross-currency conversion.
     *
     * @return array{
     *   original_price_text: ?string,
     *   numeric_amount: ?float,
     *   price_unit: string,
     *   currency: string,
     *   normalized_amount: ?float,
     *   price_per_sqft: ?float,
     *   price_per_sqyd: ?float,
     *   is_suspicious: bool
     * }
     */
    public function normalize(
        ?string $originalText,
        ?float $numericAmount,
        ?string $unit,
        ?string $currency = null,
        ?float $sizeValue = null,
        ?string $sizeUnit = null
    ): array {
        $cleanCurrency = strtoupper(trim((string) ($currency ?: 'PKR')));
        $cleanUnit = trim((string) ($unit ?? ''));
        $unitKey = strtolower($cleanUnit);

        if ($numericAmount === null || $numericAmount <= 0) {
            return [
                'original_price_text' => $originalText,
                'numeric_amount' => $numericAmount,
                'price_unit' => $cleanUnit !== '' ? $cleanUnit : 'Unknown',
                'currency' => $cleanCurrency,
                'normalized_amount' => null,
                'price_per_sqft' => null,
                'price_per_sqyd' => null,
                'is_suspicious' => true,
            ];
        }

        $multiplier = self::UNIT_MULTIPLIERS[$unitKey] ?? null;
        $isSuspicious = false;

        if ($multiplier === null) {
            // Unknown unit: flag for manual review rather than guessing Lac vs Crore
            $isSuspicious = true;
            $normalized = null;
            $canonicalUnit = $cleanUnit !== '' ? $cleanUnit : 'Unknown';
        } else {
            $normalized = round($numericAmount * $multiplier, 2);
            $canonicalUnit = match (true) {
                str_starts_with($unitKey, 'lac'), str_starts_with($unitKey, 'lakh') => 'Lac',
                str_starts_with($unitKey, 'c') => 'Crore',
                $unitKey === 'thousand', $unitKey === 'k' => 'Thousand',
                $unitKey === 'million', $unitKey === 'm' => 'Million',
                $unitKey === 'billion', $unitKey === 'b' => 'Billion',
                default => ucfirst($unitKey),
            };

            if ($normalized < 1000) {
                $isSuspicious = true;
            }
        }

        [$perSqFt, $perSqYd] = $this->computeUnitRates($normalized, $sizeValue, $sizeUnit);

        return [
            'original_price_text' => $originalText,
            'numeric_amount' => round($numericAmount, 4),
            'price_unit' => $canonicalUnit,
            'currency' => $cleanCurrency,
            'normalized_amount' => $normalized,
            'price_per_sqft' => $perSqFt,
            'price_per_sqyd' => $perSqYd,
            'is_suspicious' => $isSuspicious,
        ];
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    protected function computeUnitRates(?float $normalizedAmount, ?float $sizeValue, ?string $sizeUnit): array
    {
        if (! $normalizedAmount || ! $sizeValue || $sizeValue <= 0 || ! $sizeUnit) {
            return [null, null];
        }

        $sqFt = match (strtolower(trim($sizeUnit))) {
            'kanal' => $sizeValue * 4500.0,
            'marla' => $sizeValue * 225.0,
            'sqft', 'sq ft', 'sq.ft' => $sizeValue,
            'sqyd', 'sq yd', 'sq.yd', 'gaz' => $sizeValue * 9.0,
            default => null,
        };

        if (! $sqFt || $sqFt <= 0) {
            return [null, null];
        }

        $sqYd = $sqFt / 9.0;

        return [
            round($normalizedAmount / $sqFt, 2),
            round($normalizedAmount / $sqYd, 2),
        ];
    }
}
