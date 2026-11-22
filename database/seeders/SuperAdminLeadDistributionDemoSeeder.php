<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\CompanyDomain;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAssignmentHistory;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminLeadDistributionDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Fetch or ensure Super Admin exists
        $admin = User::withoutGlobalScopes()->where('user_type', UserType::PLATFORM)->first()
            ?? User::withoutGlobalScopes()->where('email', 'admin@propertcruise.com')->first();

        if (!$admin) {
            $admin = User::withoutGlobalScopes()->create([
                'name' => 'Propert Cruise Super Admin',
                'email' => 'admin@propertcruise.com',
                'password' => Hash::make('Admin@12345'),
                'user_type' => UserType::PLATFORM,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $saRole = Role::firstOrCreate(['slug' => UserRole::SUPER_ADMIN->value], ['name' => 'Super Admin', 'is_system' => true]);
            $admin->roles()->syncWithoutDetaching([$saRole->id]);
        }

        $package = Package::where('tier', PackageTier::PREMIUM)->first() ?? Package::first();
        $ownerRole = Role::where('slug', UserRole::COMPANY_OWNER->value)->first();
        $managerRole = Role::where('slug', UserRole::MANAGER->value)->first();
        $agentRole = Role::where('slug', UserRole::AGENT->value)->first();

        // 2. AGENCY 1: Apex Properties DHA (PC-001)
        $agency1 = Company::firstOrCreate(
            ['slug' => 'apex-properties'],
            [
                'agency_code' => 'PC-001',
                'name' => 'Apex Properties DHA',
                'registered_business_name' => 'Apex Properties Pakistan Pvt Ltd',
                'business_registration_number' => 'NTN-8849201-1',
                'email' => 'contact@apexproperties.pk',
                'phone' => '+923218889900',
                'whatsapp' => '+923218889900',
                'city' => 'Lahore',
                'address' => 'Building 45, Commercial Plaza, Phase 5 DHA, Lahore',
                'is_active' => true,
                'is_verified' => true,
                'verification_status' => 'verified',
                'status' => 'active',
            ]
        );
        $agency1->update(['agency_code' => 'PC-001']);

        CompanyDomain::firstOrCreate(
            ['company_id' => $agency1->id, 'domain' => 'apex-properties.propertcruise.test'],
            ['is_primary' => true, 'is_verified' => true]
        );

        $owner1 = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'tariq@apexproperties.pk'],
            [
                'company_id' => $agency1->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Malik Tariq Mahmood',
                'password' => Hash::make('password'),
                'phone' => '+923218889900',
                'designation' => 'Principal / Managing Director',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($ownerRole) $owner1->roles()->syncWithoutDetaching([$ownerRole->id]);
        $agency1->update(['owner_id' => $owner1->id]);

        $agent1A = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'farhan@apexproperties.pk'],
            [
                'company_id' => $agency1->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Farhan Qureshi',
                'password' => Hash::make('password'),
                'phone' => '+923218889901',
                'designation' => 'Sales Director',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($managerRole) $agent1A->roles()->syncWithoutDetaching([$managerRole->id]);

        $agent1B = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'sara@apexproperties.pk'],
            [
                'company_id' => $agency1->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Sara Ahmed',
                'password' => Hash::make('password'),
                'phone' => '+923218889902',
                'designation' => 'Senior Property Consultant',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($agentRole) $agent1B->roles()->syncWithoutDetaching([$agentRole->id]);

        $this->ensureStages($agency1);

        // 3. AGENCY 2: Lahore Estate Group (PC-002)
        $agency2 = Company::firstOrCreate(
            ['slug' => 'lahore-estate-group'],
            [
                'agency_code' => 'PC-002',
                'name' => 'Lahore Estate Group',
                'registered_business_name' => 'Lahore Estate Group Realtors',
                'business_registration_number' => 'NTN-7738291-3',
                'email' => 'info@lahoreestategroup.com',
                'phone' => '+923004455667',
                'whatsapp' => '+923004455667',
                'city' => 'Lahore',
                'address' => 'Plaza 12, Main Boulevard, Gulberg III, Lahore',
                'is_active' => true,
                'is_verified' => true,
                'verification_status' => 'verified',
                'status' => 'active',
            ]
        );
        $agency2->update(['agency_code' => 'PC-002']);

        CompanyDomain::firstOrCreate(
            ['company_id' => $agency2->id, 'domain' => 'lahore-estate-group.propertcruise.test'],
            ['is_primary' => true, 'is_verified' => true]
        );

        Subscription::firstOrCreate(
            ['company_id' => $agency2->id],
            [
                'package_id' => $package ? $package->id : 1,
                'status' => SubscriptionStatus::ACTIVE,
                'billing_interval' => 'monthly',
                'amount' => 35000,
                'starts_at' => now()->subMonths(2),
            ]
        );

        $owner2 = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'usman@lahoreestategroup.com'],
            [
                'company_id' => $agency2->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Ch. Usman Ghani',
                'password' => Hash::make('password'),
                'phone' => '+923004455667',
                'designation' => 'CEO & Founder',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($ownerRole) $owner2->roles()->syncWithoutDetaching([$ownerRole->id]);
        $agency2->update(['owner_id' => $owner2->id]);

        $agent2A = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'hamza@lahoreestategroup.com'],
            [
                'company_id' => $agency2->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Hamza Ali',
                'password' => Hash::make('password'),
                'phone' => '+923004455668',
                'designation' => 'Commercial Specialist',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($agentRole) $agent2A->roles()->syncWithoutDetaching([$agentRole->id]);

        $agent2B = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'zainab@lahoreestategroup.com'],
            [
                'company_id' => $agency2->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Zainab Bibi',
                'password' => Hash::make('password'),
                'phone' => '+923004455669',
                'designation' => 'Residential Consultant',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($agentRole) $agent2B->roles()->syncWithoutDetaching([$agentRole->id]);

        $this->ensureStages($agency2);

        // 4. AGENCY 3: Bahria Town Experts (PC-003)
        $agency3 = Company::firstOrCreate(
            ['slug' => 'bahria-town-experts'],
            [
                'agency_code' => 'PC-003',
                'name' => 'Bahria Town Experts',
                'registered_business_name' => 'Bahria Real Estate Advisors Ltd',
                'business_registration_number' => 'NTN-6629104-5',
                'email' => 'info@bahriatownexperts.com',
                'phone' => '+923331122334',
                'whatsapp' => '+923331122334',
                'city' => 'Lahore',
                'address' => 'Sector C Commercial, Bahria Town Lahore',
                'is_active' => true,
                'is_verified' => true,
                'verification_status' => 'verified',
                'status' => 'active',
            ]
        );
        $agency3->update(['agency_code' => 'PC-003']);

        CompanyDomain::firstOrCreate(
            ['company_id' => $agency3->id, 'domain' => 'bahria-town-experts.propertcruise.test'],
            ['is_primary' => true, 'is_verified' => true]
        );

        Subscription::firstOrCreate(
            ['company_id' => $agency3->id],
            [
                'package_id' => $package ? $package->id : 1,
                'status' => SubscriptionStatus::ACTIVE,
                'billing_interval' => 'monthly',
                'amount' => 20000,
                'starts_at' => now()->subMonths(1),
            ]
        );

        $owner3 = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'rafique@bahriatownexperts.com'],
            [
                'company_id' => $agency3->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Haji Rafique Ahmed',
                'password' => Hash::make('password'),
                'phone' => '+923331122334',
                'designation' => 'Principal Broker',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($ownerRole) $owner3->roles()->syncWithoutDetaching([$ownerRole->id]);
        $agency3->update(['owner_id' => $owner3->id]);

        $agent3A = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'ali@bahriatownexperts.com'],
            [
                'company_id' => $agency3->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => 'Ali Raza',
                'password' => Hash::make('password'),
                'phone' => '+923331122335',
                'designation' => 'Plot Sales Manager',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        if ($agentRole) $agent3A->roles()->syncWithoutDetaching([$agentRole->id]);

        $this->ensureStages($agency3);

        // 5. SEED 25+ REALISTIC GLOBAL LEADS
        $leadsData = [
            // UNASSIGNED GLOBAL POOL LEADS
            [
                'lead_code' => 'PC-LD-10001',
                'name' => 'Chaudhry Akram Jameel',
                'phone' => '+923001230001',
                'whatsapp' => '+923001230001',
                'email' => 'akram.jameel@gmail.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 6',
                'type' => 'Residential Plot',
                'size' => '1 Kanal',
                'budget' => 45000000,
                'priority' => 'urgent',
                'status' => LeadStatus::NEW,
                'company' => null,
                'agent' => null,
            ],
            [
                'lead_code' => 'PC-LD-10002',
                'name' => 'Dr. Salman Haider',
                'phone' => '+923001230002',
                'whatsapp' => '+923001230002',
                'email' => 'dr.salman@shifa.pk',
                'purpose' => 'for_sale',
                'society' => 'Gulberg III',
                'type' => 'Commercial Plot',
                'size' => '8 Marla',
                'budget' => 95000000,
                'priority' => 'high',
                'status' => LeadStatus::NEW,
                'company' => null,
                'agent' => null,
            ],
            [
                'lead_code' => 'PC-LD-10003',
                'name' => 'Mian Waqas Rasheed',
                'phone' => '+923001230003',
                'whatsapp' => '+923001230003',
                'email' => 'waqas.rasheed@outlook.com',
                'purpose' => 'for_rent',
                'society' => 'DHA Phase 5',
                'type' => 'House / Villa',
                'size' => '2 Kanal',
                'budget' => 450000,
                'priority' => 'medium',
                'status' => LeadStatus::NEW,
                'company' => null,
                'agent' => null,
            ],
            [
                'lead_code' => 'PC-LD-10004',
                'name' => 'Sheikh Noman Munir',
                'phone' => '+923001230004',
                'whatsapp' => '+923001230004',
                'email' => 'noman.munir@textiles.pk',
                'purpose' => 'investment',
                'society' => 'Lake City',
                'type' => 'Residential Plot',
                'size' => '10 Marla',
                'budget' => 22000000,
                'priority' => 'high',
                'status' => LeadStatus::NEW,
                'company' => null,
                'agent' => null,
            ],
            [
                'lead_code' => 'PC-LD-10005',
                'name' => 'Khurram Shehzad Butt',
                'phone' => '+923001230005',
                'whatsapp' => '+923001230005',
                'email' => 'khurram.butt@gmail.com',
                'purpose' => 'for_sale',
                'society' => 'State Life Phase 1',
                'type' => 'House / Villa',
                'size' => '1 Kanal',
                'budget' => 52000000,
                'priority' => 'low',
                'status' => LeadStatus::NEW,
                'company' => null,
                'agent' => null,
            ],

            // ASSIGNED TO APEX PROPERTIES DHA (PC-001)
            [
                'lead_code' => 'PC-LD-20001',
                'name' => 'Brig. (R) Tariq Mansoor',
                'phone' => '+923214450001',
                'whatsapp' => '+923214450001',
                'email' => 'tariq.mansoor@mil.pk',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 6',
                'type' => 'House / Villa',
                'size' => '1 Kanal Corner',
                'budget' => 85000000,
                'priority' => 'urgent',
                'status' => LeadStatus::CLOSED_WON,
                'company' => $agency1,
                'agent' => $agent1A,
            ],
            [
                'lead_code' => 'PC-LD-20002',
                'name' => 'Naveed Akhtar Khan',
                'phone' => '+923214450002',
                'whatsapp' => '+923214450002',
                'email' => 'naveed.akhtar@itcorp.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 7',
                'type' => 'Residential Plot',
                'size' => '10 Marla',
                'budget' => 19500000,
                'priority' => 'high',
                'status' => LeadStatus::SITE_VISIT,
                'company' => $agency1,
                'agent' => $agent1B,
            ],
            [
                'lead_code' => 'PC-LD-20003',
                'name' => 'Kamran Safdar Gill',
                'phone' => '+923214450003',
                'whatsapp' => '+923214450003',
                'email' => 'kamran.gill@gillsons.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 8 Air Avenue',
                'type' => 'House / Villa',
                'size' => '1 Kanal',
                'budget' => 68000000,
                'priority' => 'medium',
                'status' => LeadStatus::CONTACTED,
                'company' => $agency1,
                'agent' => $agent1A,
            ],
            [
                'lead_code' => 'PC-LD-20004',
                'name' => 'Farooq Azam Mir',
                'phone' => '+923214450004',
                'whatsapp' => '+923214450004',
                'email' => 'farooq.mir@mirgroup.com',
                'purpose' => 'for_rent',
                'society' => 'DHA Phase 5',
                'type' => 'Commercial Plaza',
                'size' => '4 Marla Commercial',
                'budget' => 650000,
                'priority' => 'urgent',
                'status' => LeadStatus::NEGOTIATION,
                'company' => $agency1,
                'agent' => $owner1,
            ],
            [
                'lead_code' => 'PC-LD-20005',
                'name' => 'Hassan Raza Zaidi',
                'phone' => '+923214450005',
                'whatsapp' => '+923214450005',
                'email' => 'hassan.zaidi@yahoo.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 9 Prism',
                'type' => 'Residential Plot',
                'size' => '1 Kanal',
                'budget' => 28000000,
                'priority' => 'medium',
                'status' => LeadStatus::LOST,
                'company' => $agency1,
                'agent' => $agent1B,
            ],
            [
                'lead_code' => 'PC-LD-20006',
                'name' => 'Babar Bilal Chaudhry',
                'phone' => '+923214450006',
                'whatsapp' => '+923214450006',
                'email' => 'babar.bilal@gmail.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 6',
                'type' => 'Residential Plot',
                'size' => '2 Kanal',
                'budget' => 110000000,
                'priority' => 'high',
                'status' => LeadStatus::INTERESTED,
                'company' => $agency1,
                'agent' => $agent1A,
            ],
            [
                'lead_code' => 'PC-LD-20007',
                'name' => 'Zeeshan Mukhtar',
                'phone' => '+923214450007',
                'whatsapp' => '+923214450007',
                'email' => 'zeeshan.mukhtar@live.com',
                'purpose' => 'for_sale',
                'society' => 'DHA Phase 5',
                'type' => 'Residential Plot',
                'size' => '10 Marla',
                'budget' => 32000000,
                'priority' => 'low',
                'status' => LeadStatus::ASSIGNED,
                'company' => $agency1,
                'agent' => $agent1B,
            ],

            // ASSIGNED TO LAHORE ESTATE GROUP (PC-002)
            [
                'lead_code' => 'PC-LD-30001',
                'name' => 'Rana Tahir Mehmood',
                'phone' => '+923005560001',
                'whatsapp' => '+923005560001',
                'email' => 'rana.tahir@mehmoodmills.com',
                'purpose' => 'for_sale',
                'society' => 'Gulberg III',
                'type' => 'Commercial Building',
                'size' => '1 Kanal',
                'budget' => 250000000,
                'priority' => 'urgent',
                'status' => LeadStatus::CLOSED_WON,
                'company' => $agency2,
                'agent' => $agent2A,
            ],
            [
                'lead_code' => 'PC-LD-30002',
                'name' => 'Mrs. Samina Parveen',
                'phone' => '+923005560002',
                'whatsapp' => '+923005560002',
                'email' => 'samina.parveen@gmail.com',
                'purpose' => 'for_sale',
                'society' => 'Gulberg II',
                'type' => 'Apartment / Flat',
                'size' => '3 Bed Luxury Penthouse',
                'budget' => 48000000,
                'priority' => 'high',
                'status' => LeadStatus::SITE_VISIT,
                'company' => $agency2,
                'agent' => $agent2B,
            ],
            [
                'lead_code' => 'PC-LD-30003',
                'name' => 'Adeel Khawar Qureshi',
                'phone' => '+923005560003',
                'whatsapp' => '+923005560003',
                'email' => 'adeel.qureshi@banker.com',
                'purpose' => 'for_sale',
                'society' => 'Model Town Block C',
                'type' => 'House / Villa',
                'size' => '2 Kanal',
                'budget' => 140000000,
                'priority' => 'medium',
                'status' => LeadStatus::CONTACTED,
                'company' => $agency2,
                'agent' => $owner2,
            ],
            [
                'lead_code' => 'PC-LD-30004',
                'name' => 'Junaid Zia Hashmi',
                'phone' => '+923005560004',
                'whatsapp' => '+923005560004',
                'email' => 'junaid.hashmi@pharma.com',
                'purpose' => 'for_rent',
                'society' => 'Gulberg III',
                'type' => 'Commercial Office',
                'size' => '2500 Sq Ft',
                'budget' => 380000,
                'priority' => 'medium',
                'status' => LeadStatus::NEGOTIATION,
                'company' => $agency2,
                'agent' => $agent2A,
            ],
            [
                'lead_code' => 'PC-LD-30005',
                'name' => 'Sohail Tanveer Gujjar',
                'phone' => '+923005560005',
                'whatsapp' => '+923005560005',
                'email' => 'sohail.tanveer@gujjar.com',
                'purpose' => 'for_sale',
                'society' => 'Cavalry Ground',
                'type' => 'House / Villa',
                'size' => '1 Kanal',
                'budget' => 75000000,
                'priority' => 'low',
                'status' => LeadStatus::LOST,
                'company' => $agency2,
                'agent' => $agent2B,
            ],
            [
                'lead_code' => 'PC-LD-30006',
                'name' => 'Umer Farooq Dar',
                'phone' => '+923005560006',
                'whatsapp' => '+923005560006',
                'email' => 'umer.dar@darsteel.com',
                'purpose' => 'investment',
                'society' => 'Gulberg Main Boulevard',
                'type' => 'Commercial Shop',
                'size' => '500 Sq Ft',
                'budget' => 35000000,
                'priority' => 'urgent',
                'status' => LeadStatus::INTERESTED,
                'company' => $agency2,
                'agent' => $agent2A,
            ],

            // ASSIGNED TO BAHRIA TOWN EXPERTS (PC-003)
            [
                'lead_code' => 'PC-LD-40001',
                'name' => 'Haji Mukhtar Sadiq',
                'phone' => '+923338870001',
                'whatsapp' => '+923338870001',
                'email' => 'mukhtar.sadiq@sadiqgroup.com',
                'purpose' => 'for_sale',
                'society' => 'Bahria Town Sector C',
                'type' => 'House / Villa',
                'size' => '1 Kanal Designer Villa',
                'budget' => 62000000,
                'priority' => 'urgent',
                'status' => LeadStatus::CLOSED_WON,
                'company' => $agency3,
                'agent' => $agent3A,
            ],
            [
                'lead_code' => 'PC-LD-40002',
                'name' => 'Shahid Mehmood Virk',
                'phone' => '+923338870002',
                'whatsapp' => '+923338870002',
                'email' => 'shahid.virk@virkfarms.pk',
                'purpose' => 'for_sale',
                'society' => 'Bahria Town Sector F',
                'type' => 'Residential Plot',
                'size' => '10 Marla',
                'budget' => 13500000,
                'priority' => 'high',
                'status' => LeadStatus::SITE_VISIT,
                'company' => $agency3,
                'agent' => $agent3A,
            ],
            [
                'lead_code' => 'PC-LD-40003',
                'name' => 'Engr. Bilal Naseer',
                'phone' => '+923338870003',
                'whatsapp' => '+923338870003',
                'email' => 'bilal.naseer@nespak.com',
                'purpose' => 'for_sale',
                'society' => 'Bahria Town Sector B',
                'type' => 'Residential Plot',
                'size' => '1 Kanal',
                'budget' => 27000000,
                'priority' => 'medium',
                'status' => LeadStatus::CONTACTED,
                'company' => $agency3,
                'agent' => $owner3,
            ],
            [
                'lead_code' => 'PC-LD-40004',
                'name' => 'Mirza Faisal Baig',
                'phone' => '+923338870004',
                'whatsapp' => '+923338870004',
                'email' => 'faisal.baig@baigautos.pk',
                'purpose' => 'for_sale',
                'society' => 'Bahria Orchard Phase 1',
                'type' => 'House / Villa',
                'size' => '5 Marla Triple Storey',
                'budget' => 18000000,
                'priority' => 'high',
                'status' => LeadStatus::BOOKING,
                'company' => $agency3,
                'agent' => $agent3A,
            ],
            [
                'lead_code' => 'PC-LD-40005',
                'name' => 'Taimoor Shahzad Warraich',
                'phone' => '+923338870005',
                'whatsapp' => '+923338870005',
                'email' => 'taimoor.warraich@gmail.com',
                'purpose' => 'for_rent',
                'society' => 'Bahria Town Sector C',
                'type' => 'Commercial Shop',
                'size' => '350 Sq Ft',
                'budget' => 120000,
                'priority' => 'medium',
                'status' => LeadStatus::ASSIGNED,
                'company' => $agency3,
                'agent' => $agent3A,
            ],
            [
                'lead_code' => 'PC-LD-40006',
                'name' => 'Naeem Iqbal Cheema',
                'phone' => '+923338870006',
                'whatsapp' => '+923338870006',
                'email' => 'naeem.cheema@cheemagroup.com',
                'purpose' => 'for_sale',
                'society' => 'Bahria Town Sector E',
                'type' => 'Residential Plot',
                'size' => '10 Marla',
                'budget' => 15000000,
                'priority' => 'low',
                'status' => LeadStatus::LOST,
                'company' => $agency3,
                'agent' => $owner3,
            ],
        ];

        foreach ($leadsData as $item) {
            $comp = $item['company'];
            $agent = $item['agent'];

            $stage = null;
            if ($comp) {
                $stageSlug = $item['status']->value;
                $stage = PipelineStage::where('company_id', $comp->id)->where('slug', $stageSlug)->first()
                    ?? PipelineStage::where('company_id', $comp->id)->first();
            }

            $lead = Lead::withoutGlobalScopes()->updateOrCreate(
                ['lead_code' => $item['lead_code']],
                [
                    'company_id' => $comp?->id,
                    'pipeline_stage_id' => $stage?->id,
                    'assigned_user_id' => $agent?->id,
                    'assigned_by_user_id' => $comp ? $admin->id : null,
                    'creator_user_id' => $admin->id,
                    'customer_name' => $item['name'],
                    'phone' => $item['phone'],
                    'whatsapp' => $item['whatsapp'],
                    'email' => $item['email'],
                    'purpose' => $item['purpose'],
                    'preferred_city' => 'Lahore',
                    'preferred_society' => $item['society'],
                    'preferred_property_type' => $item['type'],
                    'preferred_size' => $item['size'],
                    'budget' => $item['budget'],
                    'budget_max' => $item['budget'],
                    'source' => 'marketplace_inquiry',
                    'status' => $item['status'],
                    'assignment_status' => $comp ? 'assigned_to_agency' : 'unassigned',
                    'priority' => $item['priority'],
                    'assigned_at' => $comp ? now()->subDays(mt_rand(1, 10)) : null,
                    'notes' => "High-value Lahore real estate inquiry for {$item['size']} {$item['type']} in {$item['society']}.",
                ]
            );

            // Record assignment history if assigned
            if ($comp && $lead->assignmentHistories()->count() === 0) {
                LeadAssignmentHistory::create([
                    'lead_id' => $lead->id,
                    'from_company_id' => null,
                    'to_company_id' => $comp->id,
                    'from_user_id' => null,
                    'to_user_id' => $agent?->id,
                    'assigned_by_user_id' => $admin->id,
                    'assignment_type' => 'manual',
                    'notes' => "Assigned to {$comp->name} by Super Admin.",
                    'created_at' => $lead->assigned_at ?? now(),
                ]);

                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $admin->id,
                    'type' => 'lead_assigned',
                    'notes' => "Lead assigned to {$comp->name}.",
                    'completed_at' => now(),
                    'outcome' => 'assigned',
                ]);
            }
        }

        // 6. Demonstrate a Reassignment / Transfer between agencies
        // Transfer one lead from Apex to Bahria Town Experts
        $transferredLead = Lead::withoutGlobalScopes()->where('lead_code', 'PC-LD-40001')->first();
        if ($transferredLead && $transferredLead->assignmentHistories()->count() == 1) {
            LeadAssignmentHistory::create([
                'lead_id' => $transferredLead->id,
                'from_company_id' => $agency1->id,
                'to_company_id' => $agency3->id,
                'from_user_id' => $agent1A->id,
                'to_user_id' => $agent3A->id,
                'assigned_by_user_id' => $admin->id,
                'assignment_type' => 'transfer',
                'notes' => 'Customer requested Bahria Town specific specialist. Transferred from Apex to Bahria Town Experts.',
                'created_at' => now()->subDays(2),
            ]);
        }
    }

    protected function ensureStages(Company $company): void
    {
        $stages = [
            ['name' => 'New Lead', 'slug' => 'new', 'color' => '#0d6efd', 'order_index' => 1, 'is_default' => true, 'sla_hours' => 2],
            ['name' => 'Assigned', 'slug' => 'assigned', 'color' => '#6f42c1', 'order_index' => 2, 'sla_hours' => 4],
            ['name' => 'Contact Attempted', 'slug' => 'contact_attempted', 'color' => '#fd7e14', 'order_index' => 3, 'sla_hours' => 6],
            ['name' => 'Contacted', 'slug' => 'contacted', 'color' => '#20c997', 'order_index' => 4, 'sla_hours' => 12],
            ['name' => 'Interested', 'slug' => 'interested', 'color' => '#198754', 'order_index' => 5],
            ['name' => 'Follow-up Required', 'slug' => 'follow_up_required', 'color' => '#ffc107', 'order_index' => 6, 'sla_hours' => 24],
            ['name' => 'Meeting Scheduled', 'slug' => 'meeting_scheduled', 'color' => '#0dcaf0', 'order_index' => 7],
            ['name' => 'Site Visit', 'slug' => 'site_visit', 'color' => '#6610f2', 'order_index' => 8],
            ['name' => 'Negotiation', 'slug' => 'negotiation', 'color' => '#d63384', 'order_index' => 9],
            ['name' => 'Booking', 'slug' => 'booking', 'color' => '#055160', 'order_index' => 10],
            ['name' => 'Closed Won', 'slug' => 'closed_won', 'color' => '#198754', 'order_index' => 11, 'is_won' => true],
            ['name' => 'Lost', 'slug' => 'lost', 'color' => '#dc3545', 'order_index' => 12, 'is_lost' => true],
            ['name' => 'Not Interested', 'slug' => 'not_interested', 'color' => '#6c757d', 'order_index' => 13, 'is_lost' => true],
        ];

        foreach ($stages as $stage) {
            PipelineStage::firstOrCreate(
                ['company_id' => $company->id, 'slug' => $stage['slug']],
                array_merge($stage, ['company_id' => $company->id])
            );
        }
    }
}
