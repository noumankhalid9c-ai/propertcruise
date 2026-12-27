<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\InventoryProperty;
use App\Models\InventoryRequirementComment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RequirementsModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(string $name, string $email): User
    {
        $role = Role::firstOrCreate(
            ['slug' => UserRole::SUPER_ADMIN->value],
            ['name' => 'Super Admin', 'scope' => 'global', 'is_system' => true]
        );

        $user = User::withoutGlobalScopes()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_filling_requirements_in_inventory_bank_auto_shifts_to_requirements_and_logs_history(): void
    {
        $admin = $this->createSuperAdmin('Ahmad Manager', 'ahmad-req@propertycruise.com');

        $property = InventoryProperty::create([
            'source_sheet_id' => 'sheet-1',
            'source_row_id' => 'row-101',
            'source_data' => ['Phase' => 'Phase 8', 'Block' => 'D', 'Plot No.' => '320'],
            'sheet_date' => '25/12/2026',
            'phase' => 'Phase 8',
            'block' => 'D',
            'plot_no' => '320',
            'demand' => 575,
            'size' => '1 Kanal',
            'dealer_name' => 'SH Rizwan',
            'phone_number' => '03219450484',
            'internal_status' => 'Available',
        ]);

        // Fill Requirements box from Inventory Bank
        $this->actingAs($admin)
            ->patchJson(route('admin.inventory.update', $property->id), [
                'requirements' => 'Need 1 Kanal corner near park',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $property->refresh();
        $this->assertSame('Need 1 Kanal corner near park', $property->requirements);
        $this->assertSame($admin->id, $property->requirement_updated_by);

        // Appears in Requirements page automatically with locked headings
        $this->actingAs($admin)
            ->get(route('admin.requirements.index'))
            ->assertOk()
            ->assertSeeInOrder(['SR. NO.', 'DATE', 'REQUIREMENTS', 'PHASE', 'BLOCK', 'BUDGET', 'INSTRUCTIONS', 'DEALER / NUMBER', 'WORKING ON / HISTORY', 'ACTIONS'])
            ->assertSee('Need 1 Kanal corner near park')
            ->assertSee('Ahmad Manager');

        // History log created automatically
        $this->assertDatabaseHas('inventory_requirement_comments', [
            'inventory_property_id' => $property->id,
            'user_id' => $admin->id,
            'action' => 'requirement_added',
            'new_value' => 'Need 1 Kanal corner near park',
        ]);
    }

    public function test_user_can_comment_update_status_and_view_history_on_requirements(): void
    {
        $admin1 = $this->createSuperAdmin('First Worker', 'worker1-req@propertycruise.com');
        $admin2 = $this->createSuperAdmin('Second Worker', 'worker2-req@propertycruise.com');

        $property = InventoryProperty::create([
            'source_sheet_id' => 'sheet-1',
            'source_row_id' => 'row-102',
            'source_data' => ['Phase' => 'Phase 7', 'Block' => 'Y', 'Plot No.' => '530'],
            'sheet_date' => '25/12/2026',
            'phase' => 'Phase 7',
            'block' => 'Y',
            'plot_no' => '530',
            'demand' => 430,
            'requirements' => 'Urgent buyer for 1 Kanal',
            'requirement_status' => 'Open',
            'requirement_updated_by' => $admin1->id,
            'requirement_updated_at' => now()->subHour(),
            'internal_status' => 'Available',
        ]);

        // Second worker adds a comment and changes status to In Progress
        $this->actingAs($admin2)
            ->postJson(route('admin.requirements.comments.store', $property->id), [
                'requirement_status' => 'In Progress',
                'comment' => 'Called dealer, meeting scheduled for 5 PM.',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requirement_status' => 'In Progress',
                'requirement_updated_by_name' => 'Second Worker',
            ]);

        // Fetch history JSON
        $res = $this->actingAs($admin2)
            ->getJson(route('admin.requirements.history', $property->id))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'property' => [
                    'id' => $property->id,
                    'requirement_status' => 'In Progress',
                    'requirement_updated_by_name' => 'Second Worker',
                ],
            ]);

        $history = $res->json('history');
        $this->assertCount(2, $history);
        $this->assertSame('Second Worker', $history[0]['user_name']);
        $this->assertSame(2, InventoryRequirementComment::where('inventory_property_id', $property->id)->count());
    }
}
