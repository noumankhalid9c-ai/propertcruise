<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'present',
        'late',
        'half_day',
        'absent',
        'on_leave',
        'holiday',
        'weekly_off',
        'work_from_home',
        'on_break',
        'checked_out',
    ];

    public const LIVE_STATUSES = [
        'not_checked_in',
        'present',
        'working',
        'on_break',
        'idle',
        'checked_out',
        'absent',
        'on_leave',
        'incomplete',
    ];

    protected $fillable = [
        'company_id',
        'user_id',
        'shift_id',
        'date',
        'check_in',
        'check_in_at',
        'check_out',
        'check_out_at',
        'check_in_method',
        'total_hours',
        'total_break_minutes',
        'net_working_minutes',
        'late_minutes',
        'early_checkout_minutes',
        'overtime_minutes',
        'status',
        'is_incomplete',
        'is_work_from_home',
        'live_status',
        'last_heartbeat_at',
        'notes',
        'corrected_by_user_id',
        'corrected_at',
        'ip_address',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'corrected_at' => 'datetime',
        'total_hours' => 'decimal:2',
        'total_break_minutes' => 'integer',
        'net_working_minutes' => 'integer',
        'late_minutes' => 'integer',
        'early_checkout_minutes' => 'integer',
        'overtime_minutes' => 'integer',
        'is_incomplete' => 'boolean',
        'is_work_from_home' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(EmployeeShift::class, 'shift_id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    public function activeBreak()
    {
        return $this->breaks()->whereNull('ended_at')->latest('started_at')->first();
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }
}

