<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AgencyHoliday extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'title',
        'holiday_date',
        'is_recurring',
        'notes',
    ];

    protected $casts = [
        'holiday_date' => 'date',
        'is_recurring' => 'boolean',
    ];
}
