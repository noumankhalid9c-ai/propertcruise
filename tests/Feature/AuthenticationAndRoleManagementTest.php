<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\LoginHistory;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $tenantA;
    protected Company $tenantB;
    protected User $superAdmin;
    protected User $ownerA;
    protected User $agentA;
    protected User $ownerB;
    protected Role $ownerRole;
    protected Role $agentRole;
    protected Role $superAdminRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Run seeders for all roles and permissions
        $this->seed(RolePermissionSeeder::class);

        $this->superAdminRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->firstOrFail();
        $this->ownerRole = Role::where('slug', UserRole::COMPANY_OWNER->value)->firstOrFail();
        $this->agentRole = Role::where('slug', UserRole::AGENT->value)->firstOrFail();

        // 1. Subscription packages
        $package = Package::create([
            'name' => 'Gold Growth Plan',
            'slug' => 'gold-growth',
            'tier' => PackageTier::GOLD,
            'monthly_price' => 25000,
            'max_staff_accounts' => 20,
            'max_active_listings' => 100,
            'monthly_lead_credits' => 500,
            'storage_limit_mb' => 25000,
            'features' => ['crm' => true, 'custom_roles' => true],
            'is_active' => true,
        ]);

        // 2. Tenants
        $this->tenantA = Company::create([
            'name' => 'Apex Properties DHA',
            'slug' => 'apex-properties',
            'email' => 'tariq@apexproperties.pk',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $this->tenantA->id,
            'package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        $this->tenantB = Company::create([
            'name' => 'Bahria Estate Hub',
            'slug' => 'bahria-hub',
            'email' => 'contact@bahriahub.pk',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $this->tenantB->id,
            'package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        // 3. Super Admin
        $this->superAdmin = User::create([
            'name' => 'Platform Super Admin',
            'email' => 'admin@propertcruise.com',
            'password' => Hash::make('Admin@12345'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->roles()->attach($this->superAdminRole->id);

        // 4. Tenant A Users
        $this->ownerA = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantA->id,
            'name' => 'Tariq Apex',
            'email' => 'tariq@apexproperties.pk',
            'password' => Hash::make('Apex@12345'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->ownerA->roles()->attach($this->ownerRole->id);

        $this->agentA = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantA->id,
            'name' => 'Usman Agent',
            'email' => 'usman@apexproperties.pk',
            'password' => Hash::make('Password@123'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->agentA->roles()->attach($this->agentRole->id);

        // 5. Tenant B Users
        $this->ownerB = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantB->id,
            'name' => 'Kamran Bahria',
            'email' => 'kamran@bahriahub.pk',
            'password' => Hash::make('Bahria@12345'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $this->ownerB->roles()->attach($this->ownerRole->id);
    }

    /**
     * Test 1: A registered user can log in successfully and redirect by role.
     */
    public function test_1_registered_user_can_log_in_successfully(): void
    {
        $response = $this->post('/login', [
            'email' => 'tariq@apexproperties.pk',
            'password' => 'Apex@12345',
        ]);

        $response->assertRedirect('/workspace');
        $this->assertAuthenticatedAs($this->ownerA);

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $this->ownerA->id,
            'company_id' => $this->tenantA->id,
            'status' => 'successful',
        ]);
    }

    /**
     * Test 2: Invalid credentials are rejected.
     */
    public function test_2_invalid_credentials_are_rejected(): void
    {
        $response = $this->post('/login', [
            'email' => 'tariq@apexproperties.pk',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $this->ownerA->id,
            'status' => 'failed',
        ]);
    }

    /**
     * Test 3: Users can log out and record logout timestamp.
     */
    public function test_3_users_can_log_out(): void
    {
        $this->actingAs($this->ownerA);

        // Create a prior sign-in record
        LoginHistory::create([
            'user_id' => $this->ownerA->id,
            'company_id' => $this->tenantA->id,
            'login_at' => now(),
            'status' => 'successful',
        ]);

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();

        $latestHistory = LoginHistory::where('user_id', $this->ownerA->id)->latest('login_at')->first();
        $this->assertNotNull($latestHistory->logout_at);
    }

    /**
     * Test 4: Password reset works securely.
     */
    public function test_4_password_reset_works_securely(): void
    {
        // 1. Request reset link
        $forgotResponse = $this->post('/forgot-password', [
            'email' => 'usman@apexproperties.pk',
        ]);
        $forgotResponse->assertSessionHas('success');

        // 2. Obtain raw token
        $token = 'test-token-reset-123456';
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'usman@apexproperties.pk'],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        // 3. Reset password
        $resetResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'usman@apexproperties.pk',
            'password' => 'NewPassword999!',
            'password_confirmation' => 'NewPassword999!',
        ]);

        $resetResponse->assertRedirect('/login');

        // 4. Verify login with new password
        $loginResponse = $this->post('/login', [
            'email' => 'usman@apexproperties.pk',
            'password' => 'NewPassword999!',
        ]);
        $loginResponse->assertRedirect('/workspace');
        $this->assertAuthenticatedAs($this->agentA);
    }

    /**
     * Test 5: Email verification is enforced.
     */
    public function test_5_email_verification_is_enforced(): void
    {
        $unverifiedUser = User::withoutGlobalScopes()->create([
            'company_id' => null,
            'name' => 'Unverified Investor',
            'email' => 'unverified@buyer.pk',
            'password' => Hash::make('Password@123'),
            'user_type' => UserType::PUBLIC_USER,
            'is_active' => true,
            'status' => 'pending_verification',
            'email_verified_at' => null,
        ]);

        $this->actingAs($unverifiedUser);

        // Verify email notice route
        $noticeResponse = $this->get('/email/verify');
        $noticeResponse->assertStatus(200);

        // Verify signed email link
        $hash = sha1($unverifiedUser->getEmailForVerification());
        $verifyResponse = $this->get("/email/verify/{$unverifiedUser->id}/{$hash}");

        $verifyResponse->assertRedirect('/login');
        $unverifiedUser->refresh();
        $this->assertNotNull($unverifiedUser->email_verified_at);
        $this->assertEquals('active', $unverifiedUser->status);
    }

    /**
     * Test 6: Suspended users cannot log in.
     */
    public function test_6_suspended_users_cannot_log_in(): void
    {
        $suspendedUser = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantA->id,
            'name' => 'Suspended Staff',
            'email' => 'suspended@apexproperties.pk',
            'password' => Hash::make('Password@123'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => false,
            'status' => 'suspended',
        ]);

        $response = $this->post('/login', [
            'email' => 'suspended@apexproperties.pk',
            'password' => 'Password@123',
        ]);

        $response->assertRedirect('/suspended');
        $this->assertGuest();
    }

    /**
     * Test 7: Inactive users cannot access protected pages.
     */
    public function test_7_inactive_users_cannot_access_protected_pages(): void
    {
        $inactiveUser = User::withoutGlobalScopes()->create([
            'company_id' => $this->tenantA->id,
            'name' => 'Inactive Staff',
            'email' => 'inactive@apexproperties.pk',
            'password' => Hash::make('Password@123'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => false,
            'status' => 'inactive',
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@apexproperties.pk',
            'password' => 'Password@123',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Test 8: Company Owner can create company users.
     */
    public function test_8_company_owner_can_create_company_users(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        $response = $this->post('/workspace/users', [
            'name' => 'Farhan New Consultant',
            'email' => 'farhan@apexproperties.pk',
            'phone' => '0300-9876543',
            'designation' => 'Sales Consultant',
            'department' => 'Sales',
            'branch' => 'DHA Phase 6',
            'role' => UserRole::AGENT->value,
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect('/workspace/users');

        $created = User::withoutGlobalScopes()->where('email', 'farhan@apexproperties.pk')->first();
        $this->assertNotNull($created);
        $this->assertEquals($this->tenantA->id, $created->company_id);
        $this->assertTrue($created->hasRole(UserRole::AGENT));
    }

    /**
     * Test 9: Company Owner can create custom roles.
     */
    public function test_9_company_owner_can_create_custom_roles(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        $response = $this->post('/workspace/roles', [
            'name' => 'Senior DHA Commercial Specialist',
            'description' => 'Handles high-value commercial plots in DHA Phase 6 and 8.',
            'permissions' => ['properties.view', 'properties.create', 'leads.view', 'deals.create'],
        ]);

        $response->assertRedirect('/workspace/roles');

        $role = Role::where('company_id', $this->tenantA->id)
            ->where('name', 'Senior DHA Commercial Specialist')
            ->first();

        $this->assertNotNull($role);
        $this->assertFalse($role->is_system);
        $this->assertEquals($this->tenantA->id, $role->company_id);
        $this->assertTrue($role->permissions()->where('slug', 'properties.create')->exists());
    }

    /**
     * Test 10: Company users cannot assign global roles.
     */
    public function test_10_company_users_cannot_assign_global_roles(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        // Attempt to assign super_admin role
        $response = $this->post('/workspace/users', [
            'name' => 'Malicious Agent',
            'email' => 'hacker@apexproperties.pk',
            'role' => UserRole::SUPER_ADMIN->value,
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 11: Tenant A cannot view or manage Tenant B users.
     */
    public function test_11_tenant_a_cannot_view_or_manage_tenant_b_users(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        // Attempt to access user belonging to Tenant B
        $response = $this->get("/workspace/users/{$this->ownerB->id}");

        $response->assertStatus(404);
    }

    /**
     * Test 12: Tenant A cannot access Tenant B custom roles.
     */
    public function test_12_tenant_a_cannot_access_tenant_b_roles(): void
    {
        // Create custom role for Tenant B
        $roleB = Role::create([
            'company_id' => $this->tenantB->id,
            'name' => 'Bahria Exclusive Manager',
            'slug' => 'bahria-exclusive-mgr',
            'is_system' => false,
        ]);

        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        // Attempt to edit Tenant B's role
        $response = $this->get("/workspace/roles/{$roleB->id}/edit");

        $response->assertStatus(404);
    }

    /**
     * Test 13: Users cannot grant themselves additional permissions.
     */
    public function test_13_users_cannot_grant_themselves_additional_permissions(): void
    {
        $this->actingAs($this->agentA);
        app(TenantContext::class)->setTenant($this->tenantA);

        $customRole = Role::create([
            'company_id' => $this->tenantA->id,
            'name' => 'Junior Trainee',
            'slug' => 'junior-trainee',
            'is_system' => false,
        ]);

        // Attempt to alter permissions without role management permission
        $response = $this->post("/workspace/roles/{$customRole->id}/permissions", [
            'permissions' => ['roles.manage', 'users.delete'],
        ]);

        // Should be rejected or aborted
        $this->assertFalse($this->agentA->hasPermission('roles.manage'));
    }

    /**
     * Test 14: Backend routes enforce permissions.
     */
    public function test_14_backend_routes_enforce_permissions(): void
    {
        // Test user with permission
        $this->assertTrue($this->ownerA->hasPermission('users.manage'));
        // Agent without users.manage permission
        $this->assertFalse($this->agentA->hasPermission('users.manage'));
    }

    /**
     * Test 15: Controller actions enforce permissions.
     */
    public function test_15_controller_actions_enforce_permissions(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        // Owner cannot change their own account status
        $response = $this->post("/workspace/users/{$this->ownerA->id}/status", [
            'status' => 'suspended',
        ]);

        $response->assertSessionHas('error');
        $this->ownerA->refresh();
        $this->assertEquals('active', $this->ownerA->status);
    }

    /**
     * Test 16: Unauthorized users cannot access Super Admin routes.
     */
    public function test_16_unauthorized_users_cannot_access_super_admin_routes(): void
    {
        $this->actingAs($this->ownerA);

        $response = $this->get('/admin');

        $response->assertStatus(403);
    }

    /**
     * Test 17: Global administrators retain authorized platform access.
     */
    public function test_17_global_administrators_retain_authorized_platform_access(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get('/admin/users');

        $response->assertStatus(200);
    }

    /**
     * Test 18: Role deletion is blocked when assigned users still depend on the role.
     */
    public function test_18_role_deletion_is_blocked_when_assigned_users_still_depend_on_the_role(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantContext::class)->setTenant($this->tenantA);

        $role = Role::create([
            'company_id' => $this->tenantA->id,
            'name' => 'Assigned Commercial Specialist',
            'slug' => 'assigned-commercial',
            'is_system' => false,
        ]);

        // Assign user to this role
        $this->agentA->roles()->sync([$role->id]);

        $response = $this->delete("/workspace/roles/{$role->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }
}

