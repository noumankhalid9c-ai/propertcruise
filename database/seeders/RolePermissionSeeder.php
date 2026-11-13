<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Define Core Permissions
        $permissions = [
            // Leads module
            ['name' => 'View Leads', 'slug' => 'leads.view', 'module' => 'leads'],
            ['name' => 'Create Leads', 'slug' => 'leads.create', 'module' => 'leads'],
            ['name' => 'Edit Leads', 'slug' => 'leads.edit', 'module' => 'leads'],
            ['name' => 'Assign Leads', 'slug' => 'leads.assign', 'module' => 'leads'],
            ['name' => 'Export Leads', 'slug' => 'leads.export', 'module' => 'leads'],
            ['name' => 'Dispute Leads', 'slug' => 'leads.dispute', 'module' => 'leads'],

            // Properties module
            ['name' => 'View Properties', 'slug' => 'properties.view', 'module' => 'properties'],
            ['name' => 'Create Properties', 'slug' => 'properties.create', 'module' => 'properties'],
            ['name' => 'Edit Properties', 'slug' => 'properties.edit', 'module' => 'properties'],
            ['name' => 'Delete Properties', 'slug' => 'properties.delete', 'module' => 'properties'],
            ['name' => 'Publish to Marketplace', 'slug' => 'properties.publish', 'module' => 'properties'],

            // Transactions / Deals
            ['name' => 'View Deals', 'slug' => 'deals.view', 'module' => 'deals'],
            ['name' => 'Create Deals', 'slug' => 'deals.create', 'module' => 'deals'],
            ['name' => 'Approve Deals', 'slug' => 'deals.approve', 'module' => 'deals'],

            // Staff & HR
            ['name' => 'Manage Staff', 'slug' => 'staff.manage', 'module' => 'staff'],
            ['name' => 'Manage Attendance', 'slug' => 'attendance.manage', 'module' => 'attendance'],
            ['name' => 'Manage Payroll', 'slug' => 'payroll.manage', 'module' => 'payroll'],

            // Settings & Reports
            ['name' => 'View Financial Reports', 'slug' => 'reports.financial', 'module' => 'reports'],
            ['name' => 'View Agent Reports', 'slug' => 'reports.performance', 'module' => 'reports'],
            ['name' => 'Manage Agency Settings', 'slug' => 'settings.manage', 'module' => 'settings'],
        ];

        $permissionModels = [];
        foreach ($permissions as $perm) {
            $permissionModels[$perm['slug']] = Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        // 2. Define System Roles
        $roles = [
            UserRole::SUPER_ADMIN->value => [
                'name' => 'Super Admin',
                'description' => 'Platform administrator with full global privileges across all companies.',
                'permissions' => array_keys($permissionModels),
            ],
            UserRole::COMPANY_OWNER->value => [
                'name' => 'Company Owner',
                'description' => 'Owner of the real estate agency workspace with complete control.',
                'permissions' => array_keys($permissionModels),
            ],
            UserRole::MANAGER->value => [
                'name' => 'Agency Manager',
                'description' => 'Supervises sales teams, distributes leads, reviews follow-ups and approves deals.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.dispute',
                    'properties.view', 'properties.create', 'properties.edit', 'properties.publish',
                    'deals.view', 'deals.create', 'deals.approve',
                    'attendance.manage', 'reports.performance',
                ],
            ],
            UserRole::AGENT->value => [
                'name' => 'Real Estate Agent',
                'description' => 'Works assigned leads, updates pipeline stages, logs visits and submits deals.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit',
                    'properties.view', 'properties.create', 'properties.edit',
                    'deals.view', 'deals.create',
                ],
            ],
            UserRole::ACCOUNTANT->value => [
                'name' => 'Accountant & HR',
                'description' => 'Financial records, payroll calculation, commissions and vouchers.',
                'permissions' => [
                    'deals.view', 'payroll.manage', 'attendance.manage', 'reports.financial',
                ],
            ],
            UserRole::MARKETING->value => [
                'name' => 'Marketing Specialist',
                'description' => 'Promotes listings, manages social schedules, and handles marketing templates.',
                'permissions' => [
                    'properties.view', 'properties.create', 'properties.publish', 'reports.performance',
                ],
            ],
            UserRole::B2C_USER->value => [
                'name' => 'Public User / Buyer / Seller',
                'description' => 'Public portal account for saving searches, favorites and submitting properties.',
                'permissions' => [
                    'properties.view', 'properties.create',
                ],
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::updateOrCreate(
                ['slug' => $slug, 'company_id' => null],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'is_system' => true,
                ]
            );

            $permIds = [];
            foreach ($data['permissions'] as $pSlug) {
                if (isset($permissionModels[$pSlug])) {
                    $permIds[] = $permissionModels[$pSlug]->id;
                }
            }
            $role->permissions()->sync($permIds);
        }
    }
}

