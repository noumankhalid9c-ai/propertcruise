<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\InventoryProperty;
use App\Models\Lead;
use App\Models\Role;
use App\Models\ScraperBatch;
use App\Models\ScraperExtractedProperty;
use App\Models\ScraperMessage;
use App\Models\User;
use App\Services\PropertyCruise\Parser\DealerMessageParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DataScraperTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSuperAdmin(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => UserRole::SUPER_ADMIN->value],
            ['name' => 'Super Admin', 'scope' => 'global', 'is_system' => true]
        );

        $user = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin-scraper@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_b2b_user_cannot_access_data_scraper(): void
    {
        $b2b = User::withoutGlobalScopes()->create([
            'name' => 'Agency Staff',
            'email' => 'staff-scraper@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        $this->actingAs($b2b)->get(route('admin.scraper.index'))->assertStatus(403);
    }

    public function test_extracts_all_special_formats_and_separates_dealers_by_hash_separator(): void
    {
        $admin = $this->makeSuperAdmin();

        $raw = <<<TEXT
Phase 8
T (3 kanal 17marla Tow side open) @ 3250 Lac
V 1244+45 @ 1150 Lac
Broadway Commercial
W 88 (21.5 Marla) @ 800 Lac
🌎 Muhammad Ateeq
03214739748
----------
Phase 6
Y 2568+2569 @ 950Lacs
Y_5252 @65Lacs
T_3677/9 = 225lac
Alhamdulillah Zatii biyana
Ch Husnain
03215268577
TEXT;

        $res = $this->actingAs($admin)->post(route('admin.scraper.extract'), [
            'raw_messages' => $raw,
        ]);

        $res->assertRedirect();
        $this->assertDatabaseCount('scraper_batches', 1);
        $this->assertDatabaseCount('scraper_messages', 2);
        $this->assertDatabaseCount('scraper_extracted_properties', 6);
        // Save-First rule: NEVER auto-insert into Inventory Bank or Global Leads
        $this->assertDatabaseCount('inventory_properties', 0);
        $this->assertDatabaseCount('leads', 0);

        $batch = ScraperBatch::firstOrFail();
        $this->assertSame(2, $batch->total_messages);
        $this->assertSame(6, $batch->total_properties);

        // Verify Message 1 dealer isolation & formats
        $msg1 = ScraperMessage::where('message_index', 1)->firstOrFail();
        $this->assertSame('Muhammad Ateeq', $msg1->dealer_name);
        $this->assertSame('03214739748', $msg1->dealer_phone);

        $kanal = ScraperExtractedProperty::where('scraper_message_id', $msg1->id)->where('block', 'T')->firstOrFail();
        $this->assertSame('3 Kanal 17 Marla', $kanal->size);
        $this->assertSame('Two Side Open', $kanal->facing);
        $this->assertSame(3250.0, (float) $kanal->demand);
        $this->assertSame('Lac', $kanal->demand_unit);
        $this->assertSame('Muhammad Ateeq', $kanal->dealer_name);

        $pair1 = ScraperExtractedProperty::where('plot_number', '1244+45')->firstOrFail();
        $this->assertSame('V', $pair1->block);
        $this->assertSame('1244+45', $pair1->property_pair);
        $this->assertSame(1150.0, (float) $pair1->demand);

        $comm = ScraperExtractedProperty::where('plot_number', '88')->firstOrFail();
        $this->assertSame('Commercial', $comm->property_type);
        $this->assertSame('21.5 Marla', $comm->size);
        $this->assertSame(800.0, (float) $comm->demand);

        // Verify Message 2 dealer isolation & exact plot format preservation
        $msg2 = ScraperMessage::where('message_index', 2)->firstOrFail();
        $this->assertSame('Ch Husnain', $msg2->dealer_name);
        $this->assertSame('03215268577', $msg2->dealer_phone);

        $slashPlot = ScraperExtractedProperty::where('plot_number', '3677/9')->firstOrFail();
        $this->assertSame('T', $slashPlot->block);
        $this->assertSame(225.0, (float) $slashPlot->demand);
        $this->assertSame('Ch Husnain', $slashPlot->dealer_name);

        $underscorePlot = ScraperExtractedProperty::where('plot_number', '5252')->firstOrFail();
        $this->assertSame('Y', $underscorePlot->block);
        $this->assertSame(65.0, (float) $underscorePlot->demand);
    }

    public function test_save_to_inventory_and_convert_to_global_leads_prevent_duplicates(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)->post(route('admin.scraper.extract'), [
            'raw_messages' => "Phase 8\nY_5252 @65Lacs\nCh Husnain\n03215268577",
        ]);

        $row = ScraperExtractedProperty::firstOrFail();

        // Save to Inventory Bank
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.save_to_inventory'), ['ids' => [$row->id]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 1, 'already_converted_count' => 0]);

        $this->assertDatabaseCount('inventory_properties', 1);
        $inv = InventoryProperty::firstOrFail();
        $this->assertSame('5252', $inv->plot_no);
        $this->assertSame('Ch Husnain', $inv->dealer_name);

        // Second save is idempotent (prevent duplicate)
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.save_to_inventory'), ['ids' => [$row->id]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 0, 'already_converted_count' => 1]);

        // Convert to Global Leads
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.convert_to_leads'), ['ids' => [$row->id], 'priority' => 'high'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 1, 'already_converted_count' => 0]);

        $this->assertDatabaseCount('leads', 1);
        $lead = Lead::firstOrFail();
        $this->assertSame('scraper:' . $row->id, $lead->inventory_source_ref);

        // Second conversion prevented
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.convert_to_leads'), ['ids' => [$row->id]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 0, 'already_converted_count' => 1]);
    }

    public function test_individual_conversion_duplicate_guard_and_incomplete_record_flagging(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)->post(route('admin.scraper.extract'), [
            'raw_messages' => "Phase 8\nT_1022+1023 @ 900 Lac\nZ 44 (10 Marla)\n03214739748",
        ]);

        // Record 1: T_1022+1023 preserved with pair_plots in original_data
        $pair = ScraperExtractedProperty::where('plot_number', '1022+1023')->firstOrFail();
        $this->assertSame('1022+1023', $pair->property_pair);
        $this->assertSame(['1022', '1023'], $pair->original_data['pair_plots'] ?? []);

        // Record 2: Z 44 missing demand -> saved with Needs Review, not discarded
        $incomplete = ScraperExtractedProperty::where('plot_number', '44')->firstOrFail();
        $this->assertSame('Needs Review', $incomplete->extraction_status);
        $this->assertContains('demand', $incomplete->uncertain_fields);

        // Individual conversion with correction
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.convert_single_inventory', $pair->id), [
                'phase' => 'Phase 8',
                'block' => 'T',
                'plot_number' => '1022+1023',
                'demand' => 925,
                'demand_unit' => 'Lac',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $pair->refresh();
        $this->assertSame('Converted', $pair->inventory_conversion_status);
        $this->assertNotNull($pair->inventory_property_id);

        // Duplicate individual conversion blocked
        $this->actingAs($admin)
            ->postJson(route('admin.scraper.convert_single_inventory', $pair->id), [])
            ->assertStatus(409)
            ->assertJson(['already_converted' => true]);

        // Dashboard filter works
        $this->actingAs($admin)
            ->get(route('admin.scraper.index', ['conversion_status' => 'Converted']))
            ->assertStatus(200)
            ->assertSee('1022+1023');
    }

    public function test_handles_block_headers_abbreviations_hyphens_bullets_and_inline_splits(): void
    {
        $admin = $this->makeSuperAdmin();

        $raw = <<<TEXT
Phase 8
Block V
1. 80 1K Corner @ 4.50 Cr
2. 1102+1103 @ 750L
Phase 7
Q-821 10M 70ft @ 335 Lac | F/660 2K @ 325 Lac
Sh Rizwan
+92 321 945 0484
TEXT;

        $this->actingAs($admin)->post(route('admin.scraper.extract'), [
            'raw_messages' => $raw,
        ])->assertRedirect();

        $this->assertDatabaseCount('scraper_extracted_properties', 4);

        $p80 = ScraperExtractedProperty::where('plot_number', '80')->firstOrFail();
        $this->assertSame('V', $p80->block);
        $this->assertSame('1 Kanal', $p80->size);
        $this->assertSame('Corner', $p80->corner);
        $this->assertSame(4.5, (float) $p80->demand);
        $this->assertSame('Crore', $p80->demand_unit);
        $this->assertSame('03219450484', $p80->dealer_phone);

        $q821 = ScraperExtractedProperty::where('plot_number', '821')->firstOrFail();
        $this->assertSame('Q', $q821->block);
        $this->assertSame('10 Marla', $q821->size);
        $this->assertSame('70 FT', $q821->road_width);

        $f660 = ScraperExtractedProperty::where('plot_number', '660')->firstOrFail();
        $this->assertSame('F', $f660->block);
        $this->assertSame('2 Kanal', $f660->size);
        $this->assertSame(325.0, (float) $f660->demand);
    }

    public function test_v13_parser_endpoints_and_plot_first_format_work(): void
    {
        $admin = $this->makeSuperAdmin();

        $raw = "DHA Phase 8\n379-A @ 550 Lac Corner DB Pole Clear\nTariq 03001234567";
        $res = $this->actingAs($admin)
            ->postJson(route('property-cruise.parser.parse'), ['raw_messages' => $raw])
            ->assertOk()
            ->assertJsonPath('message_count', 1)
            ->assertJsonPath('inventory_count', 1)
            ->assertJsonPath('inventory.0.Block', 'A')
            ->assertJsonPath('inventory.0.Demand', 550);

        $this->assertSame('379', $res->json('inventory.0')['Plot No.']);

        $this->actingAs($admin)
            ->post(route('property-cruise.parser.export-csv'), ['raw_messages' => $raw])
            ->assertOk();
    }

    public function test_v13_full_fixture_regression_and_txt_file_upload(): void
    {
        $admin = $this->makeSuperAdmin();
        $rawInput = file_get_contents(base_path('tests/fixtures/v13/dealer_messages_input.txt'));
        $res = app(DealerMessageParser::class)->parse($rawInput);

        $this->assertSame(66, $res['message_count']);
        $this->assertGreaterThanOrEqual(464, $res['inventory_count']);

        // Verify TXT file upload into Data Scraper
        $file = UploadedFile::fake()->createWithContent(
            'dealers.txt',
            "DHA Phase 8\nD-35 @ 4.25 Crore Corner\nN-510+511 @ 13 Crore\nAhmad Ali\n0321-4000071"
        );

        $this->actingAs($admin)
            ->post(route('admin.scraper.extract'), ['txt_file' => $file])
            ->assertRedirect();

        $d35 = ScraperExtractedProperty::where('plot_number', '35')->firstOrFail();
        $this->assertSame('D', $d35->block);
        $this->assertSame(425.0, (float) $d35->demand);
        $this->assertSame('Corner', $d35->corner);

        $pair = ScraperExtractedProperty::where('plot_number', '510+511')->firstOrFail();
        $this->assertSame('N', $pair->block);
        $this->assertSame(1300.0, (float) $pair->demand);
    }
}
