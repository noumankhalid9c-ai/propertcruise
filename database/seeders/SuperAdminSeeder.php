<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'admin@propertcruise.com'],
            [
                'name' => 'Propert Cruise Super Admin',
                'user_type' => UserType::PLATFORM,
                'company_id' => null,
                'password' => Hash::make('Admin@12345'),
                'phone' => '+923001234567',
                'designation' => 'Chief Platform Administrator',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $superAdminRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->first();
        if ($superAdminRole) {
            $superAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }
    }
}

