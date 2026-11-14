<?php

namespace App\Services\Marketplace;

use App\Enums\ModerationStatus;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyModerationReview;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Validation\ValidationException;

class PropertyModerationService
{
    /**
     * Approve a property listing for publication.
     */
    public function approve(Property $property, User $admin, ?string $notes = null): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::APPROVED,
            'verified_by_user_id' => $admin->id,
            'published_at' => $property->published_at ?? now(),
            'expires_at' => $property->expires_at ?? now()->addDays(60),
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'approved',
            'notes' => $notes ?? 'Property listing approved by moderation team.',
        ]);

        AuditLogger::log(
            event: 'property_approved',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' was approved by {$admin->name}."
        );

        return $property;
    }

    /**
     * Publish an approved property listing live on the marketplace.
     */
    public function publish(Property $property, User $admin, int $durationDays = 60): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::PUBLISHED,
            'published_at' => now(),
            'expires_at' => now()->addDays($durationDays),
            'verified_by_user_id' => $admin->id,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'published',
            'notes' => "Property published for {$durationDays} days.",
        ]);

        AuditLogger::log(
            event: 'property_published',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' published to public marketplace."
        );

        return $property;
    }

    /**
     * Reject a property listing with mandatory reason and notes.
     *
     * @throws ValidationException
     */
    public function reject(Property $property, User $admin, string $reason, string $notes): Property
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['rejection_reason' => 'A rejection reason is required to reject a property.']);
        }

        $property->update([
            'moderation_status' => ModerationStatus::REJECTED,
            'rejection_reason' => $reason,
            'rejection_notes' => $notes,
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
            description: "Property '{$property->unique_code}' rejected by {$admin->name}. Reason: {$reason}."
        );

        return $property;
    }

    /**
     * Request changes from listing submitter (returns to draft with feedback).
     */
    public function requestChanges(Property $property, User $admin, string $notes): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::DRAFT,
            'rejection_notes' => $notes,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'edit_requested',
            'notes' => $notes,
        ]);

        AuditLogger::log(
            event: 'property_changes_requested',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Changes requested for property '{$property->unique_code}' by {$admin->name}."
        );

        return $property;
    }

    /**
     * Resubmit an edited property for approval.
     */
    public function resubmit(Property $property, array $data, ?User $user = null): Property
    {
        $property->update(array_merge($data, [
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]));

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $user?->id,
            'action' => 'resubmitted',
            'notes' => 'Property updated and resubmitted for moderation review.',
        ]);

        AuditLogger::log(
            event: 'property_resubmitted',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' resubmitted for moderation."
        );

        return $property;
    }

    /**
     * Archive a property (removes from active searches and marketplace).
     */
    public function archive(Property $property, User $user, ?string $notes = null): Property
    {
        $property->update([
            'moderation_status' => ModerationStatus::ARCHIVED,
            'status' => PropertyStatus::UNAVAILABLE,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $user->id,
            'action' => 'archived',
            'notes' => $notes ?? 'Property listing archived.',
        ]);

        AuditLogger::log(
            event: 'property_archived',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' archived."
        );

        return $property;
    }

    /**
     * Toggle official "Verified Property" badge.
     */
    public function toggleVerifiedBadge(Property $property, User $admin, bool $isVerified, ?string $notes = null): Property
    {
        $property->update([
            'is_verified' => $isVerified,
            'verified_at' => $isVerified ? now() : null,
            'verified_by_user_id' => $isVerified ? $admin->id : null,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => $isVerified ? 'badge_verified' : 'badge_unverified',
            'notes' => $notes ?? ($isVerified ? 'Verified listing badge granted by admin.' : 'Verified listing badge removed.'),
        ]);

        AuditLogger::log(
            event: 'property_badge_updated',
            auditableType: Property::class,
            auditableId: $property->id,
            newValues: ['is_verified' => $isVerified],
            description: "Property '{$property->unique_code}' verification badge set to " . ($isVerified ? 'VERIFIED' : 'UNVERIFIED')
        );

        return $property;
    }

    /**
     * Mark property as duplicate and reject it.
     */
    public function markAsDuplicate(Property $property, Property $originalProperty, User $admin, ?string $notes = null): Property
    {
        $property->update([
            'duplicate_of_property_id' => $originalProperty->id,
            'is_duplicate_dismissed' => false,
            'moderation_status' => ModerationStatus::REJECTED,
            'rejection_reason' => 'duplicate',
            'rejection_notes' => $notes ?? "Duplicate of listing {$originalProperty->unique_code}",
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'flagged_duplicate',
            'rejection_reason' => 'duplicate',
            'notes' => $notes ?? "Marked as duplicate of {$originalProperty->unique_code}.",
        ]);

        AuditLogger::log(
            event: 'property_marked_duplicate',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Property '{$property->unique_code}' marked as duplicate of '{$originalProperty->unique_code}'."
        );

        return $property;
    }

    /**
     * Dismiss duplicate warning (false positive).
     */
    public function dismissDuplicate(Property $property, User $admin, ?string $notes = null): Property
    {
        $property->update([
            'is_duplicate_dismissed' => true,
        ]);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'duplicate_dismissed',
            'notes' => $notes ?? 'Duplicate warning dismissed by moderator as false positive.',
        ]);

        AuditLogger::log(
            event: 'duplicate_warning_dismissed',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Duplicate warning dismissed for '{$property->unique_code}'."
        );

        return $property;
    }

    /**
     * Extend listing expiry date.
     */
    public function extendExpiry(Property $property, User $admin, int $additionalDays = 30): Property
    {
        $baseDate = ($property->expires_at && $property->expires_at->isFuture()) ? $property->expires_at : now();
        $newExpiry = $baseDate->copy()->addDays($additionalDays);

        $updates = [
            'expires_at' => $newExpiry,
        ];

        if ($property->moderation_status === ModerationStatus::EXPIRED) {
            $updates['moderation_status'] = ModerationStatus::PUBLISHED;
        }

        $property->update($updates);

        PropertyModerationReview::create([
            'property_id' => $property->id,
            'reviewer_user_id' => $admin->id,
            'action' => 'expiry_extended',
            'notes' => "Listing expiry extended by {$additionalDays} days to {$newExpiry->toDateString()}.",
        ]);

        return $property;
    }

    /**
     * Toggle featured placement.
     */
    public function toggleFeatured(Property $property, bool $isFeatured): Property
    {
        $property->update(['is_featured' => $isFeatured]);
        return $property;
    }
}
