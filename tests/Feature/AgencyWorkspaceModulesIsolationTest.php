<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\InventoryProperty;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgencyWorkspaceModulesIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createAgencyOwner(string $name, string $email): array
    {
        $pkg = Package::first() ?? Package::create([
            'name' => 'Pro',
            'slug' => 'pro-' . uniqid(),
            'tier' => 'premium',
            'monthly_price' => 35000,
            'staff_limit' => 50,
            'listing_limit' => 200,
            'monthly_leads_limit' => 500,
            'storage_mb' => 2048,
            'is_public' => true,
        ]);

        $company = Company::create([
            'name' => $name,
            'slug' => str($name)->slug() . '-' . uniqid(),
            'email' => 'info-' . uniqid() . '@agency.pk',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $company->id,
            'package_id' => $pkg->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $role = Role::where('slug', UserRole::COMPANY_OWNER->value)->firstOrFail();
        $owner = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => $name . ' Owner',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $owner->roles()->attach($role->id);

        return [$company, $owner];
    }

    public function test_agencies_are_isolated_from_platform_and_each_other_while_super_admin_sees_all(): void
    {
        [$companyA, $ownerA] = $this->createAgencyOwner('Agency Alpha', 'alpha@test.pk');
        [$companyB, $ownerB] = $this->createAgencyOwner('Agency Beta', 'beta@test.pk');

        $saRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->firstOrFail();
        $superAdmin = User::withoutGlobalScopes()->create([
            'user_type' => UserType::PLATFORM,
            'name' => 'Super Admin',
            'email' => 'sa-mod@test.pk',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $superAdmin->roles()->attach($saRole->id);

        // Platform / Super Admin inventory (company_id = null)
        $platformProp = InventoryProperty::create([
            'company_id' => null,
            'source_sheet_id' => 'platform-sheet',
            'source_row_id' => 'plat-1',
            'source_data' => ['Plot No.' => 'PLAT-999'],
            'phase' => 'Phase 8',
            'block' => 'D',
            'plot_no' => 'PLAT-999',
            'requirements' => 'Platform Secret Requirement',
            'internal_status' => 'Available',
        ]);

        // Agency A adds its own property, requirement, lead, and parses a message
        $this->actingAs($ownerA)->post('/workspace/inventory/manual', [
            'phase' => 'Phase 6',
            'block' => 'B',
            'plot_no' => 'ALPHA-101',
            'demand' => 500,
            'requirements' => 'Alpha Buyer Req',
        ])->assertRedirect();

        $this->actingAs($ownerA)->post('/workspace/leads', [
            'customer_name' => 'Alpha Client',
            'phone' => '03001111111',
        ])->assertRedirect();

        $this->actingAs($ownerA)->post('/workspace/parser/parse', [
            'raw_messages' => "Phase 7\nY-777 @ 400 Lac\nAlpha Dealer\n03211111111",
        ])->assertRedirect();

        // Agency A sees its own data, NEVER platform's PLAT-999
        $this->actingAs($ownerA)->get('/workspace/inventory')
            ->assertOk()
            ->assertSee('ALPHA-101')
            ->assertSee('777')
            ->assertDontSee('PLAT-999');

        $this->actingAs($ownerA)->get('/workspace/requirements')
            ->assertOk()
            ->assertSee('Alpha Buyer Req')
            ->assertDontSee('Platform Secret Requirement');

        $this->actingAs($ownerA)->get('/workspace/leads')
            ->assertOk()
            ->assertSee('Alpha Client');

        // Agency B cannot see Agency A's data OR platform's data
        $this->actingAs($ownerB)->get('/workspace/inventory')
            ->assertOk()
            ->assertDontSee('ALPHA-101')
            ->assertDontSee('PLAT-999');

        $this->actingAs($ownerB)->get('/workspace/requirements')
            ->assertOk()
            ->assertDontSee('Alpha Buyer Req')
            ->assertDontSee('Platform Secret Requirement');

        $this->actingAs($ownerB)->get('/workspace/leads')
            ->assertOk()
            ->assertDontSee('Alpha Client');

        $this->actingAs($ownerB)->get('/workspace/parser')
            ->assertOk()
            ->assertDontSee('777');

        // Agency B cannot mutate Agency A's inventory record
        $alphaProp = InventoryProperty::where('company_id', $companyA->id)->where('plot_no', 'ALPHA-101')->firstOrFail();
        $this->actingAs($ownerB)->patchJson("/workspace/inventory/{$alphaProp->id}", [
            'requirements' => 'Hacked',
        ])->assertNotFound();

        // Super Admin sees ALL data (Platform + Agency A)
        $this->actingAs($superAdmin)->get('/admin/inventory')
            ->assertOk()
            ->assertSee('PLAT-999')
            ->assertSee('ALPHA-101');

        $this->actingAs($superAdmin)->get('/admin/requirements')
            ->assertOk()
            ->assertSee('Platform Secret Requirement')
            ->assertSee('Alpha Buyer Req');

        $this->actingAs($superAdmin)->get('/admin/parser')
            ->assertOk()
            ->assertSee('777');

        $this->actingAs($superAdmin)->get('/admin/leads')
            ->assertOk()
            ->assertSee('Alpha Client');
    }
}
