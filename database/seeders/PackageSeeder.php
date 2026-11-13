<?php

namespace Database\Seeders;

use App\Enums\PackageTier;
use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Basic Agency',
                'tier' => PackageTier::BASIC,
                'slug' => 'basic',
                'description' => 'Ideal for independent real estate agents and small boutique agencies starting out.',
                'monthly_price' => 15000,
                'quarterly_price' => 40000,
                'annual_price' => 150000,
                'currency' => 'PKR',
                'staff_limit' => 5,
                'monthly_leads_limit' => 20,
                'listing_limit' => 50,
                'storage_mb' => 2048,
                'branches_limit' => 1,
                'has_advanced_crm' => false,
                'has_automated_lead_assignment' => false,
                'has_whatsapp_integration' => false,
                'has_white_label' => false,
                'has_custom_domain' => false,
                'has_payroll_and_attendance' => false,
                'has_commission_engine' => true,
                'has_social_scheduling' => false,
                'has_ai_assistant' => false,
                'is_public' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Premium Agency',
                'tier' => PackageTier::PREMIUM,
                'slug' => 'premium',
                'description' => 'For growing agencies requiring sales pipelines, team reports, WhatsApp integration and lead automation.',
                'monthly_price' => 35000,
                'quarterly_price' => 95000,
                'annual_price' => 360000,
                'currency' => 'PKR',
                'staff_limit' => 15,
                'monthly_leads_limit' => 75,
                'listing_limit' => 250,
                'storage_mb' => 10240,
                'branches_limit' => 2,
                'has_advanced_crm' => true,
                'has_automated_lead_assignment' => true,
                'has_whatsapp_integration' => true,
                'has_white_label' => false,
                'has_custom_domain' => true,
                'has_payroll_and_attendance' => true,
                'has_commission_engine' => true,
                'has_social_scheduling' => true,
                'has_ai_assistant' => false,
                'is_public' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Gold Agency',
                'tier' => PackageTier::GOLD,
                'slug' => 'gold',
                'description' => 'Enterprise real estate firms with multi-team, multi-branch, white-label branding and advanced automation.',
                'monthly_price' => 75000,
                'quarterly_price' => 200000,
                'annual_price' => 750000,
                'currency' => 'PKR',
                'staff_limit' => 50,
                'monthly_leads_limit' => 250,
                'listing_limit' => 1000,
                'storage_mb' => 51200,
                'branches_limit' => 5,
                'has_advanced_crm' => true,
                'has_automated_lead_assignment' => true,
                'has_whatsapp_integration' => true,
                'has_white_label' => true,
                'has_custom_domain' => true,
                'has_payroll_and_attendance' => true,
                'has_commission_engine' => true,
                'has_social_scheduling' => true,
                'has_ai_assistant' => true,
                'is_public' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Custom Enterprise',
                'tier' => PackageTier::CUSTOM,
                'slug' => 'custom',
                'description' => 'Bespoke limits, dedicated infrastructure, negotiated lead allocation and custom integrations.',
                'monthly_price' => 150000,
                'quarterly_price' => 400000,
                'annual_price' => 1500000,
                'currency' => 'PKR',
                'staff_limit' => 200,
                'monthly_leads_limit' => 1000,
                'listing_limit' => 5000,
                'storage_mb' => 204800,
                'branches_limit' => 20,
                'has_advanced_crm' => true,
                'has_automated_lead_assignment' => true,
                'has_whatsapp_integration' => true,
                'has_white_label' => true,
                'has_custom_domain' => true,
                'has_payroll_and_attendance' => true,
                'has_commission_engine' => true,
                'has_social_scheduling' => true,
                'has_ai_assistant' => true,
                'is_public' => true,
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            Package::updateOrCreate(['slug' => $pkg['slug']], $pkg);
        }
    }
}

