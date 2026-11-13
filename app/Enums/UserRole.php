<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case COMPANY_OWNER = 'company_owner';
    case MANAGER = 'manager';
    case AGENT = 'agent';
    case ACCOUNTANT = 'accountant';
    case MARKETING = 'marketing';
    case B2C_USER = 'b2c_user';

    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::COMPANY_OWNER => 'Company Owner / Admin',
            self::MANAGER => 'Agency Manager',
            self::AGENT => 'Real Estate Agent',
            self::ACCOUNTANT => 'Accountant & HR',
            self::MARKETING => 'Marketing Specialist',
            self::B2C_USER => 'Public Client / Buyer / Seller',
        };
    }

    public function isTenantStaff(): bool
    {
        return in_array($this, [
            self::COMPANY_OWNER,
            self::MANAGER,
            self::AGENT,
            self::ACCOUNTANT,
            self::MARKETING,
        ]);
    }
}

