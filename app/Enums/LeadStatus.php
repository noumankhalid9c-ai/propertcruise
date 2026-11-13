<?php

namespace App\Enums;

enum LeadStatus: string
{
    case NEW = 'new';
    case ASSIGNED = 'assigned';
    case CONTACT_ATTEMPTED = 'contact_attempted';
    case CONTACTED = 'contacted';
    case INTERESTED = 'interested';
    case FOLLOW_UP_REQUIRED = 'follow_up_required';
    case MEETING_SCHEDULED = 'meeting_scheduled';
    case SITE_VISIT = 'site_visit';
    case NEGOTIATION = 'negotiation';
    case BOOKING = 'booking';
    case CLOSED_WON = 'closed_won';
    case LOST = 'lost';
    case NOT_INTERESTED = 'not_interested';
}

