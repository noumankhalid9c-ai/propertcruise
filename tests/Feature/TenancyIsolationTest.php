<?php

namespace Tests\Feature;

use App\Enums\LocationType;
use App\Models\Company;
use App\Models\Location;
use App\Models\Property;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_query_scope_prevents_cross_tenant_data_leakage(): void
    {
        $location = Location::create(['name' => 'Lahore', 'slug' => 'lahore', 'type' => LocationType::CITY]);

        // 1. Create two separate agencies
        $companyA = Company::create(['name' => 'Agency Alpha', 'slug' => 'alpha', 'email' => 'alpha@test.com']);
        $companyB = Company::create(['name' => 'Agency Beta', 'slug' => 'beta', 'email' => 'beta@test.com']);

        // 2. Create property for Alpha and Beta
        Property::withoutGlobalScopes()->create([
            'company_id' => $companyA->id,
            'location_id' => $location->id,
            'unique_code' => 'ALPHA-001',
            'title' => 'Alpha 10 Marla House',
            'slug' => 'alpha-house',
            'property_type' => 'house',
            'price' => 35000000,
            'size' => 10,
            'size_unit' => 'marla',
            'size_in_sqft' => 2250,
            'is_public' => false,
        ]);

        Property::withoutGlobalScopes()->create([
            'company_id' => $companyB->id,
            'location_id' => $location->id,
            'unique_code' => 'BETA-001',
            'title' => 'Beta 1 Kanal Plot',
            'slug' => 'beta-plot',
            'property_type' => 'plot',
            'price' => 45000000,
            'size' => 1,
            'size_unit' => 'kanal',
            'size_in_sqft' => 4500,
            'is_public' => false,
        ]);

        // 3. Set Tenant Context to Company A
        $context = app(TenantContext::class);
        $context->setTenant($companyA);

        // 4. Query properties via Eloquent
        $properties = Property::all();

        // 5. Assert: Alpha only sees Alpha property, Beta property is completely excluded!
        $this->assertCount(1, $properties);
        $this->assertEquals('Alpha 10 Marla House', $properties->first()->title);
        $this->assertEquals($companyA->id, $properties->first()->company_id);
    }

    public function test_user_cannot_access_another_tenants_workspace(): void
    {
        $companyA = Company::create(['name' => 'Agency Alpha', 'slug' => 'alpha', 'email' => 'alpha@test.com']);
        $companyB = Company::create(['name' => 'Agency Beta', 'slug' => 'beta', 'email' => 'beta@test.com']);

        $userA = User::withoutGlobalScopes()->create([
            'company_id' => $companyA->id,
            'name' => 'Agent Alpha',
            'email' => 'agent@alpha.com',
            'password' => bcrypt('secret'),
        ]);

        // Request with Tenant B header using Agent A token
        $response = $this->actingAs($userA)
            ->withHeader('X-Tenant-Slug', 'beta')
            ->getJson('/api/v1/tenant/dashboard');

        $response->assertStatus(403);
    }
}
