<?php

namespace App\Enums;

enum AreaUnit: string
{
    case MARLA = 'marla';
    case KANAL = 'kanal';
    case SQ_FT = 'sq_ft';
    case SQ_YARDS = 'sq_yards';
    case SQ_METERS = 'sq_meters';

    /**
     * Standard Pakistan real estate conversion (1 Marla = 225 sq ft in Lahore modern societies, or 272.25 traditional).
     * Typically DHA/Bahria uses 225 sq ft.
     */
    public function toSquareFeet(float $size): float
    {
        return match($this) {
            self::MARLA => $size * 225,
            self::KANAL => $size * 20 * 225,
            self::SQ_FT => $size,
            self::SQ_YARDS => $size * 9,
            self::SQ_METERS => $size * 10.7639,
        };
    }
}

