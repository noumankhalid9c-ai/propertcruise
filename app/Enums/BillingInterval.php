<?php

namespace App\Enums;

enum BillingInterval: string
{
    case MONTHLY = 'monthly';
    case QUARTERLY = 'quarterly';
    case ANNUAL = 'annual';
}

