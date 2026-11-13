<?php

namespace App\Services\Marketplace;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyStatus;
use App\Models\Amenity;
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
    public function __construct(protected QuotaManager $quotaManager)
    {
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
            $unit = AreaUnit::from($data['size_unit']);
            $sizeInSqft = $unit->toSquareFeet((float)$data['size']);

            // 3. Duplicate Listing Detection Check
            $isSuspectedDuplicate = $this->checkDuplicateListing($data, $sizeInSqft);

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
                'moderation_status' => ModerationStatus::PENDING,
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
                'expires_at' => now()->addDays(60), // 60 days listing lifecycle
                'features' => $data['features'] ?? [],
                'specifications' => $data['specifications'] ?? [],
            ]);

            // 6. Attach Amenities
            if (!empty($data['amenity_ids'])) {
                $property->amenities()->sync($data['amenity_ids']);
            }

            // 7. Attach Media Items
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

            // 8. If suspected duplicate, flag in moderation review
            if ($isSuspectedDuplicate) {
                $property->moderationReviews()->create([
                    'action' => 'flagged_duplicate',
                    'rejection_reason' => 'duplicate',
                    'notes' => 'Automated fraud prevention: A property with similar location, price, and dimensions already exists.',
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
     * Heuristic duplicate listing check.
     */
    protected function checkDuplicateListing(array $data, float $sizeInSqft): bool
    {
        $price = (float)$data['price'];
        $priceTolerance = $price * 0.05; // 5% price window

        return Property::withoutGlobalScopes()
            ->where('location_id', $data['location_id'])
            ->where('property_type', $data['property_type'])
            ->where('purpose', $data['purpose'])
            ->whereBetween('size_in_sqft', [$sizeInSqft - 15, $sizeInSqft + 15])
            ->whereBetween('price', [$price - $priceTolerance, $price + $priceTolerance])
            ->where('status', PropertyStatus::AVAILABLE->value)
            ->exists();
    }
}

