<?php

namespace App\Services\Intelligence;

use App\Models\IntelAgent;
use App\Models\IntelProperty;
use App\Models\IntelPropertyDemand;

class DemandHistoryService
{
    public function recordDemand(
        IntelProperty $property,
        array $normalizedPrice,
        ?IntelAgent $agent = null,
        ?int $scraperMessageId = null
    ): IntelPropertyDemand {
        $latestExisting = IntelPropertyDemand::where('intel_property_id', $property->id)
            ->whereNotNull('normalized_amount')
            ->latest('recorded_at')
            ->first();

        $previousAmount = $latestExisting?->normalized_amount !== null ? (float) $latestExisting->normalized_amount : null;
        $newAmount = $normalizedPrice['normalized_amount'];
        $changeAmount = ($previousAmount !== null && $newAmount !== null)
            ? round($newAmount - $previousAmount, 2)
            : null;

        $demand = IntelPropertyDemand::create([
            'intel_property_id' => $property->id,
            'intel_agent_id' => $agent?->id,
            'scraper_message_id' => $scraperMessageId,
            'original_price_text' => $normalizedPrice['original_price_text'],
            'numeric_amount' => $normalizedPrice['numeric_amount'],
            'price_unit' => $normalizedPrice['price_unit'],
            'currency' => $normalizedPrice['currency'],
            'normalized_amount' => $newAmount,
            'price_per_sqft' => $normalizedPrice['price_per_sqft'],
            'price_per_sqyd' => $normalizedPrice['price_per_sqyd'],
            'previous_amount' => $previousAmount,
            'change_amount' => $changeAmount,
            'is_suspicious' => $normalizedPrice['is_suspicious'],
            'recorded_at' => now(),
        ]);

        if ($newAmount !== null) {
            $property->update([
                'latest_demand_normalized' => $newAmount,
                'latest_currency' => $normalizedPrice['currency'],
            ]);
        }

        return $demand;
    }
}
