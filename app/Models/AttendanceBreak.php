<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceBreak extends Model
{
    use BelongsToTenant;

    public const TYPES = ['lunch', 'tea', 'personal', 'other'];

    protected $fillable = [
        'company_id',
        'attendance_id',
        'user_id',
        'break_type',
        'started_at',
        'ended_at',
        'duration_minutes',
        'is_excessive',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_minutes' => 'integer',
        'is_excessive' => 'boolean',
    ];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
