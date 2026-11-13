<?php

namespace App\Services\Marketplace;

use App\Enums\ModerationStatus;
use App\Models\Property;
use App\Models\PropertyModerationReview;
use App\Models\User;
use App\Services\Audit\AuditLogger;

class PropertyModerationService
{
    /**
     * Approve a property listing for publication on the public marketplace.
     */
    public function approve(Property $property, User $admin, ?string $notes = null): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::APPROVED,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'approved',
            'notes' => $notes ?? 'Property listing approved for public marketplace.',
        ]);

        AuditLogger::log(
            event: 'property_approved',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' was approved by Super Admin."
        );

        return $property;
    }

    /**
     * Reject a property listing with clear reason and notes.
     */
    public function reject(Property $property, User $admin, string $reason, string $notes): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::REJECTED,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'rejected',
            'rejection_reason' => $reason,
            'notes' => $notes,
        ]);

        AuditLogger::log(
            event: 'property_rejected',
            auditableType: Property::class,
            auditableId: $property->id,
            newValues: ['reason' => $reason, 'notes' => $notes],
            description: "Property '{$property->unique_code}' was rejected. Reason: {$reason}."
        );

        return $property;
    }

    /**
     * Toggle official verification badge for listing (e.g. verified title deeds, physical visit).
     */
    public function toggleVerifiedBadge(Property $property, User $admin, bool $isVerified): Property
    {
        $property->update([
            'is_verified' => $isVerified,
            'verified_at' => $isVerified ? now() : null,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => $isVerified ? 'badge_verified' : 'badge_unverified',
            'notes' => $isVerified ? 'Verified listing badge granted.' : 'Verified listing badge removed.',
        ]);

        AuditLogger::log(
            event: 'property_badge_updated',
            auditableType: Property::class,
            auditableId: $property->id,
            newValues: ['is_verified' => $isVerified],
            description: "Property '{$property->unique_code}' verification badge toggled to " . ($isVerified ? 'TRUE' : 'FALSE')
        );

        return $property;
    }

    /**
     * Toggle featured status for homepage and top banner placements.
     */
    public function toggleFeatured(Property $property, bool $isFeatured): Property
    {
        $property->update(['is_featured' => $isFeatured]);
        return $property;
    }
}

