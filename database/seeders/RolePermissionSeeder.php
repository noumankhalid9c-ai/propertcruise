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
        // 1. Define Granular Module Permissions
        $permissions = [
            // Users module
            ['name' => 'View Users', 'slug' => 'users.view', 'module' => 'users'],
            ['name' => 'Create Users', 'slug' => 'users.create', 'module' => 'users'],
            ['name' => 'Edit Users', 'slug' => 'users.edit', 'module' => 'users'],
            ['name' => 'Delete Users', 'slug' => 'users.delete', 'module' => 'users'],
            ['name' => 'Assign Roles to Users', 'slug' => 'users.assign', 'module' => 'users'],
            ['name' => 'Export Users', 'slug' => 'users.export', 'module' => 'users'],
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'module' => 'users'],

            // Roles module
            ['name' => 'View Roles', 'slug' => 'roles.view', 'module' => 'roles'],
            ['name' => 'Create Roles', 'slug' => 'roles.create', 'module' => 'roles'],
            ['name' => 'Edit Roles', 'slug' => 'roles.edit', 'module' => 'roles'],
            ['name' => 'Delete Roles', 'slug' => 'roles.delete', 'module' => 'roles'],
            ['name' => 'Manage Roles', 'slug' => 'roles.manage', 'module' => 'roles'],

            // Permissions module
            ['name' => 'View Permissions', 'slug' => 'permissions.view', 'module' => 'permissions'],
            ['name' => 'Manage Permissions', 'slug' => 'permissions.manage', 'module' => 'permissions'],

            // Leads module
            ['name' => 'View Leads', 'slug' => 'leads.view', 'module' => 'leads'],
            ['name' => 'Create Leads', 'slug' => 'leads.create', 'module' => 'leads'],
            ['name' => 'Edit Leads', 'slug' => 'leads.edit', 'module' => 'leads'],
            ['name' => 'Delete Leads', 'slug' => 'leads.delete', 'module' => 'leads'],
            ['name' => 'Approve Leads', 'slug' => 'leads.approve', 'module' => 'leads'],
            ['name' => 'Assign Leads', 'slug' => 'leads.assign', 'module' => 'leads'],
            ['name' => 'Transfer Leads', 'slug' => 'leads.transfer', 'module' => 'leads'],
            ['name' => 'Follow up Leads', 'slug' => 'leads.followup', 'module' => 'leads'],
            ['name' => 'Export Leads', 'slug' => 'leads.export', 'module' => 'leads'],
            ['name' => 'Manage Leads', 'slug' => 'leads.manage', 'module' => 'leads'],
            ['name' => 'Manage CRM Pipeline', 'slug' => 'crm.manage', 'module' => 'leads'],
            ['name' => 'Dispute Leads', 'slug' => 'leads.dispute', 'module' => 'leads'],

            // Global Leads (Platform Super Admin)
            ['name' => 'View Global Leads', 'slug' => 'global_leads.view', 'module' => 'global_leads'],
            ['name' => 'Create Global Leads', 'slug' => 'global_leads.create', 'module' => 'global_leads'],
            ['name' => 'Edit Global Leads', 'slug' => 'global_leads.edit', 'module' => 'global_leads'],
            ['name' => 'Assign Global Leads', 'slug' => 'global_leads.assign', 'module' => 'global_leads'],
            ['name' => 'Transfer Global Leads', 'slug' => 'global_leads.transfer', 'module' => 'global_leads'],
            ['name' => 'Export Global Leads', 'slug' => 'global_leads.export', 'module' => 'global_leads'],
            ['name' => 'View Global Reports', 'slug' => 'global_reports.view', 'module' => 'global_leads'],

            // Properties module
            ['name' => 'View Properties', 'slug' => 'properties.view', 'module' => 'properties'],
            ['name' => 'Create Properties', 'slug' => 'properties.create', 'module' => 'properties'],
            ['name' => 'Edit Properties', 'slug' => 'properties.edit', 'module' => 'properties'],
            ['name' => 'Delete Properties', 'slug' => 'properties.delete', 'module' => 'properties'],
            ['name' => 'Submit Properties for Approval', 'slug' => 'properties.submit', 'module' => 'properties'],
            ['name' => 'Approve Properties', 'slug' => 'properties.approve', 'module' => 'properties'],
            ['name' => 'Reject Properties', 'slug' => 'properties.reject', 'module' => 'properties'],
            ['name' => 'Publish to Marketplace', 'slug' => 'properties.publish', 'module' => 'properties'],
            ['name' => 'Archive Properties', 'slug' => 'properties.archive', 'module' => 'properties'],
            ['name' => 'Verify Properties', 'slug' => 'properties.verify', 'module' => 'properties'],
            ['name' => 'View Property Reports', 'slug' => 'properties.report.view', 'module' => 'properties'],
            ['name' => 'Manage Property Reports', 'slug' => 'properties.report.manage', 'module' => 'properties'],
            ['name' => 'Review Duplicate Properties', 'slug' => 'properties.duplicate.review', 'module' => 'properties'],
            ['name' => 'Manage Property Expiry', 'slug' => 'properties.expiry.manage', 'module' => 'properties'],
            ['name' => 'Export Properties', 'slug' => 'properties.export', 'module' => 'properties'],
            ['name' => 'Manage Properties', 'slug' => 'properties.manage', 'module' => 'properties'],

            // Agencies & Verification
            ['name' => 'View Agencies', 'slug' => 'agencies.view', 'module' => 'agencies'],
            ['name' => 'Create Agencies', 'slug' => 'agencies.create', 'module' => 'agencies'],
            ['name' => 'Edit Agencies', 'slug' => 'agencies.edit', 'module' => 'agencies'],
            ['name' => 'Delete Agencies', 'slug' => 'agencies.delete', 'module' => 'agencies'],
            ['name' => 'Activate Agencies', 'slug' => 'agencies.activate', 'module' => 'agencies'],
            ['name' => 'Suspend Agencies', 'slug' => 'agencies.suspend', 'module' => 'agencies'],
            ['name' => 'Clone Agency Workspace', 'slug' => 'agencies.clone', 'module' => 'agencies'],
            ['name' => 'Access Agency Workspace', 'slug' => 'agencies.access_workspace', 'module' => 'agencies'],
            ['name' => 'Verify Agencies', 'slug' => 'agencies.verify', 'module' => 'agencies'],
            ['name' => 'Manage Agencies', 'slug' => 'agencies.manage', 'module' => 'agencies'],

            // Transactions / Deals
            ['name' => 'View Deals', 'slug' => 'deals.view', 'module' => 'deals'],
            ['name' => 'Create Deals', 'slug' => 'deals.create', 'module' => 'deals'],
            ['name' => 'Edit Deals', 'slug' => 'deals.edit', 'module' => 'deals'],
            ['name' => 'Delete Deals', 'slug' => 'deals.delete', 'module' => 'deals'],
            ['name' => 'Approve Deals', 'slug' => 'deals.approve', 'module' => 'deals'],
            ['name' => 'Export Deals', 'slug' => 'deals.export', 'module' => 'deals'],
            ['name' => 'Manage Deals', 'slug' => 'deals.manage', 'module' => 'deals'],

            // Staff & HR
            ['name' => 'View Staff', 'slug' => 'staff.view', 'module' => 'staff'],
            ['name' => 'Create Staff', 'slug' => 'staff.create', 'module' => 'staff'],
            ['name' => 'Edit Staff', 'slug' => 'staff.edit', 'module' => 'staff'],
            ['name' => 'Delete Staff', 'slug' => 'staff.delete', 'module' => 'staff'],
            ['name' => 'Manage Staff', 'slug' => 'staff.manage', 'module' => 'staff'],

            // Attendance
            ['name' => 'View Attendance', 'slug' => 'attendance.view', 'module' => 'attendance'],
            ['name' => 'Manage Attendance', 'slug' => 'attendance.manage', 'module' => 'attendance'],

            // Granular Employee Management, Attendance & Daily Work Tracking
            ['name' => 'View Employees', 'slug' => 'employees.view', 'module' => 'employees'],
            ['name' => 'Create Employees', 'slug' => 'employees.create', 'module' => 'employees'],
            ['name' => 'Edit Employees', 'slug' => 'employees.edit', 'module' => 'employees'],
            ['name' => 'Delete Employees', 'slug' => 'employees.delete', 'module' => 'employees'],
            ['name' => 'Activate Employees', 'slug' => 'employees.activate', 'module' => 'employees'],
            ['name' => 'Suspend Employees', 'slug' => 'employees.suspend', 'module' => 'employees'],
            ['name' => 'View Employee Attendance', 'slug' => 'employees.attendance.view', 'module' => 'employees'],
            ['name' => 'Manage Employee Attendance', 'slug' => 'employees.attendance.manage', 'module' => 'employees'],
            ['name' => 'Correct Employee Attendance', 'slug' => 'employees.attendance.correct', 'module' => 'employees'],
            ['name' => 'View Employee Reports', 'slug' => 'employees.reports.view', 'module' => 'employees'],
            ['name' => 'Export Employee Reports', 'slug' => 'employees.reports.export', 'module' => 'employees'],
            ['name' => 'View Employee Work Activity', 'slug' => 'employees.work_activity.view', 'module' => 'employees'],
            ['name' => 'Assign Employee Tasks', 'slug' => 'employees.tasks.assign', 'module' => 'employees'],
            ['name' => 'Manage Employees', 'slug' => 'employees.manage', 'module' => 'employees'],

            // Payroll
            ['name' => 'View Payroll', 'slug' => 'payroll.view', 'module' => 'payroll'],
            ['name' => 'Create Payroll', 'slug' => 'payroll.create', 'module' => 'payroll'],
            ['name' => 'Approve Payroll', 'slug' => 'payroll.approve', 'module' => 'payroll'],
            ['name' => 'Manage Payroll', 'slug' => 'payroll.manage', 'module' => 'payroll'],

            // Settings & Reports
            ['name' => 'View Reports', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'View Financial Reports', 'slug' => 'reports.financial', 'module' => 'reports'],
            ['name' => 'View Agent Reports', 'slug' => 'reports.performance', 'module' => 'reports'],
            ['name' => 'Export Reports', 'slug' => 'reports.export', 'module' => 'reports'],
            ['name' => 'View Settings', 'slug' => 'settings.view', 'module' => 'settings'],
            ['name' => 'Edit Settings', 'slug' => 'settings.edit', 'module' => 'settings'],
            ['name' => 'Manage Agency Settings', 'slug' => 'settings.manage', 'module' => 'settings'],

            // Audit
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'module' => 'audit'],
            ['name' => 'Export Audit Logs', 'slug' => 'audit.export', 'module' => 'audit'],
        ];

        $permissionModels = [];
        foreach ($permissions as $perm) {
            $permissionModels[$perm['slug']] = Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        $allPermissionSlugs = array_keys($permissionModels);

        $platformOnlyPermissions = [
            'properties.approve',
            'properties.reject',
            'properties.verify',
            'properties.duplicate.review',
            'properties.report.manage',
            'agencies.create',
            'agencies.edit',
            'agencies.delete',
            'agencies.activate',
            'agencies.suspend',
            'agencies.clone',
            'agencies.access_workspace',
            'agencies.verify',
            'agencies.manage',
            'global_leads.view',
            'global_leads.create',
            'global_leads.edit',
            'global_leads.assign',
            'global_leads.transfer',
            'global_leads.export',
            'global_reports.view',
        ];
        $companyOwnerPermissions = array_values(array_diff($allPermissionSlugs, $platformOnlyPermissions));

        // 2. Define Predefined Roles
        $roles = [
            // A. Global Roles
            UserRole::SUPER_ADMIN->value => [
                'name' => 'Super Admin',
                'description' => 'Platform administrator with full global privileges across all companies.',
                'permissions' => $allPermissionSlugs,
            ],
            UserRole::PLATFORM_MANAGER->value => [
                'name' => 'Platform Manager',
                'description' => 'Platform manager overseeing tenant health, listing moderations, and operational reports.',
                'permissions' => [
                    'users.view', 'properties.view', 'properties.submit', 'properties.approve', 'properties.reject',
                    'properties.publish', 'properties.archive', 'properties.verify', 'properties.report.view',
                    'properties.report.manage', 'properties.duplicate.review', 'properties.expiry.manage',
                    'agencies.view', 'agencies.create', 'agencies.edit', 'agencies.activate', 'agencies.suspend',
                    'agencies.clone', 'agencies.access_workspace', 'agencies.verify', 'agencies.manage',
                    'global_leads.view', 'global_leads.create', 'global_leads.edit', 'global_leads.assign',
                    'global_leads.transfer', 'global_leads.export', 'global_reports.view',
                    'reports.view', 'reports.export', 'audit.view',
                ],
            ],
            UserRole::SUPPORT_ADMIN->value => [
                'name' => 'Support Administrator',
                'description' => 'Customer support administrator providing tenant assistance and technical diagnostics.',
                'permissions' => [
                    'users.view', 'properties.view', 'properties.report.view', 'agencies.view', 'audit.view',
                ],
            ],

            // B. Company Roles
            UserRole::COMPANY_OWNER->value => [
                'name' => 'Company Owner',
                'description' => 'Owner of the real estate agency workspace with complete tenant administrative control.',
                'permissions' => $companyOwnerPermissions,
            ],
            UserRole::COMPANY_ADMIN->value => [
                'name' => 'Company Administrator',
                'description' => 'Assists agency owner with staff management, role administration, and day-to-day operations.',
                'permissions' => [
                    'users.view', 'users.create', 'users.edit', 'users.assign', 'users.manage',
                    'roles.view', 'roles.create', 'roles.edit', 'roles.manage',
                    'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.export', 'leads.manage',
                    'properties.view', 'properties.create', 'properties.edit', 'properties.publish', 'properties.export',
                    'deals.view', 'deals.create', 'deals.approve', 'deals.export',
                    'staff.view', 'staff.manage', 'attendance.manage', 'reports.view', 'reports.performance',
                    'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
                    'employees.activate', 'employees.suspend', 'employees.attendance.view',
                    'employees.attendance.manage', 'employees.attendance.correct',
                    'employees.reports.view', 'employees.reports.export',
                    'employees.work_activity.view', 'employees.tasks.assign', 'employees.manage',
                    'settings.view', 'settings.edit', 'settings.manage',
                ],
            ],
            UserRole::GENERAL_MANAGER->value => [
                'name' => 'General Manager',
                'description' => 'High-level operational manager supervising all branch operations, deals, and managers.',
                'permissions' => [
                    'users.view', 'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.export',
                    'properties.view', 'properties.create', 'properties.edit', 'properties.publish', 'properties.export',
                    'deals.view', 'deals.create', 'deals.approve', 'deals.export',
                    'staff.view', 'attendance.manage', 'payroll.view', 'payroll.approve',
                    'employees.view', 'employees.attendance.view', 'employees.attendance.manage',
                    'employees.attendance.correct', 'employees.reports.view', 'employees.reports.export',
                    'employees.work_activity.view', 'employees.tasks.assign',
                    'reports.view', 'reports.financial', 'reports.performance', 'reports.export',
                ],
            ],
            UserRole::SALES_MANAGER->value => [
                'name' => 'Sales Manager',
                'description' => 'Supervises sales teams, allocates leads, reviews property viewings, and approves contracts.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.dispute', 'leads.export',
                    'properties.view', 'properties.create', 'properties.edit', 'properties.publish',
                    'deals.view', 'deals.create', 'deals.approve',
                    'staff.view', 'attendance.manage', 'reports.view', 'reports.performance',
                    'employees.view', 'employees.attendance.view', 'employees.reports.view',
                    'employees.work_activity.view', 'employees.tasks.assign',
                ],
            ],
            UserRole::MANAGER->value => [
                'name' => 'Agency Manager',
                'description' => 'Supervises sales teams, distributes leads, reviews follow-ups and approves deals.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.dispute',
                    'properties.view', 'properties.create', 'properties.edit', 'properties.publish',
                    'deals.view', 'deals.create', 'deals.approve',
                    'staff.view', 'attendance.manage', 'reports.performance',
                ],
            ],
            UserRole::TEAM_LEADER->value => [
                'name' => 'Team Leader',
                'description' => 'Leads a squad of sales agents, tracks daily targets, visits, and pipeline velocity.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit', 'leads.assign',
                    'properties.view', 'properties.create', 'properties.edit',
                    'deals.view', 'deals.create',
                    'attendance.view', 'reports.performance',
                    'employees.view', 'employees.attendance.view', 'employees.work_activity.view', 'employees.tasks.assign',
                ],
            ],
            UserRole::AGENT->value => [
                'name' => 'Sales Agent',
                'description' => 'Works assigned leads, updates pipeline stages, logs visits and submits deals.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit',
                    'properties.view', 'properties.create', 'properties.edit',
                    'deals.view', 'deals.create',
                ],
            ],
            UserRole::SALES_AGENT->value => [
                'name' => 'Sales Agent (Alternate)',
                'description' => 'Works assigned leads, updates pipeline stages, logs visits and submits deals.',
                'permissions' => [
                    'leads.view', 'leads.create', 'leads.edit',
                    'properties.view', 'properties.create', 'properties.edit',
                    'deals.view', 'deals.create',
                ],
            ],
            UserRole::ACCOUNTANT->value => [
                'name' => 'Accountant',
                'description' => 'Financial records, payroll calculation, commissions, expense ledgers and vouchers.',
                'permissions' => [
                    'deals.view', 'payroll.view', 'payroll.create', 'payroll.approve', 'payroll.manage',
                    'attendance.view', 'attendance.manage', 'reports.view', 'reports.financial', 'reports.export',
                ],
            ],
            UserRole::HR_MANAGER->value => [
                'name' => 'HR Manager',
                'description' => 'Manages employee profiles, onboarding, daily attendance, leaves, and salary structures.',
                'permissions' => [
                    'users.view', 'users.create', 'users.edit',
                    'staff.view', 'staff.create', 'staff.edit', 'staff.manage',
                    'attendance.view', 'attendance.manage',
                    'employees.view', 'employees.create', 'employees.edit', 'employees.activate', 'employees.suspend',
                    'employees.attendance.view', 'employees.attendance.manage', 'employees.attendance.correct',
                    'employees.reports.view', 'employees.reports.export', 'employees.work_activity.view', 'employees.manage',
                    'payroll.view', 'payroll.create', 'payroll.manage',
                ],
            ],
            UserRole::MARKETING->value => [
                'name' => 'Marketing Specialist',
                'description' => 'Promotes listings, manages social schedules, and handles marketing templates.',
                'permissions' => [
                    'properties.view', 'properties.create', 'properties.publish', 'reports.performance',
                ],
            ],
            UserRole::MARKETING_MANAGER->value => [
                'name' => 'Marketing Manager',
                'description' => 'Heads digital media campaigns, syndication to public portal, and copy generation.',
                'permissions' => [
                    'properties.view', 'properties.create', 'properties.publish', 'properties.export',
                    'reports.view', 'reports.performance',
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
