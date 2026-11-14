<?php

namespace App\Enums;

enum UserRole: string
{
    // Global Roles
    case SUPER_ADMIN = 'super_admin';
    case PLATFORM_MANAGER = 'platform_manager';
    case SUPPORT_ADMIN = 'support_admin';

    // Company Predefined Roles
    case COMPANY_OWNER = 'company_owner';
    case COMPANY_ADMIN = 'company_admin';
    case GENERAL_MANAGER = 'general_manager';
    case MANAGER = 'manager';
    case SALES_MANAGER = 'sales_manager';
    case TEAM_LEADER = 'team_leader';
    case AGENT = 'agent';
    case SALES_AGENT = 'sales_agent';
    case ACCOUNTANT = 'accountant';
    case HR_MANAGER = 'hr_manager';
    case MARKETING = 'marketing';
    case MARKETING_MANAGER = 'marketing_manager';

    // Public / Client Role
    case B2C_USER = 'b2c_user';

    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::PLATFORM_MANAGER => 'Platform Manager',
            self::SUPPORT_ADMIN => 'Support Administrator',
            self::COMPANY_OWNER => 'Company Owner',
            self::COMPANY_ADMIN => 'Company Administrator',
            self::GENERAL_MANAGER => 'General Manager',
            self::MANAGER => 'Agency Manager',
            self::SALES_MANAGER => 'Sales Manager',
            self::TEAM_LEADER => 'Team Leader',
            self::AGENT, self::SALES_AGENT => 'Sales Agent',
            self::ACCOUNTANT => 'Accountant',
            self::HR_MANAGER => 'HR Manager',
            self::MARKETING, self::MARKETING_MANAGER => 'Marketing Manager',
            self::B2C_USER => 'Public Client / Buyer / Seller',
        };
    }

    public function isGlobal(): bool
    {
        return in_array($this, [
            self::SUPER_ADMIN,
            self::PLATFORM_MANAGER,
            self::SUPPORT_ADMIN,
        ]);
    }

    public function isTenantStaff(): bool
    {
        return in_array($this, [
            self::COMPANY_OWNER,
            self::COMPANY_ADMIN,
            self::GENERAL_MANAGER,
            self::MANAGER,
            self::SALES_MANAGER,
            self::TEAM_LEADER,
            self::AGENT,
            self::SALES_AGENT,
            self::ACCOUNTANT,
            self::HR_MANAGER,
            self::MARKETING,
            self::MARKETING_MANAGER,
        ]);
    }

    public static function globalRoles(): array
    {
        return [
            self::SUPER_ADMIN->value,
            self::PLATFORM_MANAGER->value,
            self::SUPPORT_ADMIN->value,
        ];
    }

    public static function companyRoles(): array
    {
        return [
            self::COMPANY_OWNER->value,
            self::COMPANY_ADMIN->value,
            self::GENERAL_MANAGER->value,
            self::SALES_MANAGER->value,
            self::TEAM_LEADER->value,
            self::AGENT->value,
            self::ACCOUNTANT->value,
            self::HR_MANAGER->value,
            self::MARKETING_MANAGER->value,
        ];
    }
}

