<?php

namespace Tests\Feature;

use App\Enums\AreaUnit;
use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Models\Location;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertySearchFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_hierarchical_location_search_expands_to_child_phases_and_blocks(): void
    {
        // 1. Create Lahore -> DHA Society -> Phase 6 -> Block J
        $lahore = Location::create(['name' => 'Lahore', 'slug' => 'lahore', 'type' => LocationType::CITY]);
        $dha = Location::create(['name' => 'DHA Defence', 'slug' => 'dha-defence', 'type' => LocationType::SOCIETY, 'parent_id' => $lahore->id]);
        $phase6 = Location::create(['name' => 'Phase 6', 'slug' => 'phase-6', 'type' => LocationType::PHASE, 'parent_id' => $dha->id]);
        $blockJ = Location::create(['name' => 'Block J', 'slug' => 'block-j', 'type' => LocationType::BLOCK, 'parent_id' => $phase6->id]);

        // 2. Create listing located specifically in Block J
        Property::withoutGlobalScopes()->create([
            'location_id' => $blockJ->id,
            'unique_code' => 'PC-DHA6-101',
            'title' => '1 Kanal House in DHA Phase 6 Block J',
            'slug' => '1-kanal-house-dha-6',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 85000000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
            'is_public' => true,
        ]);

        // 3. Search querying parent DHA society ID
        $response = $this->getJson("/api/v1/properties?location_id={$dha->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', '1 Kanal House in DHA Phase 6 Block J');
    }

    public function test_marla_normalized_size_filtering(): void
    {
        $location = Location::create(['name' => 'Johar Town', 'slug' => 'johar-town', 'type' => LocationType::SOCIETY]);

        // 5 Marla house (1,125 sq ft)
        Property::withoutGlobalScopes()->create([
            'location_id' => $location->id,
            'unique_code' => 'PC-JT-5M',
            'title' => '5 Marla Brand New House in Johar Town',
            'slug' => '5-marla-house',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 22000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'is_public' => true,
        ]);

        // 10 Marla house (2,250 sq ft)
        Property::withoutGlobalScopes()->create([
            'location_id' => $location->id,
            'unique_code' => 'PC-JT-10M',
            'title' => '10 Marla House in Johar Town',
            'slug' => '10-marla-house',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 42000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
            'is_public' => true,
        ]);

        // Query specifically for 5 Marla
        $response = $this->getJson('/api/v1/properties?size_marla=5');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', '5 Marla Brand New House in Johar Town');
    }
}

