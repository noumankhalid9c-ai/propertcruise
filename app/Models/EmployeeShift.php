<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeShift extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'name',
        'start_time',
        'end_time',
        'grace_period_minutes',
        'half_day_threshold_minutes',
        'max_break_minutes',
        'idle_threshold_minutes',
        'is_overnight',
        'is_default',
        'allow_wfh',
        'timezone',
        'working_days',
        'department',
        'branch',
        'is_active',
    ];

    protected $casts = [
        'working_days' => 'array',
        'is_overnight' => 'boolean',
        'is_default' => 'boolean',
        'allow_wfh' => 'boolean',
        'is_active' => 'boolean',
        'grace_period_minutes' => 'integer',
        'half_day_threshold_minutes' => 'integer',
        'max_break_minutes' => 'integer',
        'idle_threshold_minutes' => 'integer',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'shift_id');
    }
}
