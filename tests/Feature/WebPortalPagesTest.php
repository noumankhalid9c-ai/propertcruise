<?php

namespace Tests\Feature;

use App\Enums\LocationType;
use App\Enums\PackageTier;
use App\Models\Company;
use App\Models\Location;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPortalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create base Package
        Package::create([
            'name' => 'Premium Agency Plan',
            'tier' => PackageTier::PREMIUM,
            'slug' => 'premium',
            'monthly_price' => 35000,
            'staff_limit' => 15,
            'monthly_leads_limit' => 60,
            'listing_limit' => 150,
            'storage_mb' => 10240,
            'is_public' => true,
        ]);

        // Create Lahore Location
        Location::create([
            'name' => 'DHA Phase 6',
            'slug' => 'dha-phase-6',
            'type' => LocationType::SOCIETY,
            'is_active' => true,
        ]);

        // Create Demo Company
        $company = Company::create([
            'name' => 'Apex Properties DHA',
            'slug' => 'apex-properties',
            'email' => 'tariq@apexproperties.pk',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        PipelineStage::create([
            'company_id' => $company->id,
            'name' => 'New Inquiry',
            'slug' => 'new-inquiry',
            'order_index' => 1,
            'sla_hours' => 2,
        ]);
    }

    public function test_all_web_portal_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/properties',
            '/societies',
            '/packages',
            '/register-agency',
            '/about',
            '/contact',
            '/faq',
            '/terms',
            '/workspace',
            '/admin',
            '/login',
            '/admin/login',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_login_authenticates_super_admin_and_redirects_properly(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@propertcruise.com',
            'password' => bcrypt('Admin@12345'),
            'user_type' => \App\Enums\UserType::PLATFORM,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@propertcruise.com',
            'password' => 'Admin@12345',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($superAdmin);

        $logoutResponse = $this->get('/logout');
        $logoutResponse->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_agency_web_form_registration_provisions_tenant_successfully(): void
    {
        $package = Package::first();

        $postData = [
            'company_name' => 'Lahore Elite Realty',
            'company_email' => 'info@lahoreeliterealty.pk',
            'phone' => '+923009988776',
            'city' => 'Lahore',
            'package_id' => $package->id,
            'owner_name' => 'Mian Babar',
            'owner_email' => 'babar@lahoreeliterealty.pk',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->post('/register-agency', $postData);

        $response->assertRedirect('/register-agency');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('companies', [
            'name' => 'Lahore Elite Realty',
            'email' => 'info@lahoreeliterealty.pk',
            'city' => 'Lahore',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Mian Babar',
            'email' => 'babar@lahoreeliterealty.pk',
        ]);
    }
}

