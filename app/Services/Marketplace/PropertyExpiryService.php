<?php

namespace App\Services\Marketplace;

use App\Enums\ModerationStatus;
use App\Models\Property;
use App\Models\PropertyModerationReview;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Log;

class PropertyExpiryService
{
    /**
     * Check and expire published properties that have reached their expires_at date.
     *
     * @return int Number of newly expired properties
     */
    public function checkAndExpireProperties(): int
    {
        $expiredProperties = Property::withoutGlobalScopes()
            ->whereIn('moderation_status', [ModerationStatus::APPROVED->value, ModerationStatus::PUBLISHED->value])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredProperties as $property) {
            $property->update([
                'moderation_status' => ModerationStatus::EXPIRED,
                'expiry_notified_at' => now(),
            ]);

            PropertyModerationReview::create([
                'property_id' => $property->id,
                'action' => 'expired',
                'notes' => 'Listing automatically marked as expired upon reaching end of duration.',
            ]);

            AuditLogger::log(
                event: 'property_expired',
                auditableType: Property::class,
                auditableId: $property->id,
                description: "Property '{$property->unique_code}' expired automatically."
            );

            // Log or trigger notification (simulated/dispatched once)
            Log::info("Notification dispatched for expired property {$property->unique_code} to creator {$property->creator_user_id}");

            $count++;
        }

        return $count;
    }
}

