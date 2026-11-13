<?php

namespace Database\Seeders;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PackageTier;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\PropertyMedia;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $provisioningService = app(TenantProvisioningService::class);
        $premiumPackage = Package::where('tier', PackageTier::PREMIUM)->first();

        // 1. Provision Demo Agency
        $existing = Company::where('slug', 'apex-properties')->first();
        if ($existing) {
            return;
        }

        $result = $provisioningService->provision([
            'company_name' => 'Apex Properties DHA',
            'owner_name' => 'Malik Tariq',
            'owner_email' => 'tariq@apexproperties.pk',
            'owner_password' => 'Apex@12345',
            'phone' => '+923218889900',
            'whatsapp' => '+923218889900',
            'city' => 'Lahore',
            'package_id' => $premiumPackage?->id,
        ]);

        $company = $result['company'];
        $owner = $result['owner'];

        // 2. Add Manager & Agent
        $managerRole = Role::where('slug', UserRole::MANAGER->value)->first();
        $agentRole = Role::where('slug', UserRole::AGENT->value)->first();

        $manager = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Farhan Qureshi',
            'email' => 'farhan@apexproperties.pk',
            'password' => Hash::make('Password@123'),
            'phone' => '+923015551234',
            'designation' => 'Sales Director',
            'department' => 'Sales & Investments',
            'is_active' => true,
        ]);
        if ($managerRole) {
            $manager->roles()->attach($managerRole->id);
        }

        $agent = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Usman Ali',
            'email' => 'usman@apexproperties.pk',
            'password' => Hash::make('Password@123'),
            'phone' => '+923334445566',
            'designation' => 'DHA Phase 6 Specialist',
            'department' => 'Sales',
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);
        if ($agentRole) {
            $agent->roles()->attach($agentRole->id);
        }

        // 3. Find DHA Phase 6 Location
        $dhaPhase6 = Location::where('slug', 'dha-defence-phase-6')->first()
            ?? Location::where('name', 'Phase 6')->first()
            ?? Location::first();

        if ($dhaPhase6) {
            // 4. Create Demo Property
            $property = Property::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'creator_user_id' => $owner->id,
                'assigned_agent_id' => $agent->id,
                'location_id' => $dhaPhase6->id,
                'title' => '1 Kanal Brand New Modern Designer House in DHA Phase 6',
                'description' => 'Architect-designed 1 Kanal Spanish villa with imported fixtures, Italian kitchen, 5 master bedrooms, home theater, basement, and solar backup system.',
                'property_type' => 'house',
                'purpose' => PropertyPurpose::FOR_SALE,
                'status' => PropertyStatus::AVAILABLE,
                'moderation_status' => ModerationStatus::APPROVED,
                'price' => 95000000, // 9.5 Crore PKR
                'currency' => 'PKR',
                'size' => 1,
                'size_unit' => AreaUnit::KANAL,
                'bedrooms' => 5,
                'bathrooms' => 6,
                'construction_status' => 'ready',
                'furnishing' => 'semi-furnished',
                'address_details' => 'DHA Phase 6, Block J, Lahore',
                'is_public' => true,
                'is_featured' => true,
                'is_verified' => true,
                'verified_at' => now(),
                'features' => ['Corner Plot', 'Facing Park', '100% Solid Wood', 'Basement', 'Solar System'],
            ]);

            PropertyMedia::create([
                'property_id' => $property->id,
                'file_path' => 'demo/house1.jpg',
                'file_url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80',
                'media_type' => 'image',
                'is_primary' => true,
                'order_index' => 1,
            ]);

            // 5. Create Demo Lead
            $contactedStage = PipelineStage::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('slug', 'contacted')
                ->first();

            Lead::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'pipeline_stage_id' => $contactedStage?->id,
                'assigned_user_id' => $agent->id,
                'property_id' => $property->id,
                'preferred_location_id' => $dhaPhase6->id,
                'customer_name' => 'Chaudhry Bilal Ahmed',
                'phone' => '+923009998877',
                'whatsapp' => '+923009998877',
                'email' => 'bilal.chaudhry@gmail.com',
                'budget_min' => 80000000,
                'budget_max' => 100000000,
                'preferred_property_type' => 'house',
                'preferred_size' => '1 Kanal',
                'source' => 'marketplace',
                'status' => 'contacted',
                'priority' => 'high',
                'assigned_at' => now()->subHours(5),
                'first_response_at' => now()->subHours(4),
                'notes' => 'Looking for genuine 1 Kanal house with basement in DHA 6. Meeting scheduled this Saturday.',
            ]);
        }
    }
}

