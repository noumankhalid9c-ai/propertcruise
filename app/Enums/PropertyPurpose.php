<?php

namespace App\Enums;

enum PropertyPurpose: string
{
    case FOR_SALE = 'for_sale';
    case FOR_RENT = 'for_rent';
    case NEW_PROJECT = 'new_project';
    case INVESTMENT = 'investment';
}

