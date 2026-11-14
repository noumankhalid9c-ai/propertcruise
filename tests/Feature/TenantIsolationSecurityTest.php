<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Package;
use App\Models\Property;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Company $tenantXyz;
    protected Company $tenantAbc;
    protected Company $suspendedTenant;
    protected User $userXyz;
    protected User $userAbc;
    protected User $superAdmin;
    protected User $suspendedUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Roles
        $superAdminRole = Role::create(['slug' => UserRole::SUPER_ADMIN->value, 'name' => 'Super Admin', 'is_system' => true]);
        $ownerRole = Role::create(['slug' => UserRole::COMPANY_OWNER->value, 'name' => 'Company Owner', 'is_system' => true]);
        $agentRole = Role::create(['slug' => UserRole::AGENT->value, 'name' => 'Agent', 'is_system' => true]);

        // 2. Tenants (Companies)
        $this->tenantXyz = Company::create([
            'name' => 'XYZ Real Estate',
            'slug' => 'xyz-realty',
            'email' => 'contact@xyzrealty.pk',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->tenantAbc = Company::create([
            'name' => 'ABC Properties',
            'slug' => 'abc-properties',
            'email' => 'contact@abcproperties.pk',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->suspendedTenant = Company::create([
            'name' => 'Suspended Agency',
            'slug' => 'suspended-agency',
            'email' => 'admin@suspended.pk',
            'city' => 'Lahore',
            'is_active' => false,
            'status' => 'suspended',
        ]);

        // 3. Users
        $this->superAdmin = User::create([
            'name' => 'Global Super Admin',
            'email' => 'superadmin@propertcruise.com',
            'password' => bcrypt('Admin@12345'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
        ]);
        $this->superAdmin->roles()->attach($superAdminRole->id);

        $this->userXyz = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantXyz->id,
            'name' => 'Agent XYZ',
            'email' => 'agent@xyzrealty.pk',
            'password' => bcrypt('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
        $this->userXyz->roles()->attach($agentRole->id);

        $this->userAbc = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantAbc->id,
            'name' => 'Agent ABC',
            'email' => 'agent@abcproperties.pk',
            'password' => bcrypt('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
        $this->userAbc->roles()->attach($agentRole->id);

        $this->suspendedUser = User::withoutGlobalScopes()->create([
            'company_id' => $this->suspendedTenant->id,
            'name' => 'Suspended Staff',
            'email' => 'staff@suspended.pk',
            'password' => bcrypt('Password123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
        $this->suspendedUser->roles()->attach($agentRole->id);
    }

    /**
     * Test 1: Tenant XYZ cannot access Tenant ABC users.
     */
    public function test_tenant_xyz_cannot_access_tenant_abc_users(): void
    {
        $tenantContext = app(TenantContext::class);
        $tenantContext->setTenant($this->tenantXyz);

        // When Tenant XYZ is active, User query scope restricts results strictly to Tenant XYZ
        $users = User::all();

        $this->assertTrue($users->contains('id', $this->userXyz->id));
        $this->assertFalse($users->contains('id', $this->userAbc->id));
    }

    /**
     * Test 2: Tenant ABC cannot view Tenant XYZ records.
     */
    public function test_tenant_abc_cannot_view_tenant_xyz_records(): void
    {
        $location = \App\Models\Location::create([
            'name' => 'DHA Phase 6',
            'slug' => 'dha-6-test',
            'type' => \App\Enums\LocationType::SOCIETY,
            'is_active' => true,
        ]);

        // Create private inventory for Tenant XYZ
        $propertyXyz = Property::withoutGlobalScopes()->create([
            'company_id' => $this->tenantXyz->id,
            'creator_user_id' => $this->userXyz->id,
            'location_id' => $location->id,
            'title' => 'Exclusive XYZ Villa',
            'property_type' => 'house',
            'purpose' => \App\Enums\PropertyPurpose::FOR_SALE,
            'price' => 50000000,
            'size' => 10,
            'size_unit' => 'marla',
            'is_public' => false,
            'status' => 'available',
        ]);

        $tenantContext = app(TenantContext::class);
        $tenantContext->setTenant($this->tenantAbc);

        $propertiesSeenByAbc = Property::all();

        $this->assertFalse($propertiesSeenByAbc->contains('id', $propertyXyz->id));
    }

    /**
     * Test 3: A company user cannot access Super Admin routes.
     */
    public function test_a_company_user_cannot_access_super_admin_routes(): void
    {
        Sanctum::actingAs($this->userXyz);

        // API Super Admin route protected by role.super_admin middleware
        $response = $this->getJson('/api/v1/super-admin/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test 4: Changing tenant_id in a request does not grant access to another tenant.
     */
    public function test_changing_tenant_id_in_a_request_does_not_grant_access_to_another_tenant(): void
    {
        Sanctum::actingAs($this->userXyz);

        // User XYZ maliciously passes Tenant ABC's ID in header
        $response = $this->withHeaders(['X-Tenant-ID' => $this->tenantAbc->id])
            ->getJson('/api/v1/tenant/dashboard');

        // Middleware detects user's company_id does not match target tenant and forbids access
        $response->assertStatus(403);
    }

    /**
     * Test 5: A suspended tenant cannot access its company dashboard.
     */
    public function test_a_suspended_tenant_cannot_access_its_company_dashboard(): void
    {
        Sanctum::actingAs($this->suspendedUser);

        $response = $this->withHeaders(['X-Tenant-ID' => $this->suspendedTenant->id])
            ->getJson('/api/v1/tenant/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test 6: Super Admin can access global tenant management.
     */
    public function test_super_admin_can_access_global_tenant_management(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/v1/super-admin/companies');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /**
     * Test 7: One tenant cannot access another tenant data through scoped queries.
     */
    public function test_one_tenant_cannot_access_another_tenant_data_through_scoped_queries(): void
    {
        $tenantService = app(TenantService::class);
        $tenantService->setTenant($this->tenantXyz);

        // TenantService validates access
        $hasAccessToAbc = $tenantService->checkUserTenantMembership($this->userXyz, $this->tenantAbc);
        $this->assertFalse($hasAccessToAbc);

        $hasAccessToXyz = $tenantService->checkUserTenantMembership($this->userXyz, $this->tenantXyz);
        $this->assertTrue($hasAccessToXyz);
    }

    /**
     * Test 8: Tenant-aware policies and middleware reject unauthorized requests.
     */
    public function test_tenant_aware_policies_and_middleware_reject_unauthorized_requests(): void
    {
        $tenantService = app(TenantService::class);

        // Validate that accessing a suspended tenant throws a 403 HttpException
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $tenantService->validateTenantAccess($this->suspendedUser, $this->suspendedTenant, throw: true);
    }
}
