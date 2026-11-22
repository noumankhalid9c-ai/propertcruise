<?php

namespace Tests\Feature;

use App\Console\Commands\CheckPropertyExpiryCommand;
use App\Enums\AreaUnit;
use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Location;
use App\Models\Package;
use App\Models\PhoneVerification;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Marketplace\PhoneVerificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PropertyVerificationAndModerationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Company $companyA;
    protected User $companyAOwner;
    protected Company $companyB;
    protected User $companyBOwner;
    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        // 1. Create Super Admin
        $this->superAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'admin@propertcruise.com',
            'user_type' => UserType::PLATFORM,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $superAdminRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->first();
        if ($superAdminRole) {
            $this->superAdmin->roles()->attach($superAdminRole->id);
        }

        // 2. Create Tenant A
        $package = Package::create([
            'name' => 'Gold SaaS',
            'slug' => 'gold-saas',
            'tier' => 'gold',
            'monthly_price' => 50000,
            'max_listings' => 500,
            'max_staff' => 50,
            'is_public' => true,
        ]);

        $this->companyA = Company::create([
            'name' => 'Apex Properties DHA',
            'slug' => 'apex-properties',
            'email' => 'contact@apexproperties.pk',
            'city' => 'Lahore',
            'status' => 'active',
        ]);
        Subscription::create([
            'company_id' => $this->companyA->id,
            'package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addYear(),
        ]);
        $this->companyAOwner = User::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'name' => 'Tariq Malik',
            'email' => 'tariq@apexproperties.pk',
            'phone' => '+923001234567',
            'user_type' => UserType::TENANT_STAFF,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $ownerRole = Role::where('slug', UserRole::COMPANY_OWNER->value)->first();
        if ($ownerRole) {
            $this->companyAOwner->roles()->attach($ownerRole->id);
        }

        // 3. Create Tenant B
        $this->companyB = Company::create([
            'name' => 'Bahria Estate Experts',
            'slug' => 'bahria-estate',
            'email' => 'info@bahriaestate.pk',
            'city' => 'Lahore',
            'status' => 'active',
        ]);
        $this->companyBOwner = User::withoutGlobalScopes()->create([
            'company_id' => $this->companyB->id,
            'name' => 'Imran Khan',
            'email' => 'imran@bahriaestate.pk',
            'phone' => '+923219876543',
            'user_type' => UserType::TENANT_STAFF,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
        if ($ownerRole) {
            $this->companyBOwner->roles()->attach($ownerRole->id);
        }

        // 4. Create Location
        $this->location = Location::create([
            'name' => 'DHA Phase 6',
            'slug' => 'dha-phase-6',
            'type' => LocationType::PHASE,
        ]);
    }

    /**
     * Test 1: New property can be saved as Draft.
     */
    public function test_1_new_property_can_be_saved_as_draft(): void
    {
        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson('/api/v1/tenant/properties/draft', [
                'location_id' => $this->location->id,
                'title' => 'Incomplete 1 Kanal Corner Plot Draft',
                'property_type' => 'residential_plot',
                'purpose' => 'for_sale',
                'price' => 35000000,
                'size' => 1,
                'size_unit' => 'kanal',
                'description' => 'Draft description pending final deed checks',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('properties', [
            'company_id' => $this->companyA->id,
            'title' => 'Incomplete 1 Kanal Corner Plot Draft',
            'moderation_status' => ModerationStatus::DRAFT->value,
        ]);
    }

    /**
     * Test 2: Property can be submitted for approval.
     */
    public function test_2_property_can_be_submitted_for_approval(): void
    {
        $draft = Property::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'creator_user_id' => $this->companyAOwner->id,
            'location_id' => $this->location->id,
            'unique_code' => 'PC-DRAFT-1',
            'title' => 'Draft Ready For Submission',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::DRAFT,
            'price' => 45000000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
        ]);

        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson("/api/v1/tenant/properties/{$draft->id}/submit-draft");

        $response->assertStatus(200);
        $this->assertNotNull($draft->fresh()->submitted_at);
    }

    /**
     * Test 3: Submitted property becomes Pending Approval.
     */
    public function test_3_submitted_property_becomes_pending_approval(): void
    {
        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson('/api/v1/tenant/properties', [
                'location_id' => $this->location->id,
                'title' => 'Brand New 10 Marla Designer Villa',
                'property_type' => 'house',
                'purpose' => 'for_sale',
                'price' => 28000000,
                'size' => 10,
                'size_unit' => 'marla',
            ]);

        $response->assertStatus(201);
        $propertyId = $response->json('data.id');

        $property = Property::withoutGlobalScopes()->find($propertyId);
        $this->assertTrue($property->isPending());
        $this->assertNotNull($property->submitted_at);

        // Verified in admin pending queue
        $adminRes = $this->actingAs($this->superAdmin)->getJson('/api/v1/super-admin/moderation/pending');
        $adminRes->assertStatus(200);
        $this->assertTrue(collect($adminRes->json('data.data'))->pluck('id')->contains($propertyId));
    }

    /**
     * Test 4: Unapproved property is not publicly visible.
     */
    public function test_4_unapproved_property_is_not_publicly_visible(): void
    {
        // 1 Draft, 1 Pending
        Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-SECRET-DRAFT',
            'title' => 'Unapproved Draft Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::DRAFT,
            'price' => 15000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'is_public' => true,
        ]);

        Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-PENDING-REV',
            'title' => 'Unapproved Pending Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 18000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'is_public' => true,
        ]);

        $publicRes = $this->getJson('/api/v1/properties');
        $publicRes->assertStatus(200)->assertJsonPath('data.total', 0);
    }

    /**
     * Test 5: Authorized moderator can approve a property.
     */
    public function test_5_authorized_moderator_can_approve_a_property(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-APPROVE-TEST',
            'title' => 'Luxury 1 Kanal House For Sale',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 55000000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
            'is_public' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'approve',
                'notes' => 'Ownership records and allotment letter verified.',
            ]);

        $response->assertStatus(200);
        $fresh = $property->fresh();
        $this->assertEquals(ModerationStatus::APPROVED, $fresh->moderation_status);
        $this->assertEquals($this->superAdmin->id, $fresh->verified_by_user_id);
    }

    /**
     * Test 6: Rejection requires a reason.
     */
    public function test_6_rejection_requires_a_reason(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-REJECT-FAIL',
            'title' => 'Property Missing Rejection Reason',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 10000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
        ]);

        // Rejection without reason fails validation
        $failRes = $this->actingAs($this->superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'reject',
            ]);
        $failRes->assertStatus(422)->assertJsonValidationErrors(['rejection_reason']);

        // Rejection with reason succeeds
        $passRes = $this->actingAs($this->superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'reject',
                'rejection_reason' => 'invalid_pricing',
                'notes' => 'Listing price does not match market rates in DHA Phase 6.',
            ]);
        $passRes->assertStatus(200);
        $this->assertEquals(ModerationStatus::REJECTED, $property->fresh()->moderation_status);
    }

    /**
     * Test 7: Rejected property can be edited and resubmitted.
     */
    public function test_7_rejected_property_can_be_edited_and_resubmitted(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'creator_user_id' => $this->companyAOwner->id,
            'location_id' => $this->location->id,
            'unique_code' => 'PC-RESUBMIT-1',
            'title' => 'Incorrectly Priced Plot',
            'property_type' => 'residential_plot',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::REJECTED,
            'rejection_reason' => 'invalid_pricing',
            'price' => 1000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
        ]);

        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson("/api/v1/tenant/properties/{$property->id}/resubmit", [
                'price' => 45000000, // Corrected price
                'title' => 'Corrected 1 Kanal Plot DHA Phase 6',
            ]);

        $response->assertStatus(200);
        $fresh = $property->fresh();
        $this->assertTrue($fresh->isPending());
        $this->assertEquals(45000000, (float)$fresh->price);
        $this->assertNull($fresh->rejection_reason);
    }

    /**
     * Test 8: Previous moderation history remains available.
     */
    public function test_8_previous_moderation_history_remains_available(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'location_id' => $this->location->id,
            'unique_code' => 'PC-HISTORY-TRAIL',
            'title' => 'Multi-step Review Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 20000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
        ]);

        // Step 1: Reject
        $this->actingAs($this->superAdmin)->postJson("/api/v1/super-admin/moderation/{$property->id}", [
            'action' => 'reject',
            'rejection_reason' => 'low_quality_images',
            'notes' => 'Please upload clear photos.',
        ]);

        // Step 2: Resubmit
        $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson("/api/v1/tenant/properties/{$property->id}/resubmit", ['title' => 'Updated Photos Villa']);

        // Step 3: Approve
        $this->actingAs($this->superAdmin)->postJson("/api/v1/super-admin/moderation/{$property->id}", [
            'action' => 'approve',
            'notes' => 'New photos verified and approved.',
        ]);

        $reviews = $property->fresh()->moderationReviews;
        $this->assertGreaterThanOrEqual(3, $reviews->count());
        $actions = $reviews->pluck('action')->toArray();
        $this->assertContains('rejected', $actions);
        $this->assertContains('resubmitted', $actions);
        $this->assertContains('approved', $actions);
    }

    /**
     * Test 9: Company users cannot approve their own properties.
     */
    public function test_9_company_users_cannot_approve_their_own_properties(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'location_id' => $this->location->id,
            'unique_code' => 'PC-SELF-APPROVE',
            'title' => 'Attempt Self Approval',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 25000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
        ]);

        $response = $this->actingAs($this->companyAOwner)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'approve',
            ]);

        // Forbidden: company staff cannot self-approve
        $response->assertStatus(403);
        $this->assertEquals(ModerationStatus::PENDING_APPROVAL, $property->fresh()->moderation_status);
    }

    /**
     * Test 10: Tenant A cannot access Tenant B property moderation records.
     */
    public function test_10_tenant_a_cannot_access_tenant_b_property_moderation_records(): void
    {
        $propertyB = Property::withoutGlobalScopes()->create([
            'company_id' => $this->companyB->id,
            'creator_user_id' => $this->companyBOwner->id,
            'location_id' => $this->location->id,
            'unique_code' => 'PC-TENANT-B-CONFIDENTIAL',
            'title' => 'Tenant B Confidential Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 30000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
        ]);

        // Tenant A user tries to query Tenant B's property in their workspace API
        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->getJson("/api/v1/tenant/properties/{$propertyB->id}");

        // Automatically 404 because BelongsToTenant isolates query to Tenant A
        $response->assertStatus(404);
    }

    /**
     * Test 11: Duplicate detection identifies potential duplicates.
     */
    public function test_11_duplicate_detection_identifies_potential_duplicates(): void
    {
        // Original property
        $original = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-ORIGINAL-1',
            'title' => 'Modern 1 Kanal Corner House DHA Phase 6',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 50000000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
        ]);

        // Submit new property with identical specs (within 5% price window)
        $response = $this->actingAs($this->companyAOwner)
            ->withHeaders(['X-Tenant-ID' => $this->companyA->id])
            ->postJson('/api/v1/tenant/properties', [
                'location_id' => $this->location->id,
                'title' => 'Modern 1 Kanal Corner House DHA Phase 6',
                'property_type' => 'house',
                'purpose' => 'for_sale',
                'price' => 50500000, // 1% difference
                'size' => 1,
                'size_unit' => 'kanal',
            ]);

        $response->assertStatus(201);
        $newPropertyId = $response->json('data.id');
        $newProperty = Property::withoutGlobalScopes()->find($newPropertyId);

        $this->assertEquals($original->id, $newProperty->duplicate_of_property_id);
        $this->assertGreaterThanOrEqual(60, $newProperty->duplicate_similarity_score);
        $this->assertFalse($newProperty->is_duplicate_dismissed);
    }

    /**
     * Test 12: False duplicate matches can be dismissed.
     */
    public function test_12_false_duplicate_matches_can_be_dismissed(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-FALSE-DUP',
            'title' => 'Genuine Similar Plot',
            'property_type' => 'residential_plot',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'duplicate_similarity_score' => 65,
            'is_duplicate_dismissed' => false,
            'price' => 30000000,
            'size' => 1,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 4500,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->postJson("/api/v1/super-admin/moderation/{$property->id}", [
                'action' => 'dismiss_duplicate',
                'notes' => 'Different block coordinates verified. Legitimate separate property.',
            ]);

        $response->assertStatus(200);
        $this->assertTrue($property->fresh()->is_duplicate_dismissed);
    }

    /**
     * Test 13: Verified badges are displayed only when authorized.
     */
    public function test_13_verified_badges_are_displayed_only_when_authorized(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-BADGE-TEST',
            'title' => 'Badge Testing Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'is_verified' => false,
            'price' => 25000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
        ]);

        $this->assertFalse($property->isPropertyVerified());

        // Super Admin grants verified property badge
        $this->actingAs($this->superAdmin)->postJson("/api/v1/super-admin/moderation/{$property->id}", [
            'action' => 'verify',
            'notes' => 'On-site physical inspection complete.',
        ]);

        $this->assertTrue($property->fresh()->isPropertyVerified());

        // Super Admin revokes badge
        $this->actingAs($this->superAdmin)->postJson("/api/v1/super-admin/moderation/{$property->id}", [
            'action' => 'unverify',
        ]);

        $this->assertFalse($property->fresh()->isPropertyVerified());
    }

    /**
     * Test 14: Unverified phone or email restrictions are enforced according to policy.
     */
    public function test_14_unverified_phone_or_email_restrictions_are_enforced_according_to_policy(): void
    {
        $phoneService = app(PhoneVerificationService::class);
        $phone = '+923005556677';

        // 1. Dispatch OTP
        $verification = $phoneService->sendOtp($phone, $this->companyAOwner);
        $this->assertNotNull($verification);
        $this->assertFalse($phoneService->isVerified($phone));

        // 2. Invalid OTP fails
        try {
            $phoneService->verifyOtp($phone, '000000', $this->companyAOwner);
            $this->fail('Expected ValidationException for invalid OTP');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('otp', $e->errors());
        }

        // 3. Rate limiting test: cannot flood send OTP
        for ($i = 0; $i < 4; $i++) {
            PhoneVerification::create([
                'phone' => $phone,
                'otp_code' => Hash::make('123456'),
                'expires_at' => now()->addMinutes(10),
            ]);
        }

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $phoneService->sendOtp($phone);
    }

    /**
     * Test 15: Property reports are stored and reviewed correctly.
     */
    public function test_15_property_reports_are_stored_and_reviewed_correctly(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-REPORT-ME',
            'title' => 'Report Target Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 30000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
            'is_public' => true,
        ]);

        // Public user reports property
        $reportRes = $this->postJson("/api/v1/properties/{$property->id}/report", [
            'reason' => 'wrong_price',
            'details' => 'Owner asked for double the price on phone call.',
            'reporter_name' => 'Farhan Qureshi',
            'reporter_email' => 'farhan@gmail.com',
            'reporter_phone' => '+923007654321',
        ]);

        $reportRes->assertStatus(200);
        $this->assertDatabaseHas('property_reports', [
            'property_id' => $property->id,
            'reason' => 'wrong_price',
            'status' => 'pending',
        ]);

        $report = PropertyReport::where('property_id', $property->id)->first();

        // Super Admin reviews and resolves report
        $resolveRes = $this->actingAs($this->superAdmin)
            ->postJson("/api/v1/super-admin/moderation/reports/{$report->id}/resolve", [
                'status' => 'reviewed',
                'admin_notes' => 'Investigated and contacted agency owner.',
            ]);

        $resolveRes->assertStatus(200);
        $this->assertEquals('reviewed', $report->fresh()->status);
        $this->assertEquals($this->superAdmin->id, $report->fresh()->resolved_by_user_id);
    }

    /**
     * Test 16: Report submission does not automatically remove listings.
     */
    public function test_16_report_submission_does_not_automatically_remove_listings(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-PERSISTENT-1',
            'title' => 'Listing That Receives Reports',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
            'price' => 30000000,
            'size' => 10,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 2250,
            'is_public' => true,
        ]);

        // Submit 3 reports
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson("/api/v1/properties/{$property->id}/report", [
                'reason' => 'fake_listing',
                'details' => "Report number {$i}",
            ]);
        }

        // Property is NOT deleted and still in public marketplace
        $this->assertModelExists($property);
        $this->assertEquals(ModerationStatus::APPROVED, $property->fresh()->moderation_status);

        $publicRes = $this->getJson('/api/v1/properties');
        $publicRes->assertStatus(200);
        $this->assertTrue(collect($publicRes->json('data.data'))->pluck('id')->contains($property->id));
    }

    /**
     * Test 17: Expired properties disappear from public search.
     */
    public function test_17_expired_properties_disappear_from_public_search(): void
    {
        // Active listing with expired timestamp
        $expiredProperty = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-OLD-LISTING',
            'title' => 'Expired 5 Marla Plot',
            'property_type' => 'residential_plot',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PUBLISHED,
            'price' => 8000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'is_public' => true,
            'expires_at' => now()->subDay(), // Expired yesterday
        ]);

        // Public search query automatically filters out expired
        $publicRes = $this->getJson('/api/v1/properties');
        $publicRes->assertStatus(200);
        $this->assertFalse(collect($publicRes->json('data.data'))->pluck('id')->contains($expiredProperty->id));

        // Console command scans and sets moderation_status = EXPIRED
        Artisan::call('properties:check-expiry');
        $this->assertEquals(ModerationStatus::EXPIRED, $expiredProperty->fresh()->moderation_status);
    }

    /**
     * Test 18: Expiry notifications are not sent repeatedly.
     */
    public function test_18_expiry_notifications_are_not_sent_repeatedly(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-IDEMPOTENT-EXP',
            'title' => 'Expiring Listing',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PUBLISHED,
            'price' => 12000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
            'expires_at' => now()->subHours(2),
        ]);

        // First run expires 1 property
        $exitCode1 = Artisan::call('properties:check-expiry');
        $this->assertEquals(0, $exitCode1);
        $this->assertStringContainsString('1 properties expired', Artisan::output());
        $this->assertNotNull($property->fresh()->expiry_notified_at);

        // Second run expires 0 properties (idempotent, does not re-notify)
        $exitCode2 = Artisan::call('properties:check-expiry');
        $this->assertEquals(0, $exitCode2);
        $this->assertStringContainsString('0 properties expired', Artisan::output());
    }

    /**
     * Test 19: Archived properties are not shown as active listings.
     */
    public function test_19_archived_properties_are_not_shown_as_active_listings(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-ARCHIVED-1',
            'title' => 'Sold and Archived Mansion',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PUBLISHED,
            'price' => 90000000,
            'size' => 2,
            'size_unit' => AreaUnit::KANAL,
            'size_in_sqft' => 9000,
            'is_public' => true,
        ]);

        $this->actingAs($this->superAdmin)->postJson("/api/v1/super-admin/moderation/{$property->id}", [
            'action' => 'archive',
            'notes' => 'Property sold off-market. Archived.',
        ]);

        $fresh = $property->fresh();
        $this->assertTrue($fresh->isArchived());
        $this->assertEquals(PropertyStatus::UNAVAILABLE, $fresh->status);

        // Does not show in marketplace
        $res = $this->getJson('/api/v1/properties');
        $this->assertFalse(collect($res->json('data.data'))->pluck('id')->contains($property->id));
    }

    /**
     * Test 20: Unauthorized users cannot access moderation actions.
     */
    public function test_20_unauthorized_users_cannot_access_moderation_actions(): void
    {
        $property = Property::withoutGlobalScopes()->create([
            'location_id' => $this->location->id,
            'unique_code' => 'PC-SECURITY-TEST',
            'title' => 'Security Testing Property',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::PENDING_APPROVAL,
            'price' => 20000000,
            'size' => 5,
            'size_unit' => AreaUnit::MARLA,
            'size_in_sqft' => 1125,
        ]);

        // 1. Unauthenticated guest -> 401
        $guestRes = $this->postJson("/api/v1/super-admin/moderation/{$property->id}", ['action' => 'approve']);
        $guestRes->assertStatus(401);

        // 2. Regular tenant employee without permission -> 403
        $employee = User::withoutGlobalScopes()->create([
            'company_id' => $this->companyA->id,
            'name' => 'Junior Agent',
            'email' => 'junior@apexproperties.pk',
            'user_type' => UserType::TENANT_STAFF,
            'password' => bcrypt('password'),
        ]);

        $empRes = $this->actingAs($employee)->postJson("/api/v1/super-admin/moderation/{$property->id}", ['action' => 'approve']);
        $empRes->assertStatus(403);
    }
}

