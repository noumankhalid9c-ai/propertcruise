<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuperAdminCompanyProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles
        Role::create(['slug' => UserRole::SUPER_ADMIN->value, 'name' => 'Super Admin', 'is_system' => true]);
        Role::create(['slug' => UserRole::COMPANY_OWNER->value, 'name' => 'Company Owner', 'is_system' => true]);
        Role::create(['slug' => UserRole::AGENT->value, 'name' => 'Sales Agent', 'is_system' => true]);
    }

    public function test_super_admin_can_provision_new_company_portal(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@propertcruise.com',
            'password' => bcrypt('Admin@12345'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $superAdmin->roles()->attach(Role::where('slug', UserRole::SUPER_ADMIN->value)->first());

        Sanctum::actingAs($superAdmin);

        $package = Package::create([
            'name' => 'Gold Enterprise Plan',
            'tier' => PackageTier::GOLD,
            'slug' => 'gold',
            'monthly_price' => 75000,
            'staff_limit' => 30,
            'monthly_leads_limit' => 150,
            'listing_limit' => 500,
            'storage_mb' => 20480,
            'is_public' => true,
        ]);

        $payload = [
            'company_name' => 'Gulberg Commercial Realty',
            'company_email' => 'contact@gulbergrealty.pk',
            'phone' => '+923005556677',
            'city' => 'Lahore',
            'package_id' => $package->id,
            'owner_name' => 'Mian Waqas',
            'owner_email' => 'waqas@gulbergrealty.pk',
            'owner_password' => 'SecurePass987!',
        ];

        $response = $this->postJson('/api/v1/super-admin/companies', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.company.name', 'Gulberg Commercial Realty');

        $this->assertDatabaseHas('companies', [
            'name' => 'Gulberg Commercial Realty',
            'email' => 'contact@gulbergrealty.pk',
            'city' => 'Lahore',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Mian Waqas',
            'email' => 'waqas@gulbergrealty.pk',
        ]);
    }
}
