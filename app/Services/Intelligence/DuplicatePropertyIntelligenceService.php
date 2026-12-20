<?php

namespace App\Services\Intelligence;

use App\Models\IntelDuplicateCandidate;
use App\Models\IntelProperty;

class DuplicatePropertyIntelligenceService
{
    /**
     * Evaluate whether an incoming property matches an existing master property.
     * Returns ['exact_match' => ?IntelProperty, 'candidates' => array<int, array>].
     */
    public function detectMatches(array $attributes, ?int $excludeId = null): array
    {
        $plotNumber = trim((string) ($attributes['plot_number'] ?? ''));
        if ($plotNumber === '') {
            return ['exact_match' => null, 'candidates' => []];
        }

        $query = IntelProperty::query()
            ->where('status', 'active')
            ->where('plot_number', $plotNumber);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if (! empty($attributes['society_id'])) {
            $query->where('society_id', $attributes['society_id']);
        }
        if (! empty($attributes['phase_id'])) {
            $query->where('phase_id', $attributes['phase_id']);
        }

        $potentialMatches = $query->get();
        $exactMatch = null;
        $candidates = [];

        foreach ($potentialMatches as $existing) {
            $score = 50; // plot_number + society/phase matched
            $reasons = ['plot_number'];

            if ($attributes['country_id'] && $existing->country_id === $attributes['country_id']) {
                $score += 5;
                $reasons[] = 'country';
            }
            if ($attributes['city_id'] && $existing->city_id === $attributes['city_id']) {
                $score += 5;
                $reasons[] = 'city';
            }
            if ($attributes['society_id'] && $existing->society_id === $attributes['society_id']) {
                $score += 10;
                $reasons[] = 'society';
            }
            if ($attributes['phase_id'] && $existing->phase_id === $attributes['phase_id']) {
                $score += 10;
                $reasons[] = 'phase';
            }
            if (! empty($attributes['block_id']) && $existing->block_id === $attributes['block_id']) {
                $score += 15;
                $reasons[] = 'block';
            }
            if (! empty($attributes['property_type']) && strcasecmp((string) $existing->property_type, (string) $attributes['property_type']) === 0) {
                $score += 5;
                $reasons[] = 'property_type';
            }

            if ($score >= 90 && $exactMatch === null) {
                $exactMatch = $existing;
            } elseif ($score >= 60) {
                $candidates[] = [
                    'property' => $existing,
                    'confidence_score' => min(100, $score),
                    'match_reasons' => $reasons,
                ];
            }
        }

        return ['exact_match' => $exactMatch, 'candidates' => $candidates];
    }

    public function recordCandidate(IntelProperty $primary, IntelProperty $duplicate, int $score, array $reasons): void
    {
        if ($primary->id === $duplicate->id) {
            return;
        }

        IntelDuplicateCandidate::firstOrCreate(
            [
                'primary_property_id' => $primary->id,
                'duplicate_property_id' => $duplicate->id,
            ],
            [
                'confidence_score' => $score,
                'match_reasons' => $reasons,
                'status' => 'pending',
            ]
        );
    }
}
