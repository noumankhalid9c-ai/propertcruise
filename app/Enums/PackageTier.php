<?php

namespace App\Enums;

enum PackageTier: string
{
    case BASIC = 'basic';
    case PREMIUM = 'premium';
    case GOLD = 'gold';
    case CUSTOM = 'custom';
}

