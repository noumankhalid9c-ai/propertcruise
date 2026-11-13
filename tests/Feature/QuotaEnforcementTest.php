<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotaEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_exceed_package_staff_limit(): void
    {
        // 1. Create Package with limit of 2 staff
        $package = Package::create([
            'name' => 'Starter Pack',
            'tier' => PackageTier::BASIC,
            'slug' => 'starter',
            'monthly_price' => 10000,
            'staff_limit' => 2,
            'monthly_leads_limit' => 10,
            'listing_limit' => 20,
            'storage_mb' => 1024,
        ]);

        $company = Company::create(['name' => 'Small Agency', 'slug' => 'small', 'email' => 'small@agency.com']);

        Subscription::create([
            'company_id' => $company->id,
            'package_id' => $package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'starts_at' => now(),
        ]);

        $role = Role::create(['name' => 'Agent', 'slug' => 'agent', 'company_id' => null]);

        // 2. Add 2 staff (reaching limit)
        $owner = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Owner',
            'email' => 'owner@agency.com',
            'password' => bcrypt('password'),
        ]);

        User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Staff 1',
            'email' => 'staff1@agency.com',
            'password' => bcrypt('password'),
        ]);

        // 3. Attempt to add 3rd staff member via API
        $response = $this->actingAs($owner)
            ->withHeader('X-Tenant-Slug', 'small')
            ->postJson('/api/v1/tenant/staff', [
                'name' => 'Staff 2',
                'email' => 'staff2@agency.com',
                'password' => 'Secret12345',
                'role' => 'agent',
            ]);

        // 4. Assert quota exceeded
        $response->assertStatus(422)
            ->assertJsonPath('error', 'QUOTA_EXCEEDED');
    }
}

