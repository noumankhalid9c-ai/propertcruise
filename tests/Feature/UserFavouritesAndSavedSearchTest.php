<?php

namespace Tests\Feature;

use App\Enums\AreaUnit;
use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Enums\UserType;
use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserFavouritesAndSavedSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_favourite_and_retrieve_wishlist(): void
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Buyer Ahmed',
            'email' => 'ahmed@gmail.com',
            'user_type' => UserType::PUBLIC_USER,
            'password' => bcrypt('password'),
        ]);

        $location = Location::create(['name' => 'Lake City', 'slug' => 'lake-city', 'type' => LocationType::SOCIETY]);

        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $location->id,
            'unique_code' => 'PC-LC-10',
            'title' => '10 Marla Golf Estate Villa',
            'slug' => '10-marla-golf-estate',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 45000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
            'is_public' => true,
        ]);

        // 1. Toggle Favourite (Add)
        $toggleRes = $this->actingAs($user)
            ->postJson("/api/v1/user/favourites/{$property->id}");

        $toggleRes->assertStatus(200)
            ->assertJsonPath('data.is_favourited', true);

        $this->assertDatabaseHas('user_favourites', [
            'user_id' => $user->id,
            'property_id' => $property->id,
        ]);

        // 2. Fetch User Favourites
        $listRes = $this->actingAs($user)->getJson('/api/v1/user/favourites');
        $listRes->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', '10 Marla Golf Estate Villa');

        // 3. Toggle Favourite again (Remove)
        $toggleAgainRes = $this->actingAs($user)
            ->postJson("/api/v1/user/favourites/{$property->id}");

        $toggleAgainRes->assertStatus(200)
            ->assertJsonPath('data.is_favourited', false);

        $this->assertDatabaseMissing('user_favourites', [
            'user_id' => $user->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_user_can_save_search_with_criteria(): void
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Investor Malik',
            'email' => 'malik@investor.com',
            'user_type' => UserType::PUBLIC_USER,
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/user/saved-searches', [
            'name' => 'DHA Phase 6 Plots under 5 Crore',
            'criteria' => [
                'city' => 'Lahore',
                'society' => 'DHA Defence',
                'phase' => 'Phase 6',
                'purpose' => 'for_sale',
                'property_type' => 'residential_plot',
                'max_price' => 50000000,
            ],
            'email_alerts_enabled' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'DHA Phase 6 Plots under 5 Crore')
            ->assertJsonPath('data.criteria.max_price', 50000000);

        $this->assertDatabaseHas('saved_searches', [
            'user_id' => $user->id,
            'name' => 'DHA Phase 6 Plots under 5 Crore',
        ]);
    }
}

