<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\City;
use App\Models\Country;
use App\Models\IntelLeadSource;
use App\Models\Phase;
use App\Models\Society;
use App\Models\State;
use Illuminate\Database\Seeder;

class IntelLocationSeeder extends Seeder
{
    public function run(): void
    {
        IntelLeadSource::firstOrCreate(['name' => 'WhatsApp Scraper'], ['channel_type' => 'whatsapp_scraper', 'is_active' => true]);
        IntelLeadSource::firstOrCreate(['name' => 'CSV / Excel Import'], ['channel_type' => 'import', 'is_active' => true]);
        IntelLeadSource::firstOrCreate(['name' => 'Manual Entry'], ['channel_type' => 'manual', 'is_active' => true]);

        // Pakistan -> Punjab -> Lahore -> DHA & Bahria Town
        $pk = Country::firstOrCreate(['name' => 'Pakistan'], ['iso_code' => 'PK', 'currency_code' => 'PKR', 'phone_code' => '+92', 'is_verified' => true]);
        $punjab = State::firstOrCreate(['country_id' => $pk->id, 'name' => 'Punjab'], ['is_verified' => true]);
        $lahore = City::firstOrCreate(['country_id' => $pk->id, 'name' => 'Lahore'], ['state_id' => $punjab->id, 'is_verified' => true]);

        $dha = Society::firstOrCreate(['city_id' => $lahore->id, 'name' => 'DHA'], ['aliases' => ['Defence', 'DHA Lahore'], 'is_verified' => true]);
        foreach (['Phase 5', 'Phase 6', 'Phase 7', 'Phase 8', 'Phase 9 Prism', 'Phase 9 Town'] as $phaseName) {
            $phase = Phase::firstOrCreate(['society_id' => $dha->id, 'name' => $phaseName], ['is_verified' => true]);
            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'] as $blk) {
                Block::firstOrCreate(['phase_id' => $phase->id, 'name' => $blk], ['is_verified' => true]);
            }
        }

        $bahria = Society::firstOrCreate(['city_id' => $lahore->id, 'name' => 'Bahria Town'], ['aliases' => ['Bahria', 'BTL'], 'is_verified' => true]);
        foreach (['Sector A', 'Sector B', 'Sector C', 'Sector D', 'Sector E', 'Sector F'] as $sec) {
            Phase::firstOrCreate(['society_id' => $bahria->id, 'name' => $sec], ['is_verified' => true]);
        }

        // UAE -> Dubai -> Downtown / Dubai Marina
        $uae = Country::firstOrCreate(['name' => 'United Arab Emirates'], ['iso_code' => 'AE', 'currency_code' => 'AED', 'phone_code' => '+971', 'is_verified' => true]);
        $dubaiEmirate = State::firstOrCreate(['country_id' => $uae->id, 'name' => 'Dubai'], ['is_verified' => true]);
        $dubaiCity = City::firstOrCreate(['country_id' => $uae->id, 'name' => 'Dubai'], ['state_id' => $dubaiEmirate->id, 'is_verified' => true]);
        Society::firstOrCreate(['city_id' => $dubaiCity->id, 'name' => 'Downtown Dubai'], ['is_verified' => true]);
        Society::firstOrCreate(['city_id' => $dubaiCity->id, 'name' => 'Dubai Marina'], ['is_verified' => true]);
    }
}
