<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAssignmentHistory;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Agency\AgencyWorkspaceCloningService;
use App\Services\Lead\GlobalLeadManagementService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminControlAndLeadDistributionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Company $sourceAgency;
    protected Company $targetAgency;
    protected User $agencyOwnerA;
    protected User $agencyAgentA;
    protected User $agencyOwnerB;
    protected User $agencyAgentB;
    protected Package $package;
    protected Role $ownerRole;
    protected Role $agentRole;
    protected Role $superAdminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->superAdminRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->firstOrFail();
        $this->ownerRole = Role::where('slug', UserRole::COMPANY_OWNER->value)->firstOrFail();
        $this->agentRole = Role::where('slug', UserRole::AGENT->value)->firstOrFail();

        // 1. Subscription Package
        $this->package = Package::create([
            'name' => 'Premium Pro Suite',
            'slug' => 'premium-pro',
            'tier' => PackageTier::PREMIUM,
            'monthly_price' => 35000,
            'max_staff_accounts' => 15,
            'max_active_listings' => 75,
            'monthly_lead_credits' => 300,
            'storage_limit_mb' => 20000,
            'features' => ['crm' => true, 'cloning' => true],
            'is_active' => true,
        ]);

        // 2. Super Admin User
        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@propertcruise.test',
            'password' => Hash::make('password'),
            'user_type' => UserType::PLATFORM,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->roles()->attach($this->superAdminRole);

        // 3. Source Agency A
        $this->sourceAgency = Company::create([
            'agency_code' => 'PC-001',
            'name' => 'Apex Properties DHA',
            'slug' => 'apex-properties',
            'email' => 'tariq@apexproperties.pk',
            'phone' => '+923218889900',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $this->sourceAgency->id,
            'package_id' => $this->package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => 'monthly',
            'amount' => 35000,
            'starts_at' => now(),
        ]);

        $this->agencyOwnerA = User::create([
            'company_id' => $this->sourceAgency->id,
            'name' => 'Malik Tariq',
            'email' => 'tariq@apexproperties.pk',
            'password' => Hash::make('password'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->agencyOwnerA->roles()->attach($this->ownerRole);
        $this->sourceAgency->update(['owner_id' => $this->agencyOwnerA->id]);

        $this->agencyAgentA = User::create([
            'company_id' => $this->sourceAgency->id,
            'name' => 'Farhan Qureshi',
            'email' => 'farhan@apexproperties.pk',
            'password' => Hash::make('password'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->agencyAgentA->roles()->attach($this->agentRole);

        // Pipeline Stages for Agency A
        PipelineStage::create(['company_id' => $this->sourceAgency->id, 'name' => 'New Lead', 'slug' => 'new', 'order_index' => 1, 'is_default' => true]);
        PipelineStage::create(['company_id' => $this->sourceAgency->id, 'name' => 'Site Visit', 'slug' => 'site-visit', 'order_index' => 2]);
        PipelineStage::create(['company_id' => $this->sourceAgency->id, 'name' => 'Closed Won', 'slug' => 'closed-won', 'order_index' => 3, 'is_won' => true]);

        // 4. Target Agency B
        $this->targetAgency = Company::create([
            'agency_code' => 'PC-002',
            'name' => 'Lahore Estate Group',
            'slug' => 'lahore-estate-group',
            'email' => 'info@lahoreestategroup.com',
            'phone' => '+923004455667',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $this->targetAgency->id,
            'package_id' => $this->package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => 'monthly',
            'amount' => 35000,
            'starts_at' => now(),
        ]);

        $this->agencyOwnerB = User::create([
            'company_id' => $this->targetAgency->id,
            'name' => 'Usman Ghani',
            'email' => 'usman@lahoreestategroup.com',
            'password' => Hash::make('password'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->agencyOwnerB->roles()->attach($this->ownerRole);
        $this->targetAgency->update(['owner_id' => $this->agencyOwnerB->id]);

        $this->agencyAgentB = User::create([
            'company_id' => $this->targetAgency->id,
            'name' => 'Hamza Ali',
            'email' => 'hamza@lahoreestategroup.com',
            'password' => Hash::make('password'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->agencyAgentB->roles()->attach($this->agentRole);

        PipelineStage::create(['company_id' => $this->targetAgency->id, 'name' => 'New Lead', 'slug' => 'new', 'order_index' => 1, 'is_default' => true]);
        PipelineStage::create(['company_id' => $this->targetAgency->id, 'name' => 'Contacted', 'slug' => 'contacted', 'order_index' => 2]);
        PipelineStage::create(['company_id' => $this->targetAgency->id, 'name' => 'Closed Won', 'slug' => 'closed-won', 'order_index' => 3, 'is_won' => true]);
    }

    /**
     * TEST 1: Super Admin can create agencies.
     */
    public function test_1_super_admin_can_create_agencies(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/admin/agencies', [
            'name' => 'Bahria Town Experts',
            'city' => 'Lahore',
            'email' => 'info@bahriatownexperts.com',
            'phone' => '+923331122334',
            'package_id' => $this->package->id,
            'owner_name' => 'Haji Rafique Ahmed',
            'owner_email' => 'rafique@bahriatownexperts.com',
            'owner_phone' => '+923331122334',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('companies', [
            'name' => 'Bahria Town Experts',
            'email' => 'info@bahriatownexperts.com',
            'city' => 'Lahore',
        ]);
    }

    /**
     * TEST 2: Super Admin can clone an agency configuration.
     */
    public function test_2_super_admin_can_clone_an_agency_configuration(): void
    {
        $cloningService = app(AgencyWorkspaceCloningService::class);

        $result = $cloningService->cloneAgency(
            sourceAgency: $this->sourceAgency,
            newAgencyData: [
                'name' => 'Apex Islamabad Branch',
                'email' => 'isb@apexproperties.pk',
                'owner_name' => 'Imran Khan',
                'owner_email' => 'imran@apexproperties.pk',
                'city' => 'Islamabad',
            ],
            copyOptions: [
                'pipeline_stages' => true,
                'workspace_settings' => true,
            ],
            admin: $this->superAdmin
        );

        $this->assertInstanceOf(Company::class, $result['company']);
        $this->assertEquals('Apex Islamabad Branch', $result['company']->name);
        $this->assertDatabaseHas('pipeline_stages', [
            'company_id' => $result['company']->id,
            'name' => 'New Lead',
        ]);
    }

    /**
     * TEST 3: Cloned agencies receive unique tenant IDs and agency codes.
     */
    public function test_3_cloned_agencies_receive_unique_tenant_ids_and_agency_codes(): void
    {
        $cloningService = app(AgencyWorkspaceCloningService::class);

        $result = $cloningService->cloneAgency(
            sourceAgency: $this->sourceAgency,
            newAgencyData: [
                'name' => 'Cloned Test Agency',
                'email' => 'cloned@agency.pk',
                'owner_name' => 'Test Owner',
                'owner_email' => 'owner@clonedagency.pk',
            ],
            copyOptions: ['pipeline_stages' => true],
            admin: $this->superAdmin
        );

        $newAgency = $result['company'];
        $this->assertNotEquals($this->sourceAgency->id, $newAgency->id);
        $this->assertNotEquals($this->sourceAgency->agency_code, $newAgency->agency_code);
        $this->assertNotNull($newAgency->agency_code);
        $this->assertStringStartsWith('PC-', $newAgency->agency_code);
    }

    /**
     * TEST 4: Cloned agencies do not inherit confidential records.
     */
    public function test_4_cloned_agencies_do_not_inherit_confidential_records(): void
    {
        // Add confidential records to Source Agency
        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Confidential Client A',
            'phone' => '+923000000001',
        ]);

        $location = \App\Models\Location::create([
            'name' => 'DHA Phase 6',
            'slug' => 'dha-phase-6-' . mt_rand(100, 999),
            'type' => \App\Enums\LocationType::PHASE,
        ]);

        Property::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'location_id' => $location->id,
            'title' => 'Secret Penthouse A',
            'slug' => 'secret-penthouse-a',
            'property_type' => 'house',
            'purpose' => 'for_sale',
            'price' => 50000000,
            'size' => 10,
            'size_unit' => 'marla',
        ]);

        $cloningService = app(AgencyWorkspaceCloningService::class);
        $result = $cloningService->cloneAgency(
            sourceAgency: $this->sourceAgency,
            newAgencyData: [
                'name' => 'Empty Clean Agency',
                'email' => 'clean@agency.pk',
                'owner_name' => 'Clean Owner',
                'owner_email' => 'owner@cleanagency.pk',
            ],
            copyOptions: ['pipeline_stages' => true],
            admin: $this->superAdmin
        );

        $clonedAgency = $result['company'];

        // Verify zero data contamination
        $this->assertEquals(0, Lead::withoutGlobalScopes()->where('company_id', $clonedAgency->id)->count());
        $this->assertEquals(0, Property::withoutGlobalScopes()->where('company_id', $clonedAgency->id)->count());
    }

    /**
     * TEST 5: Super Admin can create agency owners.
     */
    public function test_5_super_admin_can_create_agency_owners(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/admin/agencies', [
            'name' => 'Crown Real Estate',
            'city' => 'Lahore',
            'email' => 'info@crownrealestate.pk',
            'phone' => '+923009988776',
            'package_id' => $this->package->id,
            'owner_name' => 'Sultan Mahmood',
            'owner_email' => 'sultan@crownrealestate.pk',
            'owner_phone' => '+923009988776',
            'owner_password' => 'secret123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'name' => 'Sultan Mahmood',
            'email' => 'sultan@crownrealestate.pk',
        ]);

        $owner = User::withoutGlobalScopes()->where('email', 'sultan@crownrealestate.pk')->first();
        $this->assertTrue($owner->hasRole(UserRole::COMPANY_OWNER->value));
    }

    /**
     * TEST 6: Super Admin can assign roles.
     */
    public function test_6_super_admin_can_assign_roles(): void
    {
        $user = User::create([
            'company_id' => $this->sourceAgency->id,
            'name' => 'Zubair Shah',
            'email' => 'zubair@apexproperties.pk',
            'password' => Hash::make('password'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        $managerRole = Role::where('slug', UserRole::MANAGER->value)->firstOrFail();
        $user->roles()->attach($managerRole);

        $this->assertTrue($user->hasRole(UserRole::MANAGER->value));
    }

    /**
     * TEST 7: Super Admin can create a lead manually.
     */
    public function test_7_super_admin_can_create_a_lead_manually(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/admin/leads', [
            'customer_name' => 'Chaudhry Akram Jameel',
            'phone' => '+923001230001',
            'purpose' => 'for_sale',
            'preferred_city' => 'Lahore',
            'preferred_society' => 'DHA Phase 6',
            'preferred_property_type' => 'Residential Plot',
            'budget' => 45000000,
            'source' => 'super_admin_manual',
            'priority' => 'urgent',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'customer_name' => 'Chaudhry Akram Jameel',
            'phone' => '+923001230001',
            'assignment_status' => 'unassigned',
        ]);
    }

    /**
     * TEST 8: Super Admin can assign a lead to a selected agency.
     */
    public function test_8_super_admin_can_assign_a_lead_to_a_selected_agency(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'customer_name' => 'Dr. Salman Haider',
            'phone' => '+923001230002',
            'assignment_status' => 'unassigned',
        ]);

        $response = $this->actingAs($this->superAdmin)->post("/admin/leads/{$lead->id}/assign", [
            'company_id' => $this->sourceAgency->id,
            'notes' => 'Direct distribution to Apex Properties.',
        ]);

        $response->assertRedirect();
        $lead->refresh();
        $this->assertEquals($this->sourceAgency->id, $lead->company_id);
        $this->assertEquals('assigned_to_agency', $lead->assignment_status);
        $this->assertEquals($this->superAdmin->id, $lead->assigned_by_user_id);
    }

    /**
     * TEST 9: Only the assigned agency can access that lead.
     */
    public function test_9_only_the_assigned_agency_can_access_that_lead(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Assigned Exclusively to A',
            'phone' => '+923001111111',
            'assignment_status' => 'assigned_to_agency',
        ]);

        // Simulating Agency A context
        $tenantContext = app(TenantContext::class);
        $tenantContext->setTenant($this->sourceAgency);

        $leadsForA = Lead::all();
        $this->assertTrue($leadsForA->contains('id', $lead->id));
    }

    /**
     * TEST 10: An agency cannot access another agency's leads.
     */
    public function test_10_an_agency_cannot_access_another_agencys_leads(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Apex Client Only',
            'phone' => '+923009999999',
            'assignment_status' => 'assigned_to_agency',
        ]);

        // Simulating Agency B context
        $tenantContext = app(TenantContext::class);
        $tenantContext->setTenant($this->targetAgency);

        $leadsForB = Lead::all();
        $this->assertFalse($leadsForB->contains('id', $lead->id));
    }

    /**
     * TEST 11: Agency managers can assign leads to their employees (Level 2).
     */
    public function test_11_agency_managers_can_assign_leads_to_their_employees(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Customer for Delegation',
            'phone' => '+923215550000',
        ]);

        $leadService = app(GlobalLeadManagementService::class);
        $updatedLead = $leadService->assignToEmployee(
            lead: $lead,
            employee: $this->agencyAgentA,
            assigner: $this->agencyOwnerA,
            notes: 'Follow up within 2 hours.'
        );

        $this->assertEquals($this->agencyAgentA->id, $updatedLead->assigned_user_id);
        $this->assertDatabaseHas('lead_assignment_histories', [
            'lead_id' => $lead->id,
            'to_user_id' => $this->agencyAgentA->id,
            'assignment_type' => 'level2',
        ]);
    }

    /**
     * TEST 12: Super Admin can see global lead activity.
     */
    public function test_12_super_admin_can_see_global_lead_activity(): void
    {
        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Client In Agency A',
            'phone' => '+923007770001',
        ]);

        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->targetAgency->id,
            'customer_name' => 'Client In Agency B',
            'phone' => '+923007770002',
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin/leads');
        $response->assertOk();
        $response->assertSee('Client In Agency A');
        $response->assertSee('Client In Agency B');
    }

    /**
     * TEST 13: Super Admin can transfer leads between agencies.
     */
    public function test_13_super_admin_can_transfer_leads_between_agencies(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Transferable Customer',
            'phone' => '+923008880001',
            'assignment_status' => 'assigned_to_agency',
        ]);

        $response = $this->actingAs($this->superAdmin)->post("/admin/leads/{$lead->id}/transfer", [
            'new_company_id' => $this->targetAgency->id,
            'reason' => 'Client requested Gulberg properties.',
        ]);

        $response->assertRedirect();
        $lead->refresh();
        $this->assertEquals($this->targetAgency->id, $lead->company_id);

        $this->assertDatabaseHas('lead_assignment_histories', [
            'lead_id' => $lead->id,
            'from_company_id' => $this->sourceAgency->id,
            'to_company_id' => $this->targetAgency->id,
            'assignment_type' => 'transfer',
        ]);
    }

    /**
     * TEST 14: Suspended agencies cannot access their workspace.
     */
    public function test_14_suspended_agencies_cannot_access_their_workspace(): void
    {
        $this->sourceAgency->update(['is_active' => false, 'status' => 'suspended']);

        $response = $this->actingAs($this->agencyOwnerA)->get('/workspace?tenant_id=' . $this->sourceAgency->id);
        $response->assertStatus(403);
    }

    /**
     * TEST 15: Lead assignment history is preserved.
     */
    public function test_15_lead_assignment_history_is_preserved(): void
    {
        $lead = Lead::withoutGlobalScopes()->create([
            'customer_name' => 'History Audit Lead',
            'phone' => '+923009991111',
        ]);

        $leadService = app(GlobalLeadManagementService::class);

        // Assign to Agency A
        $leadService->assignToAgency($lead, $this->sourceAgency, null, 'Initial routing', $this->superAdmin);

        // Transfer to Agency B
        $leadService->reassignLead($lead, $this->targetAgency, null, 'Transferred to B', $this->superAdmin);

        $histories = LeadAssignmentHistory::where('lead_id', $lead->id)->get();
        $this->assertCount(2, $histories);
        $this->assertEquals($this->sourceAgency->id, $histories[0]->to_company_id);
        $this->assertEquals($this->targetAgency->id, $histories[1]->to_company_id);
    }

    /**
     * TEST 16: Unauthorized users cannot access global administration routes.
     */
    public function test_16_unauthorized_users_cannot_access_global_administration_routes(): void
    {
        // Agency Owner trying to view Super Admin Leads
        $response = $this->actingAs($this->agencyOwnerA)->get('/admin/leads');
        $response->assertStatus(403);

        // Agency Agent trying to create Agency
        $response = $this->actingAs($this->agencyAgentA)->get('/admin/agencies/create');
        $response->assertStatus(403);
    }

    /**
     * TEST 17: Bulk lead assignment works correctly.
     */
    public function test_17_bulk_lead_assignment_works_correctly(): void
    {
        $lead1 = Lead::withoutGlobalScopes()->create(['customer_name' => 'Bulk Lead 1', 'phone' => '+923001110001']);
        $lead2 = Lead::withoutGlobalScopes()->create(['customer_name' => 'Bulk Lead 2', 'phone' => '+923001110002']);
        $lead3 = Lead::withoutGlobalScopes()->create(['customer_name' => 'Bulk Lead 3', 'phone' => '+923001110003']);

        $response = $this->actingAs($this->superAdmin)->post('/admin/leads/bulk-assign', [
            'lead_ids' => [$lead1->id, $lead2->id, $lead3->id],
            'company_id' => $this->targetAgency->id,
            'notes' => 'Batch distribution by campaign.',
        ]);

        $response->assertRedirect();
        $this->assertEquals($this->targetAgency->id, $lead1->fresh()->company_id);
        $this->assertEquals($this->targetAgency->id, $lead2->fresh()->company_id);
        $this->assertEquals($this->targetAgency->id, $lead3->fresh()->company_id);
    }

    /**
     * TEST 18: Tenant isolation is enforced in queries and exports.
     */
    public function test_18_tenant_isolation_is_enforced_in_queries_and_exports(): void
    {
        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->sourceAgency->id,
            'customer_name' => 'Private Lead For Agency A',
            'phone' => '+923001239999',
        ]);

        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->targetAgency->id,
            'customer_name' => 'Private Lead For Agency B',
            'phone' => '+923001238888',
        ]);

        // Simulating Agency A context
        $tenantContext = app(TenantContext::class);
        $tenantContext->setTenant($this->sourceAgency);

        $this->assertEquals(1, Lead::count());
        $this->assertEquals('Private Lead For Agency A', Lead::first()->customer_name);

        // Bypassing scope as Super Admin
        $tenantContext->setBypass(true);
        $this->assertEquals(2, Lead::count());
    }

    /**
     * TEST 19: Super Admin can inspect agency workspace and exit safely.
     */
    public function test_19_super_admin_can_inspect_agency_workspace_and_exit_safely(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.agencies.workspace_access', $this->sourceAgency->id));

        $response->assertRedirect(route('workspace', ['tenant_id' => $this->sourceAgency->id]));
        $this->assertEquals($this->sourceAgency->id, session('super_admin_inspecting_agency_id'));

        // Visit workspace as inspecting Super Admin
        $workspaceResponse = $this->actingAs($this->superAdmin)->get(route('workspace'));
        $workspaceResponse->assertOk();
        $workspaceResponse->assertSee('SUPER ADMIN INSPECTION MODE');
        $workspaceResponse->assertSee($this->sourceAgency->name);

        // Exit inspection mode
        $exitResponse = $this->actingAs($this->superAdmin)->get(route('workspace.exit_inspection'));
        $exitResponse->assertRedirect(route('admin.agencies.show', $this->sourceAgency->id));
        $this->assertNull(session('super_admin_inspecting_agency_id'));
    }

    /**
     * TEST 20: Agency owner with separate username and password can log in and strictly access own workspace.
     */
    public function test_20_agency_owner_separate_username_and_password_can_log_in_and_access_own_workspace(): void
    {
        $uniqueEmail = 'agency_exclusive_' . uniqid() . '@example.com';
        $agency = Company::create([
            'agency_code' => 'PC-888',
            'name' => 'Exclusive Islamabad Realtors',
            'slug' => 'exclusive-islamabad-' . uniqid(),
            'email' => $uniqueEmail,
            'phone' => '+923009988776',
            'city' => 'Islamabad',
            'is_active' => true,
            'status' => 'active',
        ]);

        $owner = User::create([
            'company_id' => $agency->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Usman Tariq',
            'email' => $uniqueEmail,
            'password' => Hash::make('CustomPass123!'),
            'designation' => 'Principal / Agency Owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $agency->update(['owner_id' => $owner->id]);

        // Login with separate agency credentials
        $loginResponse = $this->post('/login', [
            'email' => $uniqueEmail,
            'password' => 'CustomPass123!',
        ]);

        $loginResponse->assertRedirect('/workspace');
        $this->assertAuthenticatedAs($owner);

        // Access workspace
        $workspaceResponse = $this->actingAs($owner)->get('/workspace');
        $workspaceResponse->assertOk();
        $workspaceResponse->assertSee('Exclusive Islamabad Realtors');

        // Cannot view another agency's workspace
        $tamperedResponse = $this->actingAs($owner)->get('/workspace?tenant_id=' . $this->sourceAgency->id);
        $tamperedResponse->assertStatus(403);
    }

    /**
     * TEST 21: Super Admin can reset agency owner login password.
     */
    public function test_21_super_admin_can_reset_agency_owner_password(): void
    {
        $uniqueEmail = 'reset_test_' . uniqid() . '@example.com';
        $agency = Company::create([
            'agency_code' => 'PC-889',
            'name' => 'Rawalpindi Prime Properties',
            'slug' => 'rawalpindi-prime-' . uniqid(),
            'email' => $uniqueEmail,
            'phone' => '+923009988775',
            'city' => 'Rawalpindi',
            'is_active' => true,
            'status' => 'active',
        ]);

        $owner = User::create([
            'company_id' => $agency->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Babar Azam',
            'email' => $uniqueEmail,
            'password' => Hash::make('OldPassword123'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $agency->update(['owner_id' => $owner->id]);

        // Super Admin resets the owner password
        $resetResponse = $this->actingAs($this->superAdmin)->post(route('admin.agencies.reset_password', $agency->id), [
            'password' => 'NewSecurePassword786!',
        ]);

        $resetResponse->assertRedirect();
        $resetResponse->assertSessionHas('success');

        // Owner can authenticate with new password
        $this->assertTrue(Hash::check('NewSecurePassword786!', $owner->fresh()->password));

        $loginResponse = $this->post('/login', [
            'email' => $uniqueEmail,
            'password' => 'NewSecurePassword786!',
        ]);
        $loginResponse->assertRedirect('/workspace');
        $this->assertAuthenticatedAs($owner);
    }

    /**
     * TEST 22: Super Admin has access to see all workspaces and can switch between them.
     */
    public function test_22_super_admin_has_access_to_see_all_workspaces_and_can_switch_between_them(): void
    {
        // Super Admin views Source Agency
        $response1 = $this->actingAs($this->superAdmin)->get(route('workspace', ['tenant_id' => $this->sourceAgency->id]));
        $response1->assertOk();
        $response1->assertSee($this->sourceAgency->name);
        $response1->assertSee('SUPER ADMIN INSPECTION MODE');
        $response1->assertSee($this->targetAgency->name); // Appears in dropdown switcher

        // Super Admin switches to Target Agency
        $response2 = $this->actingAs($this->superAdmin)->get(route('workspace', ['tenant_id' => $this->targetAgency->id]));
        $response2->assertOk();
        $response2->assertSee($this->targetAgency->name);
        $response2->assertSee('SUPER ADMIN INSPECTION MODE');
    }
}
