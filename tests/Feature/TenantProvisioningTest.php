<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_can_register_and_provision_workspace(): void
    {
        $package = Package::create([
            'name' => 'Basic Agency',
            'tier' => PackageTier::BASIC,
            'slug' => 'basic',
            'monthly_price' => 15000,
            'staff_limit' => 5,
            'monthly_leads_limit' => 20,
            'listing_limit' => 50,
            'storage_mb' => 2048,
        ]);

        $payload = [
            'company_name' => 'DHA Premier Realtors',
            'owner_name' => 'Hassan Sheikh',
            'owner_email' => 'hassan@dhapremier.com',
            'owner_password' => 'SecurePass123!',
            'owner_password_confirmation' => 'SecurePass123!',
            'phone' => '+923001234567',
            'city' => 'Lahore',
            'package_id' => $package->id,
        ];

        $response = $this->postJson('/api/v1/auth/register-company', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'company' => ['id', 'name', 'slug', 'city'],
                    'owner' => ['id', 'name', 'email'],
                    'subscription' => ['status', 'trial_ends_at'],
                    'token',
                    'workspace_url',
                ],
            ]);

        $this->assertDatabaseHas('companies', [
            'name' => 'DHA Premier Realtors',
            'slug' => 'dha-premier-realtors',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'hassan@dhapremier.com',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'package_id' => $package->id,
            'status' => 'trial',
        ]);
    }
}

