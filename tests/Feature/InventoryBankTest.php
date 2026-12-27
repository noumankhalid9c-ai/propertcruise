<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\InventoryActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventorySyncState;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use App\Services\Inventory\GoogleSheetsInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryBankTest extends TestCase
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
            'email' => 'superadmin-inv@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_unauthorized_b2b_user_cannot_access_inventory_bank(): void
    {
        $b2bUser = User::withoutGlobalScopes()->create([
            'name' => 'B2B Staff',
            'email' => 'staff-inv@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        $this->actingAs($b2bUser)
            ->get(route('admin.inventory.index'))
            ->assertStatus(403);
    }

    public function test_sync_from_table_imports_updates_and_preserves_local_fields(): void
    {
        $state = InventorySyncState::current();
        $service = app(GoogleSheetsInventoryService::class);

        $headers = ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member'];
        $rows = [
            ['29/04/2026', '9', 'F', '660', '325', '1 Kanal', 'Corner', 'AAQIB MUNIR', '3227111788', 'Prime location', 'Send WhatsApp', 'Available', 'Ali'],
            ['29/04/2026', '8', 'D', '320', '575', '1 Kanal', 'Park Facing', 'SH RIZWAN', '3219450484', 'Hot offer', 'Send WhatsApp', 'Not Confirm', 'Bilal'],
        ];

        $service->syncFromTable($state, $headers, $rows);

        $this->assertDatabaseCount('inventory_properties', 2);
        $first = InventoryProperty::where('plot_no', '660')->firstOrFail();
        $this->assertSame('9', $first->phase);
        $this->assertSame('F', $first->block);
        $this->assertSame('1 Kanal', $first->size);

        // Locally change status
        $first->update(['internal_status' => 'Reserved']);

        // Update row 1 demand in sheet and remove row 2
        $updatedRows = [
            ['29/04/2026', '9', 'F', '660', '340', '1 Kanal', 'Corner', 'AAQIB MUNIR', '3227111788', 'Price revised', 'Send WhatsApp', 'Available', 'Ali'],
        ];
        $service->syncFromTable($state, $headers, $updatedRows);

        $first->refresh();
        $this->assertSame(340.0, (float) $first->demand);
        $this->assertSame('Reserved', $first->internal_status); // Local field preserved!
        $this->assertDatabaseCount('inventory_properties', 1); // Unconverted deleted row removed
    }

    public function test_combined_filters_and_search_work_together(): void
    {
        $admin = $this->makeSuperAdmin();
        $state = InventorySyncState::current();
        $service = app(GoogleSheetsInventoryService::class);

        $headers = ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member'];
        $service->syncFromTable($state, $headers, [
            ['29/04/2026', '9', 'F', '660', '325', '1 Kanal', 'Corner', 'AAQIB MUNIR', '3227111788', '', '', 'Available', ''],
            ['29/04/2026', '8', 'D', '320', '575', '10 Marla', 'Park Facing', 'SH RIZWAN', '3219450484', '', '', 'Available', ''],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.inventory.index', [
            'phase' => '9',
            'block' => 'F',
            'size' => '1 Kanal',
            'status' => 'Available',
            'q' => 'AAQIB',
        ]));

        $response->assertStatus(200);
        $response->assertSee('660');
        $response->assertSee('whatsapp://send?phone=923227111788', false);
        $response->assertDontSee('320');
    }

    public function test_bulk_status_update_and_global_lead_conversion_prevent_duplicates(): void
    {
        $admin = $this->makeSuperAdmin();
        $state = InventorySyncState::current();
        $service = app(GoogleSheetsInventoryService::class);

        $headers = ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member'];
        $service->syncFromTable($state, $headers, [
            ['29/04/2026', '9', 'F', '660', '325', '1 Kanal', 'Corner', 'AAQIB MUNIR', '3227111788', 'Prime', '3227111788', 'Available', 'Ali'],
            ['29/04/2026', '8', 'D', '320', '575', '1 Kanal', 'Park Facing', 'SH RIZWAN', '3219450484', 'Hot', '3219450484', 'Available', 'Bilal'],
        ]);

        $ids = InventoryProperty::pluck('id')->all();

        // Bulk status change
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.bulk_status'), [
                'ids' => $ids,
                'internal_status' => 'Reserved',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'updated_count' => 2]);

        $this->assertEquals(2, InventoryProperty::where('internal_status', 'Reserved')->count());
        $this->assertTrue(InventoryActivityLog::where('action', 'status_changed')->exists());

        // First conversion
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.convert_leads'), [
                'ids' => [$ids[0]],
                'priority' => 'high',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 1, 'already_converted_count' => 0]);

        $this->assertDatabaseCount('leads', 1);
        $lead = Lead::firstOrFail();
        $this->assertSame($ids[0], $lead->inventory_property_id);

        // Second conversion with both IDs -> 1 converted, 1 already converted
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.convert_leads'), [
                'ids' => $ids,
                'priority' => 'medium',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'converted_count' => 1, 'already_converted_count' => 1]);

        $this->assertDatabaseCount('leads', 2);
    }

    public function test_manual_property_addition_blocks_duplicates_and_csv_export_works(): void
    {
        $admin = $this->makeSuperAdmin();
        InventorySyncState::current();

        $this->actingAs($admin)
            ->postJson(route('admin.inventory.store_manual'), [
                'fields' => [
                    'Date' => '14/12/2026',
                    'Phase' => '7',
                    'Block' => 'X',
                    'Plot No.' => '1034',
                    'Demand' => '350',
                    'Size' => '1 Kanal',
                    'Name' => 'Daniyal',
                    'Number' => '3218410321',
                ],
                'internal_status' => 'Available',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        // Duplicate attempt
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.store_manual'), [
                'fields' => [
                    'Phase' => '7',
                    'Block' => 'X',
                    'Plot No.' => '1034',
                ],
            ])
            ->assertStatus(422);

        $exportRes = $this->actingAs($admin)
            ->get(route('admin.inventory.export', ['mode' => 'all']));

        $exportRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $exportRes->headers->get('Content-Type'));
    }

    public function test_last_date_comes_on_top_by_default_and_sorting_works_across_formats(): void
    {
        $admin = $this->makeSuperAdmin();
        $state = InventorySyncState::current();
        $service = app(GoogleSheetsInventoryService::class);

        $headers = ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member'];
        $service->syncFromTable($state, $headers, [
            ['29/04/2026', '7', 'A', '101-OLDEST', '300', '1 Kanal', '', 'Dealer Old', '03001111111', '', 'Send WhatsApp', 'Available', ''],
            ['22-Sep-26', '7', 'B', '202-SEP', '400', '1 Kanal', '', 'Dealer Sep', '03002222222', '', 'Send WhatsApp', 'Available', ''],
            ['6-Oct-26', '8', 'C', '303-OCT', '500', '1 Kanal', '', 'Dealer Oct', '03003333333', '', 'Send WhatsApp', 'Available', ''],
            ['17/12/2026', '9', 'D', '404-LATEST', '600', '1 Kanal', '', 'Dealer Latest', '03004444444', '', 'Send WhatsApp', 'Available', ''],
            ['', '', '', '', '', '', '', '', '', '', 'Send WhatsApp', 'Available', ''],
        ]);

        // Default page load must place 17/12/2026 FIRST, then 6-Oct-26, then 22-Sep-26, then 29/04/2026, with blank dates last
        $response = $this->actingAs($admin)->get(route('admin.inventory.index'));
        $response->assertStatus(200);
        $props = $response->viewData('properties');
        $plotOrder = $props->getCollection()->pluck('plot_no')->all();
        $this->assertSame(['404-LATEST', '303-OCT', '202-SEP', '101-OLDEST', null], $plotOrder);

        // Even if someone passes dir=asc on sheet_date, Date order remains fixed to latest date first
        $ascRes = $this->actingAs($admin)->get(route('admin.inventory.index', ['sort' => 'sheet_date', 'dir' => 'asc']));
        $ascRes->assertStatus(200);
        $ascOrder = $ascRes->viewData('properties')->getCollection()->pluck('plot_no')->all();
        $this->assertSame(['404-LATEST', '303-OCT', '202-SEP', '101-OLDEST', null], $ascOrder);

        // Inline status change via JSON endpoint persists properly
        $latestItem = InventoryProperty::where('plot_no', '404-LATEST')->firstOrFail();
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.bulk_status'), [
                'ids' => [$latestItem->id],
                'internal_status' => 'Sold',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'new_status' => 'Sold']);
        $this->assertSame('Sold', $latestItem->fresh()->internal_status);

        // Edit row directly in Inventory Bank (PATCH /admin/inventory/{id})
        $this->actingAs($admin)
            ->patchJson(route('admin.inventory.update', $latestItem->id), [
                'plot_no' => '404-EDITED',
                'demand' => 650,
                'requirements' => 'Client needs corner',
                'remarks' => 'Edited locally',
                'internal_status' => 'Reserved',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $latestItem->refresh();
        $this->assertSame('Client needs corner', $latestItem->requirements);
        $this->assertSame('Edited locally', $latestItem->remarks);

        $latestItem->refresh();
        $this->assertSame('404-EDITED', $latestItem->plot_no);
        $this->assertSame(650.0, (float) $latestItem->demand);
        $this->assertTrue((bool) $latestItem->is_locally_edited);

        // Baseline new-rows-only sync: skip old rows <= baseline (row 5), catch ONLY new row 6, keep edited & parser rows
        $state->update(['baseline_row_number' => 5]);
        $service->syncFromTable($state, $headers, [
            ['29/04/2026', '7', 'A', '101-OLDEST', '300', '1 Kanal', '', 'Dealer Old', '03001111111', '', 'Send WhatsApp', 'Available', ''],
            ['22-Sep-26', '7', 'B', '202-SEP', '400', '1 Kanal', '', 'Dealer Sep', '03002222222', '', 'Send WhatsApp', 'Available', ''],
            ['6-Oct-26', '8', 'C', '303-OCT', '500', '1 Kanal', '', 'Dealer Oct', '03003333333', '', 'Send WhatsApp', 'Available', ''],
            ['17/12/2026', '9', 'D', '404-LATEST', '999', '1 Kanal', '', 'Dealer Latest', '03004444444', '', 'Send WhatsApp', 'Available', ''],
            ['', '', '', '', '', '', '', '', '', '', 'Send WhatsApp', 'Available', ''],
            ['23/12/2026', '9 Prism', 'R', '505-NEW-FROM-SHEET', '775', '1 Kanal', 'Corner', 'New Dealer', '03005555555', 'Brand New', 'Send WhatsApp', 'Available', ''],
        ]);

        // Locally edited row was NOT overwritten by sheet sync, and new row 505-NEW-FROM-SHEET WAS caught
        $this->assertSame('404-EDITED', $latestItem->fresh()->plot_no);
        $this->assertDatabaseHas('inventory_properties', ['plot_no' => '505-NEW-FROM-SHEET']);

        // Per-row Global Lead button is rendered on unconverted rows & converting keeps row in Inventory Bank
        $indexRes = $this->actingAs($admin)->get(route('admin.inventory.index'));
        $indexRes->assertStatus(200)->assertSee('Global Lead');

        $newItem = InventoryProperty::where('plot_no', '505-NEW-FROM-SHEET')->firstOrFail();
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.convert_leads'), ['ids' => [$newItem->id]])
            ->assertOk()
            ->assertJson(['ok' => true, 'converted_count' => 1]);

        $this->assertTrue((bool) $newItem->fresh()->is_global_lead);
        $this->assertDatabaseHas('inventory_properties', ['id' => $newItem->id]);

        // Star toggle & remembered entries section on the same page
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.toggle_star', $newItem->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_starred' => true]);
        $this->assertTrue((bool) $newItem->fresh()->is_starred);

        $starredPage = $this->actingAs($admin)->get(route('admin.inventory.index'));
        $starredPage->assertStatus(200)->assertSee('Starred / Remembered Entries');
        $this->assertSame([$newItem->id], $starredPage->viewData('starredProperties')->pluck('id')->all());

        // Unstar removes from remembered entries
        $this->actingAs($admin)
            ->postJson(route('admin.inventory.toggle_star', $newItem->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_starred' => false]);
        $this->assertFalse((bool) $newItem->fresh()->is_starred);
    }
}
