<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            // Utilities
            ['name' => 'Electricity', 'slug' => 'electricity', 'category' => 'utilities', 'icon' => 'zap'],
            ['name' => 'Sui Gas', 'slug' => 'sui-gas', 'category' => 'utilities', 'icon' => 'flame'],
            ['name' => 'Water Supply', 'slug' => 'water-supply', 'category' => 'utilities', 'icon' => 'droplet'],
            ['name' => 'Sewerage', 'slug' => 'sewerage', 'category' => 'utilities', 'icon' => 'grid'],

            // Plot Features
            ['name' => 'Corner Plot', 'slug' => 'corner-plot', 'category' => 'plot_features', 'icon' => 'maximize-2'],
            ['name' => 'Facing Park', 'slug' => 'facing-park', 'category' => 'plot_features', 'icon' => 'trees'],
            ['name' => 'Main Boulevard', 'slug' => 'main-boulevard', 'category' => 'plot_features', 'icon' => 'navigation'],
            ['name' => 'West Open', 'slug' => 'west-open', 'category' => 'plot_features', 'icon' => 'sun'],
            ['name' => 'Direct Access to Ring Road', 'slug' => 'ring-road-access', 'category' => 'plot_features', 'icon' => 'map-pin'],

            // Building Features
            ['name' => 'Basement', 'slug' => 'basement', 'category' => 'building_features', 'icon' => 'layers'],
            ['name' => 'Swimming Pool', 'slug' => 'swimming-pool', 'category' => 'building_features', 'icon' => 'anchor'],
            ['name' => 'Servant Quarter', 'slug' => 'servant-quarter', 'category' => 'building_features', 'icon' => 'home'],
            ['name' => 'Home Theater', 'slug' => 'home-theater', 'category' => 'building_features', 'icon' => 'film'],
            ['name' => 'Solar Energy System', 'slug' => 'solar-energy-system', 'category' => 'building_features', 'icon' => 'sun'],
            ['name' => 'Imported Kitchen Fixtures', 'slug' => 'imported-kitchen', 'category' => 'building_features', 'icon' => 'coffee'],
            ['name' => 'Lawn / Garden', 'slug' => 'lawn-garden', 'category' => 'building_features', 'icon' => 'feather'],

            // Community & Society Features
            ['name' => 'Gated Community', 'slug' => 'gated-community', 'category' => 'community_features', 'icon' => 'shield'],
            ['name' => '24/7 Security Staff', 'slug' => 'security-staff', 'category' => 'community_features', 'icon' => 'user-check'],
            ['name' => 'CCTV Monitoring', 'slug' => 'cctv-monitoring', 'category' => 'community_features', 'icon' => 'camera'],
            ['name' => 'Grand Mosque Nearby', 'slug' => 'mosque-nearby', 'category' => 'community_features', 'icon' => 'moon'],
            ['name' => 'Commercial Area Nearby', 'slug' => 'commercial-area-nearby', 'category' => 'community_features', 'icon' => 'shopping-bag'],
        ];

        foreach ($amenities as $item) {
            Amenity::updateOrCreate(['slug' => $item['slug']], $item);
        }
    }
}

