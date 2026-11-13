<?php

namespace App\Enums;

enum UserType: string
{
    case PLATFORM = 'platform';
    case TENANT_STAFF = 'tenant_staff';
    case PUBLIC_USER = 'public_user';
}

