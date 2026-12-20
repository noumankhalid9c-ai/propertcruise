<?php

namespace Tests\Feature;

use App\Enums\AreaUnit;
use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPropertyListingTest extends TestCase
{
    use RefreshDatabase;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::create([
            'name' => 'DHA Phase 6',
            'slug' => 'dha-phase-6',
            'type' => LocationType::SOCIETY,
            'city' => 'Lahore',
            'is_active' => true,
        ]);
    }

    /**
     * TEST 1: Public property listing creation form renders properly.
     */
    public function test_1_property_creation_page_renders_successfully(): void
    {
        $response = $this->get('/properties/create');
        $response->assertOk();
        $response->assertSee('List Your Property on Property Cruise');
        $response->assertSee('DHA Phase 6');
        $response->assertSee('Video Virtual Tour');
        $response->assertSee('Auto Title');

        // Alias URL /list-property also renders
        $aliasResponse = $this->get('/list-property');
        $aliasResponse->assertOk();
        $aliasResponse->assertSee('List Your Property on Property Cruise');
    }

    /**
     * TEST 2: User can submit a complete property with photos, video URL, and location.
     */
    public function test_2_user_can_submit_property_with_video_and_pictures(): void
    {
        Storage::fake('public');

        $payload = [
            'title' => '10 Marla Brand New Modern House For Sale in DHA Phase 6',
            'description' => 'Architecturally designed double-storey modern house with Italian fittings, dual kitchens and spacious bedrooms.',
            'purpose' => 'for_sale',
            'property_type' => 'house',
            'location_id' => $this->location->id,
            'city' => 'Lahore',
            'address_details' => 'Block J, Street 14, Plot 89',
            'latitude' => 31.4826,
            'longitude' => 74.4532,
            'price' => 38000000,
            'size' => 10,
            'size_unit' => 'marla',
            'bedrooms' => 4,
            'bathrooms' => 5,
            'kitchens' => 2,
            'floors' => 'Double Storey',
            'parking_spaces' => 2,
            'furnishing' => 'unfurnished',
            'construction_status' => 'brand_new',
            'features' => ['Sui Gas Installed', 'Underground Electricity', 'Solar Energy System'],
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'photo_urls' => [
                'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80',
                'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1600&q=80',
            ],
            'contact_name' => 'Chaudhry Bilal Tariq',
            'contact_phone' => '+923001234567',
            'contact_whatsapp' => '+923001234567',
            'listed_by' => 'owner',
        ];

        $response = $this->post('/properties', $payload);

        $response->assertRedirect();

        $property = Property::withoutGlobalScopes()->where('title', $payload['title'])->first();
        $this->assertNotNull($property);
        $this->assertEquals(ModerationStatus::PENDING_APPROVAL, $property->moderation_status);
        $this->assertEquals('Lahore', $property->specifications['city']);
        $this->assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $property->specifications['video_url']);
        $this->assertEquals('Chaudhry Bilal Tariq', $property->specifications['contact_name']);
        $this->assertCount(3, $property->media); // 2 images + 1 video
    }

    /**
     * TEST 3: User can save listing as draft.
     */
    public function test_3_user_can_save_property_as_draft(): void
    {
        $payload = [
            'title' => '1 Kanal Commercial Plot in Gulberg III Lahore',
            'description' => 'Prime commercial plot with high footfall location suitable for multi-storey plaza.',
            'purpose' => 'for_sale',
            'property_type' => 'commercial_plot',
            'location_id' => $this->location->id,
            'price' => 95000000,
            'size' => 1,
            'size_unit' => 'kanal',
            'contact_name' => 'Malik Real Estate',
            'contact_phone' => '+923009988776',
            'is_draft' => 1,
        ];

        $response = $this->post('/properties', $payload);
        $response->assertRedirect();

        $property = Property::withoutGlobalScopes()->where('title', $payload['title'])->first();
        $this->assertNotNull($property);
        $this->assertEquals(ModerationStatus::DRAFT, $property->moderation_status);
    }

    /**
     * TEST 4: Property detail page displays the video tour and seller contact details.
     */
    public function test_4_property_detail_renders_video_tour_and_contact(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-TEST-9999',
            'title' => 'Luxury 2 Kanal Designer Mansion with Pool',
            'slug' => 'luxury-2-kanal-designer-mansion-with-pool',
            'description' => 'Stunning 2 Kanal luxury home with private pool and cinema room.',
            'property_type' => 'house',
            'purpose' => 'for_sale',
            'price' => 145000000,
            'size' => 2,
            'size_unit' => 'kanal',
            'size_in_sqft' => 9000,
            'is_public' => true,
            'moderation_status' => ModerationStatus::APPROVED,
            'specifications' => [
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'contact_name' => 'Babar Azam',
                'contact_phone' => '+923007654321',
                'contact_whatsapp' => '+923007654321',
                'listed_by' => 'owner',
            ],
        ]);

        $response = $this->get('/properties/' . $property->slug);
        $response->assertOk();
        $response->assertSee('Luxury 2 Kanal Designer Mansion with Pool');
        $response->assertSee('Video Virtual Tour');
        $response->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ');
        $response->assertSee('Babar Azam');
        $response->assertSee('Chat on WhatsApp');
    }
}

