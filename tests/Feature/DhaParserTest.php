<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\ParserRecord;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DhaRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DhaParserTest extends TestCase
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
            'email' => 'superadmin-parser@propertycruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_b2b_user_cannot_access_parser(): void
    {
        $b2b = User::withoutGlobalScopes()->create([
            'name' => 'B2B Staff',
            'email' => 'staff-parser@propertycruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        $this->actingAs($b2b)->get(route('admin.parser.index'))->assertStatus(403);
    }

    public function test_dha_block_plot_subproject_demand_and_dealer_rules(): void
    {
        $this->seed(DhaRegistrySeeder::class);
        $admin = $this->makeSuperAdmin();

        $raw = <<<TEXT
Phase 3
XX-286/3 @ 650 Lac
Phase 4
HH-210 @ 4.25 Crore Corner
Phase 6
MB 503 @ 13.5 Crore Commercial
Phase 7
CCA4 144+145 @ 27 Crore Front-Back Pair
X-8 @ 12/25
Phase 8
Z3-270 @ 185 Lac
Phase 9 Prism
R-3210+3211 @ 225 Lac Pair
9 Town
A-850 @ 190 Lac
Ch Abid CEO
4star Estate
03218441596
---
Phase 10 Affidavit
A-10 @ Offer Required
Ahmad Ali
03001234567
TEXT;

        $this->actingAs($admin)->post(route('admin.parser.parse'), ['raw_messages' => $raw])->assertRedirect();

        // Extracted records automatically go to Inventory Bank
        $this->assertDatabaseCount('parser_messages', 2);
        $this->assertDatabaseCount('inventory_properties', ParserRecord::count());

        $xx = ParserRecord::where('plot_number', '286/3')->firstOrFail();
        $this->assertSame('XX', $xx->block_code);
        $this->assertSame('Phase 3', $xx->phase_label);

        $hh = ParserRecord::where('plot_number', '210')->firstOrFail();
        $this->assertSame('HH', $hh->block_code);
        $this->assertSame(425.0, (float) $hh->demand_lac);
        $this->assertTrue((bool) $hh->is_corner);

        $mb = ParserRecord::where('plot_number', '503')->firstOrFail();
        $this->assertSame('MB', $mb->block_code);
        $this->assertSame('Commercial Plot', $mb->property_type);
        $this->assertSame(1350.0, (float) $mb->demand_lac);

        $cca4 = ParserRecord::where('plot_number', '144+145')->firstOrFail();
        $this->assertSame('CCA4', $cca4->block_code);
        $this->assertSame(2700.0, (float) $cca4->demand_lac);
        $this->assertSame('Front-Back Pair', $cca4->combination_type);

        $x8 = ParserRecord::where('block_code', 'X')->where('plot_number', '8')->firstOrFail();
        $this->assertSame(1225.0, (float) $x8->demand_lac);

        $z3 = ParserRecord::where('plot_number', '270')->firstOrFail();
        $this->assertSame('Z3', $z3->block_code);
        $this->assertSame('Phase 8 Ivy Green', $z3->phase_label);

        $prism = ParserRecord::where('plot_number', '3210+3211')->firstOrFail();
        $this->assertSame('Phase 9 Prism', $prism->phase_label);
        $this->assertSame('Pair', $prism->combination_type);
        $this->assertSame('Ch Abid', $prism->dealer_name);
        $this->assertSame('4star Estate', $prism->estate_name);
        $this->assertSame('03218441596', $prism->contact_number);

        $town = ParserRecord::where('plot_number', '850')->firstOrFail();
        $this->assertSame('Phase 9 Town', $town->phase_label);

        $ph10 = ParserRecord::where('phase_label', 'Phase 10')->firstOrFail();
        $this->assertNull($ph10->demand_lac);
        $this->assertStringContainsString('Offer Required', (string) $ph10->remarks);
        $this->assertSame('File / Affidavit / Allocation', $ph10->property_type);

        // Re-running approve_save safely skips already-committed records without duplicating
        $beforeCount = \App\Models\InventoryProperty::count();
        $this->actingAs($admin)
            ->postJson(route('admin.parser.approve_save'), ['ids' => [$xx->id, $hh->id]])
            ->assertOk()
            ->assertJson(['ok' => true, 'saved' => 0, 'skipped' => 2]);

        $this->assertDatabaseCount('inventory_properties', $beforeCount);
    }

    public function test_twenty_message_batch_txt_upload_export_and_location_registry(): void
    {
        $this->seed(DhaRegistrySeeder::class);
        $admin = $this->makeSuperAdmin();

        $messages = [];
        for ($i = 1; $i <= 20; $i++) {
            $messages[] = "Phase 7\nY-{$i} @ " . (300 + $i) . " Lac\nDealer {$i}\n030011122" . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        }

        $file = UploadedFile::fake()->createWithContent('batch20.txt', implode("\n---\n", $messages));
        $this->actingAs($admin)->post(route('admin.parser.parse'), ['txt_file' => $file])->assertRedirect();

        $this->assertDatabaseCount('parser_messages', 20);
        $this->assertDatabaseCount('parser_records', 20);

        $this->actingAs($admin)->get(route('admin.parser.export'))->assertOk();
        $this->actingAs($admin)->get(route('admin.parser.locations'))->assertOk()->assertSee('Phase 9 Prism');
    }

    public function test_real_dealer_formats_inline_phases_multiline_and_dealer_separation(): void
    {
        $this->seed(DhaRegistrySeeder::class);
        $admin = $this->makeSuperAdmin();

        $raw = <<<TEXT
Phase 5
M — 66 @400 1KANAL
DHA Phase 5 M Extension – 10 Marla
M-964 — 210
M-905 — 235 — 13 Marla Corner
Phase 6
G 410 & 411 @ 1700 Lac Corner
C. 370/. 371. 1650lac
1 Kanal pair plot
1097+1098/L
Demand=15 Crore
458/MB=25 Crore
N858@530 Corner
Phase 7
*R 600 @560Lacs*
Dp poll clear
*Y 5252 @65Lacs*
(5 Marla corner plot
Non possession
Paper available)
*Y 3829 @300Lacs*
100'ft road
Z2@1492@330
W 62+63 @ 12 core
U 22.23.24.. 22/50 CR
697/2/M=4 Crore
*K — ??? @225 (10m) 150"FT Back*
Phase 8 Ivy Green
Z3 = 749 @75Lac / Facing 10m
9p/H-34@310
6/MB-185/62@800
9Town D 693/72 near park @ 153 lacs
RAO IQBAL 03035539151
Janjua estate
---
\###
*Phase 4*
KK57 9marla 335lac
HH, 210 @ 450 Lac Final
25 Marla
*DHA 9 Towan*
379-A — 185 Lac | Corner | Near Park
244/2-C — 170 Lac Almost
75+76+77.G. @. 65.Crore
LAND EXPERT ®
Atif Aslam
0321-4533999 | 0301-4533999
---
*Phase 8*
On 150 ft Rd
V 1244+45 @ 1150 Lac
Abd ul Rehman
Jannat Home
0321.9980190
TEXT;

        $this->actingAs($admin)->post(route('admin.parser.parse'), ['raw_messages' => $raw])->assertRedirect();

        // Strictly standalone "---" splits -> 3 messages; "\###" inside msg 2 ignored in non-legacy mode
        $this->assertDatabaseCount('parser_messages', 3);

        // No bogus DHA / PH / ON phantom blocks or M Extension false plot 10
        $this->assertDatabaseMissing('parser_records', ['block_code' => 'DHA']);
        $this->assertDatabaseMissing('parser_records', ['block_code' => 'PH']);
        $this->assertDatabaseMissing('parser_records', ['block_code' => 'ON']);
        $this->assertDatabaseMissing('parser_records', ['block_code' => 'M Extension', 'plot_number' => '10']);

        $m66 = ParserRecord::where('block_code', 'M')->where('plot_number', '66')->firstOrFail();
        $this->assertSame('Phase 5', $m66->phase_label);
        $this->assertSame(400.0, (float) $m66->demand_lac);
        $this->assertSame('1 Kanal', $m66->size);

        $m905 = ParserRecord::where('block_code', 'M')->where('plot_number', '905')->firstOrFail();
        $this->assertSame(235.0, (float) $m905->demand_lac);
        $this->assertSame('13 Marla', $m905->size);
        $this->assertTrue((bool) $m905->is_corner);

        $gPair = ParserRecord::where('block_code', 'G')->where('plot_number', '410+411')->firstOrFail();
        $this->assertSame(1700.0, (float) $gPair->demand_lac);
        $this->assertSame('Pair', $gPair->combination_type);

        $cPair = ParserRecord::where('block_code', 'C')->where('plot_number', '370+371')->firstOrFail();
        $this->assertSame(1650.0, (float) $cPair->demand_lac);

        $nextLineDem = ParserRecord::where('block_code', 'L')->where('plot_number', '1097+1098')->firstOrFail();
        $this->assertSame(1500.0, (float) $nextLineDem->demand_lac);
        $this->assertSame('1 Kanal Pair', $nextLineDem->size);

        $mbSlash = ParserRecord::where('block_code', 'MB')->where('plot_number', '458')->firstOrFail();
        $this->assertSame(2500.0, (float) $mbSlash->demand_lac);
        $this->assertSame('Commercial Plot', $mbSlash->property_type);

        $concat = ParserRecord::where('block_code', 'N')->where('plot_number', '858')->firstOrFail();
        $this->assertSame(530.0, (float) $concat->demand_lac);
        $this->assertTrue((bool) $concat->is_corner);

        $y5252 = ParserRecord::where('block_code', 'Y')->where('plot_number', '5252')->firstOrFail();
        $this->assertSame('5 Marla', $y5252->size);
        $this->assertStringContainsString('Corner', (string) $y5252->corner_road);
        $this->assertStringContainsString('Paper Available', (string) $y5252->remarks);

        $y3829 = ParserRecord::where('block_code', 'Y')->where('plot_number', '3829')->firstOrFail();
        $this->assertSame('100 ft Road', $y3829->corner_road);

        $dualAt = ParserRecord::where('block_code', 'Z2')->where('plot_number', '1492')->firstOrFail();
        $this->assertSame(330.0, (float) $dualAt->demand_lac);

        $wCore = ParserRecord::where('block_code', 'W')->where('plot_number', '62+63')->firstOrFail();
        $this->assertSame(1200.0, (float) $wCore->demand_lac);

        $triplet = ParserRecord::where('block_code', 'U')->where('plot_number', '22+23+24')->firstOrFail();
        $this->assertSame(2250.0, (float) $triplet->demand_lac);
        $this->assertSame('Triplet', $triplet->combination_type);

        $slashBlk = ParserRecord::where('block_code', 'M')->where('plot_number', '697/2')->firstOrFail();
        $this->assertSame(400.0, (float) $slashBlk->demand_lac);

        $kUnknown = ParserRecord::where('block_code', 'K')->where('demand_lac', 225)->firstOrFail();
        $this->assertNull($kUnknown->plot_number);
        $this->assertSame('10 Marla', $kUnknown->size);
        $this->assertSame('150 ft Road', $kUnknown->corner_road);

        $z3 = ParserRecord::where('block_code', 'Z3')->where('plot_number', '749')->firstOrFail();
        $this->assertSame('Phase 8 Ivy Green', $z3->phase_label);

        // Inline phase prefixes + Dealer name stripped from same line as phone!
        $in9p = ParserRecord::where('block_code', 'H')->where('plot_number', '34')->firstOrFail();
        $this->assertSame('Phase 9 Prism', $in9p->phase_label);
        $this->assertSame('RAO IQBAL', $in9p->dealer_name);
        $this->assertSame('Janjua estate', $in9p->estate_name);
        $this->assertSame('03035539151', $in9p->contact_number);

        $in6 = ParserRecord::where('block_code', 'MB')->where('plot_number', '185/62')->firstOrFail();
        $this->assertSame('Phase 6', $in6->phase_label);

        $in9t = ParserRecord::where('block_code', 'D')->where('plot_number', '693/72')->firstOrFail();
        $this->assertSame('Phase 9 Town', $in9t->phase_label);

        // Message 2 assertions
        $kk57 = ParserRecord::where('block_code', 'KK')->where('plot_number', '57')->firstOrFail();
        $this->assertSame('9 Marla', $kk57->size);
        $this->assertSame('Atif Aslam', $kk57->dealer_name);
        $this->assertSame('03214533999', $kk57->contact_number);
        $this->assertSame(['03014533999'], $kk57->additional_contacts);

        $hh210 = ParserRecord::where('block_code', 'HH')->where('plot_number', '210')->firstOrFail();
        $this->assertSame('25 Marla', $hh210->size);

        $townTowan = ParserRecord::where('block_code', 'A')->where('plot_number', '379')->firstOrFail();
        $this->assertSame('Phase 9 Town', $townTowan->phase_label);

        $dotTriplet = ParserRecord::where('block_code', 'G')->where('plot_number', '75+76+77')->firstOrFail();
        $this->assertSame(6500.0, (float) $dotTriplet->demand_lac);

        // Message 3 assertions
        $v1244 = ParserRecord::where('block_code', 'V')->where('plot_number', '1244+45')->firstOrFail();
        $this->assertSame('Abd ul Rehman', $v1244->dealer_name);
        $this->assertSame('Jannat Home', $v1244->estate_name);
        $this->assertSame('03219980190', $v1244->contact_number);
    }
}
