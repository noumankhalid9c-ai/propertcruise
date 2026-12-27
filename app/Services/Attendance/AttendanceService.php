<?php

namespace App\Services\Attendance;

use App\Enums\UserType;
use App\Models\AgencyHoliday;
use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\AttendanceNotification;
use App\Models\EmployeeActivityLog;
use App\Models\EmployeeShift;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function resolveShiftForUser(User $user): EmployeeShift
    {
        if ($user->shift_id && $user->shift) {
            return $user->shift;
        }

        $companyId = (int) $user->company_id;

        $match = EmployeeShift::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($user) {
                if ($user->department) {
                    $q->where('department', $user->department);
                }
                if ($user->branch) {
                    $q->orWhere('branch', $user->branch);
                }
                $q->orWhere('is_default', true);
            })
            ->orderByDesc('is_default')
            ->first();

        if ($match) {
            return $match;
        }

        return EmployeeShift::withoutGlobalScopes()->create([
            'company_id' => $companyId,
            'name' => 'Standard Office Shift',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'half_day_threshold_minutes' => 240,
            'max_break_minutes' => 60,
            'idle_threshold_minutes' => 15,
            'is_overnight' => false,
            'is_default' => true,
            'allow_wfh' => false,
            'timezone' => 'Asia/Karachi',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            'is_active' => true,
        ]);
    }

    public function currentWorkdayDate(User $user, ?Carbon $now = null): string
    {
        $shift = $this->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';
        $localNow = ($now ? $now->copy() : now())->setTimezone($tz);

        if ($shift->is_overnight) {
            $endParts = explode(':', $shift->end_time);
            $endHour = (int) ($endParts[0] ?? 6);
            $endMinute = (int) ($endParts[1] ?? 0);
            $cutoff = $localNow->copy()->setTime($endHour, $endMinute, 0);
            // If it's before the overnight shift's end time (plus 2h buffer), it still belongs to yesterday's shift
            if ($localNow->lessThan($cutoff->copy()->addHours(2))) {
                return $localNow->copy()->subDay()->toDateString();
            }
        }

        return $localNow->toDateString();
    }

    public function isHolidayOrOff(User $user, string $workDate): ?string
    {
        $shift = $this->resolveShiftForUser($user);
        $companyId = (int) $user->company_id;

        $onLeave = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $workDate)
            ->whereDate('end_date', '>=', $workDate)
            ->exists();

        if ($onLeave) {
            return 'on_leave';
        }

        $holiday = AgencyHoliday::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('holiday_date', $workDate)
            ->exists();

        if ($holiday) {
            return 'holiday';
        }

        $workingDays = $shift->working_days ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $dayKey = strtolower(Carbon::parse($workDate)->format('D'));
        if (! in_array($dayKey, $workingDays, true)) {
            return 'weekly_off';
        }

        return null;
    }

    public function requiresCheckIn(User $user, ?Carbon $now = null): bool
    {
        if (! $user->company_id || $user->user_type !== UserType::TENANT_STAFF || $user->isCompanyOwner()) {
            return false;
        }

        $now = $now ? $now->copy() : now();
        $workDate = $this->currentWorkdayDate($user, $now);

        $todayRecord = Attendance::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereDate('date', $workDate)
            ->first();

        if ($todayRecord && $todayRecord->check_in_at) {
            return false;
        }

        if ($todayRecord && in_array($todayRecord->status, ['on_leave', 'holiday', 'weekly_off'], true)) {
            return false;
        }

        // Check if on approved leave/holiday/weekly off
        if ($this->isHolidayOrOff($user, $workDate) !== null) {
            return false;
        }

        // 24-hour rule check: if 24+ hours passed since last valid check-in and no valid record exists for current workday
        $lastValid = Attendance::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereNotNull('check_in_at')
            ->latest('check_in_at')
            ->first();

        if (! $lastValid) {
            return true;
        }

        if ($lastValid->check_in_at->diffInHours($now) >= 24) {
            return true;
        }

        // Even if < 24h (e.g. checked in yesterday at 10 AM, now next workday 9 AM),
        // a new scheduled workday with no attendance record requires check-in
        return true;
    }

    public function checkIn(User $user, bool $isWfh = false, ?string $ip = null, ?Carbon $now = null): Attendance
    {
        $now = $now ? $now->copy() : now();
        $shift = $this->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';
        $localNow = $now->copy()->setTimezone($tz);
        $workDate = $this->currentWorkdayDate($user, $now);

        return DB::transaction(function () use ($user, $shift, $tz, $localNow, $now, $workDate, $isWfh, $ip) {
            $existing = Attendance::withoutGlobalScopes()
                ->where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->whereDate('date', $workDate)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->check_in_at) {
                return $existing;
            }

            $shiftStart = Carbon::parse($workDate . ' ' . $shift->start_time, $tz);
            $graceDeadline = $shiftStart->copy()->addMinutes((int) $shift->grace_period_minutes);

            $lateMinutes = $localNow->greaterThan($graceDeadline)
                ? (int) $shiftStart->diffInMinutes($localNow)
                : 0;

            $status = $lateMinutes > 0 ? 'late' : 'present';
            if ($isWfh && $shift->allow_wfh) {
                $status = 'work_from_home';
            }

            $attendance = Attendance::withoutGlobalScopes()->updateOrCreate(
                [
                    'company_id' => $user->company_id,
                    'user_id' => $user->id,
                    'date' => $workDate,
                ],
                [
                    'shift_id' => $shift->id,
                    'check_in' => $localNow->format('H:i:s'),
                    'check_in_at' => $now,
                    'check_in_method' => 'web',
                    'late_minutes' => $lateMinutes,
                    'status' => $status,
                    'is_work_from_home' => $isWfh && $shift->allow_wfh,
                    'is_incomplete' => false,
                    'live_status' => 'working',
                    'last_heartbeat_at' => $now,
                    'ip_address' => $ip,
                ]
            );

            $user->update(['last_activity_at' => $now]);

            EmployeeActivityLog::withoutGlobalScopes()->create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'activity_type' => 'attendance_check_in',
                'related_type' => Attendance::class,
                'related_id' => $attendance->id,
                'description' => 'Attendance marked (' . strtoupper(str_replace('_', ' ', $status)) . ') at ' . $localNow->format('h:i A'),
                'source' => 'attendance',
                'occurred_at' => $now,
            ]);

            $this->notifyOnce(
                companyId: (int) $user->company_id,
                subjectUserId: $user->id,
                recipientUserId: $user->id,
                type: $lateMinutes > 0 ? 'late_arrival' : 'check_in_success',
                title: $lateMinutes > 0 ? 'Late Arrival Recorded' : 'Attendance Marked',
                message: $lateMinutes > 0
                    ? "Checked in at {$localNow->format('h:i A')} ({$lateMinutes} mins late)."
                    : "Checked in successfully at {$localNow->format('h:i A')}.",
                forDate: $workDate
            );

            return $attendance->fresh();
        });
    }

    public function startBreak(User $user, string $breakType = 'personal', ?string $notes = null, ?Carbon $now = null): AttendanceBreak
    {
        $now = $now ? $now->copy() : now();
        $workDate = $this->currentWorkdayDate($user, $now);

        return DB::transaction(function () use ($user, $workDate, $breakType, $notes, $now) {
            $attendance = Attendance::withoutGlobalScopes()
                ->where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->whereDate('date', $workDate)
                ->lockForUpdate()
                ->first();

            if (! $attendance || ! $attendance->check_in_at) {
                throw ValidationException::withMessages(['break' => 'You must check in before starting a break.']);
            }
            if ($attendance->check_out_at) {
                throw ValidationException::withMessages(['break' => 'You have already checked out for today.']);
            }

            $activeBreak = AttendanceBreak::withoutGlobalScopes()
                ->where('attendance_id', $attendance->id)
                ->whereNull('ended_at')
                ->first();

            if ($activeBreak) {
                throw ValidationException::withMessages(['break' => 'You already have an active break. End it before starting another.']);
            }

            $break = AttendanceBreak::withoutGlobalScopes()->create([
                'company_id' => $user->company_id,
                'attendance_id' => $attendance->id,
                'user_id' => $user->id,
                'break_type' => in_array($breakType, AttendanceBreak::TYPES, true) ? $breakType : 'personal',
                'started_at' => $now,
                'notes' => $notes,
            ]);

            $attendance->update([
                'live_status' => 'on_break',
                'last_heartbeat_at' => $now,
            ]);

            EmployeeActivityLog::withoutGlobalScopes()->create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'activity_type' => 'break_started',
                'related_type' => AttendanceBreak::class,
                'related_id' => $break->id,
                'description' => ucfirst($break->break_type) . ' break started',
                'source' => 'attendance',
                'occurred_at' => $now,
            ]);

            return $break;
        });
    }

    public function endBreak(User $user, ?Carbon $now = null): AttendanceBreak
    {
        $now = $now ? $now->copy() : now();
        $workDate = $this->currentWorkdayDate($user, $now);

        return DB::transaction(function () use ($user, $workDate, $now) {
            $attendance = Attendance::withoutGlobalScopes()
                ->where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->whereDate('date', $workDate)
                ->lockForUpdate()
                ->first();

            if (! $attendance) {
                throw ValidationException::withMessages(['break' => 'No active attendance record found.']);
            }

            $activeBreak = AttendanceBreak::withoutGlobalScopes()
                ->where('attendance_id', $attendance->id)
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if (! $activeBreak) {
                throw ValidationException::withMessages(['break' => 'No active break to end.']);
            }

            $duration = max(1, (int) $activeBreak->started_at->diffInMinutes($now));
            $shift = $this->resolveShiftForUser($user);
            $totalBreakMinutes = (int) $attendance->breaks()->whereNotNull('ended_at')->sum('duration_minutes') + $duration;
            $isExcessive = $totalBreakMinutes > (int) $shift->max_break_minutes;

            $activeBreak->update([
                'ended_at' => $now,
                'duration_minutes' => $duration,
                'is_excessive' => $isExcessive,
            ]);

            $attendance->update([
                'total_break_minutes' => $totalBreakMinutes,
                'live_status' => 'working',
                'last_heartbeat_at' => $now,
            ]);

            EmployeeActivityLog::withoutGlobalScopes()->create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'activity_type' => 'break_ended',
                'related_type' => AttendanceBreak::class,
                'related_id' => $activeBreak->id,
                'description' => ucfirst($activeBreak->break_type) . " break ended ({$duration}m)",
                'source' => 'attendance',
                'occurred_at' => $now,
            ]);

            return $activeBreak->fresh();
        });
    }

    public function checkOut(User $user, bool $confirmCloseBreak = false, ?Carbon $now = null): Attendance
    {
        $now = $now ? $now->copy() : now();
        $shift = $this->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';
        $localNow = $now->copy()->setTimezone($tz);
        $workDate = $this->currentWorkdayDate($user, $now);

        return DB::transaction(function () use ($user, $shift, $tz, $localNow, $now, $workDate, $confirmCloseBreak) {
            $attendance = Attendance::withoutGlobalScopes()
                ->where('company_id', $user->company_id)
                ->where('user_id', $user->id)
                ->whereDate('date', $workDate)
                ->lockForUpdate()
                ->first();

            if (! $attendance || ! $attendance->check_in_at) {
                throw ValidationException::withMessages(['checkout' => 'You must check in before checking out.']);
            }
            if ($attendance->check_out_at) {
                return $attendance;
            }

            $activeBreak = AttendanceBreak::withoutGlobalScopes()
                ->where('attendance_id', $attendance->id)
                ->whereNull('ended_at')
                ->first();

            if ($activeBreak) {
                if (! $confirmCloseBreak) {
                    throw ValidationException::withMessages([
                        'checkout' => 'You are currently on a break. Please end your break or confirm checkout to close it automatically.',
                    ]);
                }
                $breakDur = max(1, (int) $activeBreak->started_at->diffInMinutes($now));
                $activeBreak->update([
                    'ended_at' => $now,
                    'duration_minutes' => $breakDur,
                ]);
            }

            $totalBreakMinutes = (int) AttendanceBreak::withoutGlobalScopes()
                ->where('attendance_id', $attendance->id)
                ->sum('duration_minutes');

            $grossMinutes = max(0, (int) $attendance->check_in_at->diffInMinutes($now));
            $netMinutes = max(0, $grossMinutes - $totalBreakMinutes);

            $shiftEnd = Carbon::parse($workDate . ' ' . $shift->end_time, $tz);
            if ($shift->is_overnight) {
                $shiftEnd->addDay();
            }

            $earlyMinutes = $localNow->lessThan($shiftEnd) ? (int) $localNow->diffInMinutes($shiftEnd) : 0;
            $overtimeMinutes = $localNow->greaterThan($shiftEnd) ? (int) $shiftEnd->diffInMinutes($localNow) : 0;

            $status = $attendance->status;
            if ($netMinutes < (int) $shift->half_day_threshold_minutes && ! in_array($status, ['on_leave', 'holiday', 'weekly_off'], true)) {
                $status = 'half_day';
            }

            $attendance->update([
                'check_out' => $localNow->format('H:i:s'),
                'check_out_at' => $now,
                'total_break_minutes' => $totalBreakMinutes,
                'net_working_minutes' => $netMinutes,
                'total_hours' => round($netMinutes / 60, 2),
                'early_checkout_minutes' => $earlyMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'status' => $status,
                'is_incomplete' => false,
                'live_status' => 'checked_out',
                'last_heartbeat_at' => $now,
            ]);

            EmployeeActivityLog::withoutGlobalScopes()->create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'activity_type' => 'attendance_check_out',
                'related_type' => Attendance::class,
                'related_id' => $attendance->id,
                'description' => 'Attendance checkout at ' . $localNow->format('h:i A') . ' (Net: ' . floor($netMinutes / 60) . 'h ' . ($netMinutes % 60) . 'm)',
                'source' => 'attendance',
                'occurred_at' => $now,
            ]);

            return $attendance->fresh();
        });
    }

    public function recordHeartbeat(User $user, ?Carbon $now = null): void
    {
        if (! $user->company_id) {
            return;
        }
        $now = $now ? $now->copy() : now();
        $user->update(['last_activity_at' => $now]);

        $workDate = $this->currentWorkdayDate($user, $now);
        $attendance = Attendance::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereDate('date', $workDate)
            ->first();

        if ($attendance && $attendance->check_in_at && ! $attendance->check_out_at) {
            $onBreak = $attendance->breaks()->whereNull('ended_at')->exists();
            $attendance->update([
                'last_heartbeat_at' => $now,
                'live_status' => $onBreak ? 'on_break' : 'working',
            ]);
        }
    }

    public function computeLiveStatus(User $user, ?Attendance $attendance, ?EmployeeShift $shift = null, ?Carbon $now = null): string
    {
        $now = $now ? $now->copy() : now();
        $shift = $shift ?? $this->resolveShiftForUser($user);

        if ($attendance && $attendance->status === 'on_leave') {
            return 'on_leave';
        }
        if ($attendance && $attendance->status === 'absent') {
            return 'absent';
        }
        if (! $attendance || ! $attendance->check_in_at) {
            return 'not_checked_in';
        }
        if ($attendance->is_incomplete) {
            return 'incomplete';
        }
        if ($attendance->check_out_at) {
            return 'checked_out';
        }
        if ($attendance->breaks->whereNull('ended_at')->isNotEmpty()) {
            return 'on_break';
        }

        $lastActivity = $attendance->last_heartbeat_at ?? $user->last_activity_at ?? $attendance->check_in_at;
        $idleThreshold = max(1, (int) ($shift->idle_threshold_minutes ?? 15));

        if ($lastActivity && $lastActivity->diffInMinutes($now) >= $idleThreshold) {
            return 'idle';
        }

        return 'working';
    }

    public function notifyOnce(
        int $companyId,
        ?int $subjectUserId,
        int $recipientUserId,
        string $type,
        string $title,
        string $message,
        string $forDate
    ): void {
        AttendanceNotification::withoutGlobalScopes()->firstOrCreate(
            [
                'company_id' => $companyId,
                'recipient_user_id' => $recipientUserId,
                'user_id' => $subjectUserId,
                'type' => $type,
                'for_date' => $forDate,
            ],
            [
                'title' => $title,
                'message' => $message,
            ]
        );
    }
}
