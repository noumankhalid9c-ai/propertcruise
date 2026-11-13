<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LahoreLocationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Country: Pakistan
        $pakistan = Location::updateOrCreate(
            ['slug' => 'pakistan', 'parent_id' => null],
            [
                'name' => 'Pakistan',
                'type' => LocationType::COUNTRY,
                'is_active' => true,
                'is_verified' => true,
                'order_index' => 1,
            ]
        );

        // 2. Province: Punjab
        $punjab = Location::updateOrCreate(
            ['slug' => 'punjab', 'parent_id' => $pakistan->id],
            [
                'name' => 'Punjab',
                'type' => LocationType::PROVINCE,
                'is_active' => true,
                'is_verified' => true,
                'order_index' => 1,
            ]
        );

        // 3. City: Lahore
        $lahore = Location::updateOrCreate(
            ['slug' => 'lahore', 'parent_id' => $punjab->id],
            [
                'name' => 'Lahore',
                'type' => LocationType::CITY,
                'aliases' => ['LHR', 'Lahore City'],
                'latitude' => 31.5204,
                'longitude' => 74.3587,
                'is_active' => true,
                'is_verified' => true,
                'order_index' => 1,
            ]
        );

        // 4. Major Lahore Housing Societies and their Phases/Sectors
        $societiesData = [
            'DHA Defence' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['DHA', 'Defence Housing Authority', 'DHA Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Phase 1' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G', 'Block H', 'Block J', 'Block K'],
                    'Phase 2' => ['Block Q', 'Block R', 'Block S', 'Block T', 'Block U', 'Block V'],
                    'Phase 3' => ['Block W', 'Block X', 'Block Y', 'Block Z'],
                    'Phase 4' => ['Block AA', 'Block BB', 'Block CC', 'Block DD', 'Block EE', 'Block FF', 'Block GG', 'Block JJ'],
                    'Phase 5' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G', 'Block H', 'Block J', 'Block K', 'Block L', 'Block M'],
                    'Phase 6' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G', 'Block H', 'Block J', 'Block K', 'Block L', 'CCA 1', 'CCA 2'],
                    'Phase 7' => ['Block P', 'Block Q', 'Block R', 'Block S', 'Block T', 'Block U', 'Block V', 'Block W', 'Block X', 'Block Y', 'Block Z'],
                    'Phase 8' => ['Block S', 'Block T', 'Block U', 'Block V', 'Block W', 'Block X', 'Block Y', 'Block Z', 'Ex Air Avenue', 'Park View'],
                    'Phase 9 Town' => ['Block A', 'Block B', 'Block C', 'Block D'],
                    'Phase 9 Prism' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G', 'Block H', 'Block J', 'Block K', 'Block L', 'Block M', 'Block N', 'Block P', 'Block Q', 'Block R'],
                    'Phase 10' => ['Block A', 'Block B'],
                    'DHA Rahbar' => ['Phase 1', 'Phase 2', 'Phase 3'],
                ],
            ],
            'Bahria Town' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Bahria', 'Bahria Town Lahore'],
                'sub_type' => LocationType::SECTOR,
                'subs' => [
                    'Sector A' => ['Bab-ul-Iqbal', 'Canal View'],
                    'Sector B' => ['Umar Block', 'Ali Block', 'Usman Block'],
                    'Sector C' => ['Iris Block', 'Jasmine Block', 'Gulbahar Block', 'Gulmohar Block', 'Nargis Block'],
                    'Sector D' => ['AA Block', 'BB Block', 'CC Block'],
                    'Sector E' => ['Rafi Block', 'Talha Block', 'Johar Block', 'Quaid Block', 'Nishtar Block'],
                    'Sector F' => ['Tauheed Block', 'Ghaznavi Block', 'Tipu Sultan Block', 'Sikandar Block'],
                    'Safari Villas' => ['Safari 1', 'Safari 2', 'Safari 3'],
                ],
            ],
            'Lake City' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Lake City Lahore', 'Lake City Holdings'],
                'sub_type' => LocationType::SECTOR,
                'subs' => [
                    'Sector M1' => ['Block A', 'Block B'],
                    'Sector M2' => ['Block A', 'Block B'],
                    'Sector M3' => ['Block A', 'Block Extension'],
                    'Sector M4' => ['Golf Estate 1', 'Golf Estate 2'],
                    'Sector M5' => ['Block A', 'Block B'],
                    'Sector M7' => ['Block A', 'Block B', 'Block C'],
                ],
            ],
            'Gulberg' => [
                'type' => LocationType::AREA,
                'aliases' => ['Gulberg Lahore', 'Central Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Gulberg II' => ['Main Market', 'Zafar Ali Road'],
                    'Gulberg III' => ['MM Alam Road', 'Ghalib Market', 'Kasuri Road', 'Ali Jeb'],
                ],
            ],
            'Johar Town' => [
                'type' => LocationType::AREA,
                'aliases' => ['Johar Town Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Phase 1' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G'],
                    'Phase 2' => ['Block H', 'Block J', 'Block K', 'Block L', 'Block M', 'Block N', 'Block P', 'Block Q', 'Block R'],
                ],
            ],
            'LDA City' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['LDA', 'LDA City Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Jinnah Sector' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F', 'Block G'],
                    'Iqbal Sector' => ['Block A', 'Block B'],
                ],
            ],
            'Wapda Town' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Wapda Town Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Phase 1' => ['Block A', 'Block B', 'Block C', 'Block D', 'Block E', 'Block F'],
                    'Phase 2' => ['Block G', 'Block H', 'Block J', 'Block K'],
                ],
            ],
            'Valencia Town' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Valencia', 'Valencia Housing Society'],
                'sub_type' => LocationType::BLOCK,
                'subs' => [
                    'Block A' => [], 'Block B' => [], 'Block C' => [], 'Block D' => [], 'Block E' => [], 'Block F' => [], 'Block G' => [], 'Block H' => [], 'Block J' => [], 'Block K' => [], 'Block L' => [], 'Block P' => [],
                ],
            ],
            'Model Town' => [
                'type' => LocationType::AREA,
                'aliases' => ['Model Town Lahore'],
                'sub_type' => LocationType::BLOCK,
                'subs' => [
                    'Block A' => [], 'Block B' => [], 'Block C' => [], 'Block D' => [], 'Block E' => [], 'Block F' => [], 'Block G' => [], 'Block H' => [], 'Block J' => [], 'Block K' => [], 'Block L' => [], 'Block M' => [],
                ],
            ],
            'Askari Housing' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Askari Lahore', 'Askari Schemes'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Askari 10' => ['Sector A', 'Sector B', 'Sector C'],
                    'Askari 11' => ['Sector A', 'Sector B', 'Sector C'],
                ],
            ],
            'Park View City' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Park View', 'Park View Lahore'],
                'sub_type' => LocationType::BLOCK,
                'subs' => [
                    'Tulip Block' => [], 'Rose Block' => [], 'Gold Block' => [], 'Jasmine Block' => [], 'Platinum Block' => [], 'Diamond Block' => [],
                ],
            ],
            'Etihad Town' => [
                'type' => LocationType::SOCIETY,
                'aliases' => ['Etihad Town Lahore'],
                'sub_type' => LocationType::PHASE,
                'subs' => [
                    'Phase 1' => ['Block A', 'Block B'],
                    'Phase 2' => ['Block A', 'Block B', 'Block C'],
                ],
            ],
        ];

        $order = 1;
        foreach ($societiesData as $societyName => $data) {
            $societySlug = Str::slug($societyName);
            $society = Location::updateOrCreate(
                ['slug' => $societySlug, 'parent_id' => $lahore->id],
                [
                    'name' => $societyName,
                    'type' => $data['type'],
                    'aliases' => $data['aliases'] ?? null,
                    'is_active' => true,
                    'is_verified' => true,
                    'order_index' => $order++,
                ]
            );

            $subOrder = 1;
            foreach ($data['subs'] as $subName => $blocks) {
                $subSlug = Str::slug($societySlug . '-' . $subName);
                $subLoc = Location::updateOrCreate(
                    ['slug' => $subSlug, 'parent_id' => $society->id],
                    [
                        'name' => $subName,
                        'type' => $data['sub_type'],
                        'is_active' => true,
                        'is_verified' => true,
                        'order_index' => $subOrder++,
                    ]
                );

                if (is_array($blocks)) {
                    $blockOrder = 1;
                    foreach ($blocks as $blockName) {
                        $blockSlug = Str::slug($subSlug . '-' . $blockName);
                        Location::updateOrCreate(
                            ['slug' => $blockSlug, 'parent_id' => $subLoc->id],
                            [
                                'name' => $blockName,
                                'type' => LocationType::BLOCK,
                                'is_active' => true,
                                'is_verified' => true,
                                'order_index' => $blockOrder++,
                            ]
                        );
                    }
                }
            }
        }
    }
}

