<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Role;
use App\Models\TickerSetting;
use App\Models\TickerSlide;
use App\Models\User;
use App\Services\Ticker\GoogleSheetsTickerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GoogleSheetsTickerTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $regularUser;
    protected GoogleSheetsTickerService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GoogleSheetsTickerService::class);

        $superAdminRole = Role::firstOrCreate(
            ['slug' => UserRole::SUPER_ADMIN->value],
            ['name' => 'Super Admin', 'scope' => 'global', 'is_system' => true]
        );

        $this->superAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin-ticker@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $this->superAdmin->roles()->attach($superAdminRole->id);

        $this->regularUser = User::withoutGlobalScopes()->create([
            'name' => 'Regular User',
            'email' => 'agent-ticker@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
    }

    public function test_1_spreadsheet_url_extraction_and_dynamic_sync_filters_empty_rows(): void
    {
        $id = GoogleSheetsTickerService::extractSpreadsheetId(
            'https://docs.google.com/spreadsheets/d/1U05gHxj_9BFd7UivPoI5HSTFcI9Lh70QnWt2de_Sugs/edit'
        );
        $this->assertEquals('1U05gHxj_9BFd7UivPoI5HSTFcI9Lh70QnWt2de_Sugs', $id);

        $setting = TickerSetting::current();
        $headers = ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Number', 'WHATAPP', 'Status'];
        $rows = [
            ['22-Sep-26', '10', '1 KANAL', 'AFFIDAVIT', '94', '1 Kanal', 'Corner', 'SH RIZWAN', '3219450484', 'Send WhatsApp', 'Biana'],
            ['22-Sep-26', '8', 'D', '320', '575', '1 Kanal', 'Park Facing', 'Ali Khan', '3001234567', 'Send WhatsApp', 'Direct'],
            ['', '', '', '', '', '', '', '', '', 'Send WhatsApp', 'Available'], // template-only row should be skipped
            [], // empty row should be skipped
        ];

        $updated = $this->service->syncFromTable($setting, $headers, $rows, true);

        $this->assertEquals('success', $updated->last_sync_status);
        $this->assertEquals(2, $updated->last_synced_count);
        $this->assertCount(2, TickerSlide::all());

        $first = TickerSlide::orderBy('sort_order')->first();
        $this->assertStringContainsString('Phase 10', $first->title);
        $this->assertEquals('94 Lac', $first->primary_metric);
        $this->assertEquals('Biana', $first->badge_text);
    }

    public function test_2_sync_automatically_detects_added_edited_and_deleted_rows(): void
    {
        $setting = TickerSetting::current();
        $headers = ['Phase', 'Block', 'Plot No.', 'Demand', 'Status'];

        // Initial 2 rows
        $this->service->syncFromTable($setting, $headers, [
            ['8', 'D', '320', '575', 'Direct'],
            ['9', 'F', '417', '320', 'Biana'],
        ], true);

        $this->assertEquals(2, TickerSlide::count());
        $hash1 = $setting->fresh()->last_sync_hash;

        // Edit row 1, delete row 2, add row 3
        $this->service->syncFromTable($setting->fresh(), $headers, [
            ['8', 'D', '320', '590', 'Biana'], // edited demand & status
            ['6', 'J', '89', '450', 'Direct'], // newly added
        ], false);

        $this->assertEquals(2, TickerSlide::count());
        $hash2 = $setting->fresh()->last_sync_hash;
        $this->assertNotEquals($hash1, $hash2);

        $edited = TickerSlide::where('title', 'like', '%Plot #320%')->first();
        $this->assertNotNull($edited);
        $this->assertEquals('590 Lac', $edited->primary_metric);
        $this->assertEquals('Biana', $edited->badge_text);

        $deleted = TickerSlide::where('title', 'like', '%Plot #417%')->first();
        $this->assertNull($deleted);

        $added = TickerSlide::where('title', 'like', '%Plot #89%')->first();
        $this->assertNotNull($added);
    }

    public function test_3_public_ticker_display_and_feed_hash_change_detection_work(): void
    {
        $setting = TickerSetting::current();
        $this->service->syncFromTable($setting, ['Phase', 'Block', 'Plot No.', 'Demand', 'Status'], [
            ['10', '1 KANAL', 'AFFIDAVIT', '94', 'Direct'],
        ], true);

        $setting = $setting->fresh();

        $page = $this->get('/ticker');
        $page->assertOk();
        $page->assertSee('Live Property Ticker');
        $page->assertSee('Phase 10');

        $tvPage = $this->get('/ticker/tv');
        $tvPage->assertOk();
        $tvPage->assertSee('tv-mode');

        // Unchanged hash returns changed: false
        $unchanged = $this->getJson('/ticker/feed?hash=' . $setting->last_sync_hash . '&updated_at=' . urlencode($setting->last_synced_at->toIso8601String()));
        $unchanged->assertOk()->assertJson(['changed' => false]);

        // Stale hash returns full slide payload
        $changed = $this->getJson('/ticker/feed?hash=outdated-hash');
        $changed->assertOk()
            ->assertJson(['changed' => true])
            ->assertJsonCount(1, 'data.slides');
    }

    public function test_4_admin_settings_require_super_admin_and_toggle_slide_visibility(): void
    {
        $setting = TickerSetting::current();
        $this->service->syncFromTable($setting, ['Phase', 'Block', 'Plot No.', 'Demand'], [
            ['8', 'D', '320', '575'],
            ['8', 'V', '80', '450'],
        ], true);

        // Unauthorized user blocked
        $this->actingAs($this->regularUser)->get('/admin/ticker')->assertStatus(403);

        // Super Admin can access settings
        $this->actingAs($this->superAdmin)->get('/admin/ticker')->assertOk()->assertSee('Spreadsheet & Slideshow Configuration');

        // Disable first slide
        $slide = TickerSlide::orderBy('sort_order')->first();
        $this->actingAs($this->superAdmin)->post("/admin/ticker/slides/{$slide->id}/toggle")->assertRedirect();

        $this->assertFalse($slide->fresh()->is_enabled);

        // Feed only returns the remaining enabled slide
        $feed = $this->getJson('/ticker/feed?hash=force');
        $feed->assertOk()->assertJsonCount(1, 'data.slides');
    }

    public function test_5_webhook_enforces_secret_when_configured(): void
    {
        $setting = TickerSetting::current();
        $setting->update(['webhook_secret' => 'my-secret-key']);

        $this->postJson('/api/v1/ticker/webhook', ['secret' => 'wrong'])->assertStatus(403);
    }
}
