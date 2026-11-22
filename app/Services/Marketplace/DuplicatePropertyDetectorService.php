<?php

namespace App\Services\Marketplace;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyStatus;
use App\Models\Property;

class DuplicatePropertyDetectorService
{
    /**
     * Inspect submitted property data or an existing property for suspected duplicates.
     *
     * @param array|Property $property
     * @param float|null $sizeInSqft
     * @return array{is_duplicate: bool, similarity_score: int, matched_property: ?Property, reasons: array}
     */
    public function detect(array|Property $property, ?float $sizeInSqft = null): array
    {
        $propertyId = $property instanceof Property ? $property->id : ($property['id'] ?? null);
        $locationId = $property instanceof Property ? $property->location_id : ($property['location_id'] ?? null);
        $propertyType = $property instanceof Property ? $property->property_type : ($property['property_type'] ?? null);
        $purpose = $property instanceof Property ? ($property->purpose?->value ?? (string)$property->purpose) : ($property['purpose'] ?? 'for_sale');
        $price = (float)($property instanceof Property ? $property->price : ($property['price'] ?? 0));
        $title = $property instanceof Property ? $property->title : ($property['title'] ?? '');
        $phone = $property instanceof Property ? ($property->creator?->phone ?? null) : ($property['contact_phone'] ?? null);

        if ($property instanceof Property) {
            $sizeInSqft = (float)$property->size_in_sqft;
        } elseif ($sizeInSqft === null && isset($property['size'], $property['size_unit'])) {
            $unit = AreaUnit::tryFrom($property['size_unit']) ?? AreaUnit::MARLA;
            $sizeInSqft = $unit->toSquareFeet((float)$property['size']);
        }

        if (!$locationId || !$sizeInSqft || $price <= 0) {
            return [
                'is_duplicate' => false,
                'similarity_score' => 0,
                'matched_property' => null,
                'reasons' => [],
            ];
        }

        // Candidates: properties at same location & type that are not archived/draft
        $candidates = Property::withoutGlobalScopes()
            ->when($propertyId, fn($q) => $q->where('id', '!=', $propertyId))
            ->where('location_id', $locationId)
            ->where('property_type', $propertyType)
            ->whereNotIn('moderation_status', [ModerationStatus::ARCHIVED->value, ModerationStatus::DRAFT->value])
            ->with(['creator', 'location'])
            ->get();

        $bestScore = 0;
        $bestMatch = null;
        $bestReasons = [];

        foreach ($candidates as $candidate) {
            $score = 0;
            $reasons = [];

            // 1. Same purpose
            $candPurpose = $candidate->purpose?->value ?? (string)$candidate->purpose;
            if ($candPurpose === $purpose) {
                $score += 15;
            }

            // 2. Size similarity within 5%
            $candidateSqft = (float)$candidate->size_in_sqft;
            if ($candidateSqft > 0) {
                $sizeDiffRatio = abs($candidateSqft - $sizeInSqft) / max($candidateSqft, $sizeInSqft);
                if ($sizeDiffRatio <= 0.05) {
                    $score += 30;
                    $reasons[] = 'Virtually identical size and dimensions';
                } elseif ($sizeDiffRatio <= 0.15) {
                    $score += 15;
                    $reasons[] = 'Close size match';
                }
            }

            // 3. Price similarity within 5%
            $candidatePrice = (float)$candidate->price;
            if ($candidatePrice > 0) {
                $priceDiffRatio = abs($candidatePrice - $price) / max($candidatePrice, $price);
                if ($priceDiffRatio <= 0.05) {
                    $score += 30;
                    $reasons[] = 'Exact or nearly identical price point';
                } elseif ($priceDiffRatio <= 0.15) {
                    $score += 15;
                    $reasons[] = 'Close price range';
                }
            }

            // 4. Same owner / contact phone
            if ($phone && $candidate->creator?->phone && $candidate->creator->phone === $phone) {
                $score += 25;
                $reasons[] = 'Matches owner contact phone number';
            }

            // 5. Title similarity
            if (!empty($title) && !empty($candidate->title)) {
                similar_text(strtolower($title), strtolower($candidate->title), $percent);
                if ($percent >= 80) {
                    $score += 20;
                    $reasons[] = 'High title wording overlap';
                } elseif ($percent >= 60) {
                    $score += 10;
                }
            }

            if ($score > $bestScore) {
                $bestScore = min(100, $score);
                $bestMatch = $candidate;
                $bestReasons = $reasons;
            }
        }

        return [
            'is_duplicate' => $bestScore >= 60,
            'similarity_score' => $bestScore,
            'matched_property' => $bestScore >= 50 ? $bestMatch : null,
            'reasons' => $bestReasons,
        ];
    }
}

