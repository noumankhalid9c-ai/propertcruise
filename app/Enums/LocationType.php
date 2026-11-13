<?php

namespace App\Enums;

enum LocationType: string
{
    case COUNTRY = 'country';
    case PROVINCE = 'province';
    case CITY = 'city';
    case AREA = 'area';
    case SOCIETY = 'society';
    case PHASE = 'phase';
    case BLOCK = 'block';
    case SECTOR = 'sector';
}

