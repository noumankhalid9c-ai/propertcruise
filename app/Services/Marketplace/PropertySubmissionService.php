<?php

namespace App\Services\Marketplace;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyStatus;
use App\Models\Company;
use App\Models\Property;
use App\Models\PropertyMedia;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscription\QuotaManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertySubmissionService
{
    public function __construct(
        protected QuotaManager $quotaManager,
        protected DuplicatePropertyDetectorService $duplicateDetector
    ) {
    }

    /**
     * Save property listing as a Draft (not submitted for moderation yet).
     */
    public function saveDraft(array $data, ?User $user = null, ?Company $company = null): Property
    {
        return DB::transaction(function () use ($data, $user, $company) {
            $unit = AreaUnit::tryFrom($data['size_unit'] ?? 'marla') ?? AreaUnit::MARLA;
            $sizeInSqft = $unit->toSquareFeet((float)($data['size'] ?? 0));
            $uniqueCode = 'PC-' . strtoupper(Str::random(4)) . '-' . mt_rand(1000, 9999);

            $property = Property::withoutGlobalScopes()->create([
                'company_id' => $company?->id,
                'creator_user_id' => $user?->id,
                'assigned_agent_id' => $data['assigned_agent_id'] ?? $user?->id,
                'location_id' => $data['location_id'],
                'unique_code' => $uniqueCode,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']) . '-' . strtolower(Str::random(6)),
                'description' => $data['description'] ?? null,
                'property_type' => $data['property_type'],
                'purpose' => $data['purpose'] ?? 'for_sale',
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::DRAFT,
                'price' => $data['price'],
                'currency' => $data['currency'] ?? 'PKR',
                'size' => $data['size'],
                'size_unit' => $data['size_unit'] ?? 'marla',
                'size_in_sqft' => $sizeInSqft,
                'bedrooms' => $data['bedrooms'] ?? null,
                'bathrooms' => $data['bathrooms'] ?? null,
                'furnishing' => $data['furnishing'] ?? null,
                'construction_status' => $data['construction_status'] ?? null,
                'address_details' => $data['address_details'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_public' => $data['is_public'] ?? true,
                'is_featured' => false,
                'is_verified' => false,
                'features' => $data['features'] ?? [],
                'specifications' => $data['specifications'] ?? [],
            ]);

            $this->syncRelations($property, $data);

            AuditLogger::log(
                event: 'property_saved_draft',
                auditableType: Property::class,
                auditableId: $property->id,
                description: "Property '{$property->title}' saved as draft."
            );

            return $property;
        });
    }

    /**
     * Submit a property for publication / inventory.
     */
    public function submit(array $data, ?User $user = null, ?Company $company = null): Property
    {
        return DB::transaction(function () use ($data, $user, $company) {
            // 1. Quota Enforcement if submitted by an agency workspace
            if ($company) {
                $this->quotaManager->canCreateListing($company, throw: true);
            }

            // 2. Normalize Size to Square Feet
            $unit = AreaUnit::tryFrom($data['size_unit']) ?? AreaUnit::MARLA;
            $sizeInSqft = $unit->toSquareFeet((float)$data['size']);

            // 3. Duplicate Listing Detection Check
            $duplicateCheck = $this->duplicateDetector->detect($data, $sizeInSqft);

            // 4. Generate Unique Code
            $uniqueCode = 'PC-' . strtoupper(Str::random(4)) . '-' . mt_rand(1000, 9999);

            // 5. Create Property Record
            $property = Property::withoutGlobalScopes()->create([
                'company_id' => $company?->id,
                'creator_user_id' => $user?->id,
                'assigned_agent_id' => $data['assigned_agent_id'] ?? $user?->id,
                'location_id' => $data['location_id'],
                'unique_code' => $uniqueCode,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']) . '-' . strtolower(Str::random(6)),
                'description' => $data['description'] ?? null,
                'property_type' => $data['property_type'],
                'purpose' => $data['purpose'],
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::PENDING_APPROVAL,
                'submitted_at' => now(),
                'price' => $data['price'],
                'currency' => $data['currency'] ?? 'PKR',
                'size' => $data['size'],
                'size_unit' => $data['size_unit'],
                'size_in_sqft' => $sizeInSqft,
                'bedrooms' => $data['bedrooms'] ?? null,
                'bathrooms' => $data['bathrooms'] ?? null,
                'furnishing' => $data['furnishing'] ?? null,
                'construction_status' => $data['construction_status'] ?? null,
                'address_details' => $data['address_details'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_public' => $data['is_public'] ?? true,
                'is_featured' => false,
                'is_verified' => false,
                'duplicate_of_property_id' => $duplicateCheck['matched_property']?->id,
                'duplicate_similarity_score' => $duplicateCheck['similarity_score'],
                'is_duplicate_dismissed' => false,
                'phone_verified_at' => $user?->phone_verified_at,
                'expires_at' => now()->addDays(60),
                'features' => $data['features'] ?? [],
                'specifications' => $data['specifications'] ?? [],
            ]);

            $this->syncRelations($property, $data);

            // 6. If suspected duplicate, flag in moderation reviews
            if ($duplicateCheck['is_duplicate']) {
                $matchedCode = $duplicateCheck['matched_property']?->unique_code ?? 'another listing';
                $reasonsText = implode(', ', $duplicateCheck['reasons']);
                $property->moderationReviews()->create([
                    'action' => 'flagged_duplicate',
                    'rejection_reason' => 'duplicate',
                    'notes' => "Duplicate detection alert: Matches {$matchedCode} with similarity score {$duplicateCheck['similarity_score']}%. Indicators: {$reasonsText}.",
                ]);
            }

            AuditLogger::log(
                event: 'property_submitted',
                auditableType: Property::class,
                auditableId: $property->id,
                description: "Property '{$property->title}' submitted for moderation."
            );

            return $property;
        });
    }

    /**
     * Submit an existing Draft property for moderation.
     */
    public function submitDraft(Property $property, ?User $user = null): Property
    {
        $duplicateCheck = $this->duplicateDetector->detect($property);

        $property->update([
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'submitted_at' => now(),
            'duplicate_of_property_id' => $duplicateCheck['matched_property']?->id,
            'duplicate_similarity_score' => $duplicateCheck['similarity_score'],
            'is_duplicate_dismissed' => false,
            'expires_at' => now()->addDays(60),
        ]);

        if ($duplicateCheck['is_duplicate']) {
            $matchedCode = $duplicateCheck['matched_property']?->unique_code ?? 'another listing';
            $property->moderationReviews()->create([
                'action' => 'flagged_duplicate',
                'rejection_reason' => 'duplicate',
                'notes' => "Draft submitted: Suspected duplicate of {$matchedCode} (Similarity score: {$duplicateCheck['similarity_score']}%).",
            ]);
        }

        AuditLogger::log(
            event: 'draft_property_submitted',
            auditableType: Property::class,
            auditableId: $property->id,
            description: "Draft property '{$property->unique_code}' submitted for approval."
        );

        return $property;
    }

    /**
     * Sync relations such as amenities and media.
     */
    protected function syncRelations(Property $property, array $data): void
    {
        if (!empty($data['amenity_ids'])) {
            $property->amenities()->sync($data['amenity_ids']);
        }

        if (!empty($data['media'])) {
            $order = 1;
            foreach ($data['media'] as $mediaItem) {
                PropertyMedia::create([
                    'property_id' => $property->id,
                    'file_path' => $mediaItem['path'] ?? 'properties/default.jpg',
                    'file_url' => $mediaItem['url'] ?? $mediaItem['path'],
                    'media_type' => $mediaItem['type'] ?? 'image',
                    'order_index' => $order,
                    'is_primary' => $order === 1,
                ]);
                $order++;
            }
        }
    }
}
