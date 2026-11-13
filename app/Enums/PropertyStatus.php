<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case AVAILABLE = 'available';
    case RESERVED = 'reserved';
    case UNDER_NEGOTIATION = 'under_negotiation';
    case BOOKED = 'booked';
    case SOLD = 'sold';
    case RENTED = 'rented';
    case UNAVAILABLE = 'unavailable';
}

