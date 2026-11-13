<?php

namespace Tests\Feature;

use App\Enums\AreaUnit;
use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Location;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unapproved_property_is_hidden_from_public_marketplace_until_approved(): void
    {
        $location = Location::create(['name' => 'Bahria Town', 'slug' => 'bahria-town', 'type' => LocationType::SOCIETY]);

        $superAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'admin@propertcruise.com',
            'user_type' => UserType::PLATFORM,
            'password' => bcrypt('password'),
        ]);
        $adminRole = Role::create(['name' => 'Super Admin', 'slug' => UserRole::SUPER_ADMIN->value, 'is_system' => true]);
        $superAdmin->roles()->attach($adminRole->id);

        // 1. Create property in PENDING moderation
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $location->id,
            'unique_code' => 'PC-BAHRIA-1',
            'title' => 'Pending 5 Marla Plot',
            'slug' => 'pending-plot',
            'property_type' => 'residential_plot',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING,
            'price' => 7500000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'is_public' => true,
        ]);

        // 2. Public marketplace query should return 0 results
        $publicRes = $this->getJson('/api/v1/properties');
        $publicRes->assertStatus(200)->assertJsonPath('data.total', 0);

        // 3. Super Admin approves the property
        $moderateRes = $this->actingAs($superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'approve',
                'notes' => 'Verified property listing deeds.',
            ]);

        $moderateRes->assertStatus(200);

        // 4. Public marketplace query now includes the property!
        $publicResAfter = $this->getJson('/api/v1/properties');
        $publicResAfter->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', 'Pending 5 Marla Plot');
    }

    public function test_super_admin_can_reject_listing_with_reason(): void
    {
        $location = Location::create(['name' => 'Bahria Town', 'slug' => 'bahria-town', 'type' => LocationType::SOCIETY]);

        $superAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'admin@propertcruise.com',
            'user_type' => UserType::PLATFORM,
            'password' => bcrypt('password'),
        ]);
        $adminRole = Role::create(['name' => 'Super Admin', 'slug' => UserRole::SUPER_ADMIN->value, 'is_system' => true]);
        $superAdmin->roles()->attach($adminRole->id);

        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $location->id,
            'unique_code' => 'PC-FAKE-101',
            'title' => 'Suspicious Listing with Unrealistic Price',
            'slug' => 'suspicious-listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING,
            'price' => 1000, // Misleading price
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
            'is_public' => true,
        ]);

        $response = $this->actingAs($superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'reject',
                'rejection_reason' => 'misleading_price',
                'notes' => '1 Kanal house cannot be listed for PKR 1,000.',
            ]);

        $response->assertStatus(200);

        $this->assertEquals(ModerationStatus::REJECTED, $property->fresh()->moderation_status);
        $this->assertDatabaseHas('property_moderation_reviews', [
            'property_id' => $property->id,
            'action' => 'rejected',
            'rejection_reason' => 'misleading_price',
        ]);
    }
}

