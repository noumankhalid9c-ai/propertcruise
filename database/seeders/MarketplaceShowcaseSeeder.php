<?php

namespace Database\Seeders;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Models\Company;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyMedia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketplaceShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        if (!$company) return;

        $owner = User::withoutGlobalScopes()->where('company_id', $company->id)->first();
        $agent = User::withoutGlobalScopes()->where('company_id', $company->id)->where('id', '!=', $owner?->id)->first() ?? $owner;

        $dha6 = Location::where('name', 'LIKE', '%Phase 6%')->first() ?? Location::first();
        $dha5 = Location::where('name', 'LIKE', '%Phase 5%')->first() ?? $dha6;
        $dha4 = Location::where('name', 'LIKE', '%Phase 4%')->first() ?? $dha6;
        $bahria = Location::where('name', 'LIKE', '%Bahria%')->first() ?? $dha6;
        $lakeCity = Location::where('name', 'LIKE', '%Lake City%')->first() ?? $dha6;
        $gulberg = Location::where('name', 'LIKE', '%Gulberg%')->first() ?? $dha6;

        $properties = [
            [
                'slug' => 'dha-phase-6-luxury-1-kanal-corner-villa',
                'title' => 'DHA Phase 6 Luxury 1 Kanal Corner Villa',
                'description' => 'Spectacular architectural masterpiece situated on prime corner boulevard in DHA Phase 6. Features 5 lavish master bedrooms with Spanish porcelain baths, bespoke Italian kitchen with SMEG appliances, home theater, heated basement swimming pool, and German solar system.',
                'property_type' => 'house',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 98500000,
                'size' => 1,
                'size_unit' => AreaUnit::KANAL,
                'bedrooms' => 5,
                'bathrooms' => 6,
                'location_id' => $dha6->id,
                'address_details' => 'Sector J, Main Boulevard, DHA Phase 6, Lahore',
                'image' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80',
                'features' => ['Corner Plot', 'Swimming Pool', 'Basement', 'Solar Power', 'Servant Quarters'],
            ],
            [
                'slug' => '10-marla-brand-new-modern-house-bahria-town-sector-c',
                'title' => '10 Marla Brand New Modern House in Bahria Town Sector C',
                'description' => 'Modern 10 Marla double-unit house located walking distance to Grand Jamia Mosque and commercial market in Bahria Town Sector C. Solid ash wood doors, Grohe bathroom fittings, two kitchens, and rooftop BBQ terrace.',
                'property_type' => 'house',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 38000000,
                'size' => 10,
                'size_unit' => AreaUnit::MARLA,
                'bedrooms' => 4,
                'bathrooms' => 5,
                'location_id' => $bahria->id,
                'address_details' => 'Sector C, Tulip Block, Bahria Town Lahore',
                'image' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80',
                'features' => ['Park Facing', 'Double Unit', 'Rooftop Terrace', 'Commercial Nearby'],
            ],
            [
                'slug' => '5-marla-designer-house-lake-city-golf-estate',
                'title' => '5 Marla Designer House in Lake City Golf Estate',
                'description' => 'Elegantly finished 5 Marla home in Lake City Sector M-7. Gated community with 24/7 armed security, international 18-hole golf course access, backup power plant, and lush green family parks.',
                'property_type' => 'house',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 19500000,
                'size' => 5,
                'size_unit' => AreaUnit::MARLA,
                'bedrooms' => 3,
                'bathrooms' => 4,
                'location_id' => $lakeCity->id,
                'address_details' => 'Sector M-7, Lake City Golf Estate, Raiwind Road, Lahore',
                'image' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1200&q=80',
                'features' => ['Golf Course Access', 'Uninterrupted Electricity', 'Gated Security'],
            ],
            [
                'slug' => '2-kanal-spanish-executive-palace-dha-phase-5',
                'title' => '2 Kanal Spanish Executive Palace in DHA Phase 5',
                'description' => 'Exclusive 2 Kanal Spanish estate in DHA Phase 5 Block G. Double-height grand entrance lobby, private elevator, Jacuzzi suite, smart home automation with Crestron controls, and 6 car basement parking.',
                'property_type' => 'house',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 185000000,
                'size' => 2,
                'size_unit' => AreaUnit::KANAL,
                'bedrooms' => 6,
                'bathrooms' => 7,
                'location_id' => $dha5->id,
                'address_details' => 'Block G, Near Ring Road Interchange, DHA Phase 5, Lahore',
                'image' => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=80',
                'features' => ['Elevator', 'Smart Home', 'Basement Parking', 'Lush Lawn', 'Jacuzzi'],
            ],
            [
                'slug' => '4-marla-commercial-plaza-gulberg-main-boulevard',
                'title' => '4 Marla Commercial Plaza on Gulberg Main Boulevard',
                'description' => 'High-yield commercial building with basement, ground plus 4 floors. 100% tenanted by reputable multi-national corporate brand with long-term rental lease yielding 8.5% annual ROI.',
                'property_type' => 'commercial_plot',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 120000000,
                'size' => 4,
                'size_unit' => AreaUnit::MARLA,
                'bedrooms' => null,
                'bathrooms' => 4,
                'location_id' => $gulberg->id,
                'address_details' => 'Main Boulevard, Gulberg III, Lahore',
                'image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80',
                'features' => ['High ROI', 'Corporate Tenant', 'Main Boulevard Frontage', 'Dedicated Parking'],
            ],
            [
                'slug' => 'luxury-3-bed-penthouse-goldcrest-dha-phase-4',
                'title' => 'Luxury 3-Bed Penthouse in Goldcrest Mall DHA Phase 4',
                'description' => 'Panoramic skyline penthouse suite on top floor of Goldcrest Mall DHA Phase 4. Fully furnished with high-end designer furniture, central air-conditioning, direct elevator access, gym, and infinity pool membership.',
                'property_type' => 'flat',
                'purpose' => PropertyPurpose::FOR_RENT,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 350000, // Monthly Rent
                'size' => 12,
                'size_unit' => AreaUnit::MARLA,
                'bedrooms' => 3,
                'bathrooms' => 4,
                'location_id' => $dha4->id,
                'address_details' => 'Goldcrest Mall & Residency, DHA Phase 4, Lahore',
                'image' => 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=1200&q=80',
                'features' => ['Furnished Penthouse', 'Infinity Pool', 'Mall Access', 'Central Heating'],
            ],
        ];

        foreach ($properties as $item) {
            $existing = Property::withoutGlobalScopes()->where('slug', $item['slug'])->first();
            if ($existing) continue;

            $prop = Property::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'creator_user_id' => $owner->id,
                'assigned_agent_id' => $agent->id,
                'location_id' => $item['location_id'],
                'slug' => $item['slug'],
                'title' => $item['title'],
                'description' => $item['description'],
                'property_type' => $item['property_type'],
                'purpose' => $item['purpose'],
                'status' => $item['status'],
                'moderation_status' => $item['moderation_status'],
                'price' => $item['price'],
                'currency' => 'PKR',
                'size' => $item['size'],
                'size_unit' => $item['size_unit'],
                'bedrooms' => $item['bedrooms'],
                'bathrooms' => $item['bathrooms'],
                'construction_status' => 'ready',
                'furnishing' => 'furnished',
                'address_details' => $item['address_details'],
                'is_public' => true,
                'is_featured' => true,
                'is_verified' => true,
                'verified_at' => now(),
                'features' => $item['features'],
            ]);

            PropertyMedia::create([
                'property_id' => $prop->id,
                'file_path' => "demo/{$item['slug']}.jpg",
                'file_url' => $item['image'],
                'media_type' => 'image',
                'is_primary' => true,
                'order_index' => 1,
            ]);
        }
    }
}

