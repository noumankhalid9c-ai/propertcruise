<?php

namespace App\Services\Operations;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Employee Daily Check-in.
     */
    public function checkIn(User $user, ?string $notes = null, ?string $ipAddress = null): Attendance
    {
        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        $existing = Attendance::where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing && $existing->check_in) {
            throw ValidationException::withMessages([
                'attendance' => ['User has already checked in for today.'],
            ]);
        }

        // Standard office start time in Lahore: 09:30 AM. After 09:45 AM is marked 'late'
        $expectedStart = Carbon::parse("{$today} 09:45:00");
        $status = now()->greaterThan($expectedStart) ? 'late' : 'present';

        if ($existing) {
            $existing->update([
                'check_in' => $currentTime,
                'status' => $status,
                'notes' => $notes,
                'ip_address' => $ipAddress,
            ]);
            $attendance = $existing;
        } else {
            $attendance = Attendance::create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'date' => $today,
                'check_in' => $currentTime,
                'status' => $status,
                'notes' => $notes,
                'ip_address' => $ipAddress,
            ]);
        }

        AuditLogger::log(
            event: 'attendance_check_in',
            auditableType: Attendance::class,
            auditableId: $attendance->id,
            description: "User {$user->name} checked in at {$currentTime} (Status: {$status})."
        );

        return $attendance;
    }

    /**
     * Employee Daily Check-out.
     */
    public function checkOut(User $user, ?string $notes = null): Attendance
    {
        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        $attendance = Attendance::where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance || !$attendance->check_in) {
            throw ValidationException::withMessages([
                'attendance' => ['Cannot check out before checking in.'],
            ]);
        }

        $checkInTime = Carbon::parse("{$today} {$attendance->check_in}");
        $checkOutTime = Carbon::parse("{$today} {$currentTime}");
        $hours = round($checkInTime->diffInMinutes($checkOutTime) / 60, 2);

        $status = $attendance->status;
        if ($hours < 4.5 && $status !== 'late') {
            $status = 'half_day';
        }

        $attendance->update([
            'check_out' => $currentTime,
            'total_hours' => $hours,
            'status' => $status,
            'notes' => $notes ? ($attendance->notes ? "{$attendance->notes} | {$notes}" : $notes) : $attendance->notes,
        ]);

        AuditLogger::log(
            event: 'attendance_check_out',
            auditableType: Attendance::class,
            auditableId: $attendance->id,
            description: "User {$user->name} checked out at {$currentTime} ({$hours} hrs)."
        );

        return $attendance;
    }

    /**
     * Administrative manual attendance correction.
     */
    public function correctAttendance(Attendance $attendance, array $data, User $admin): Attendance
    {
        $dateStr = Carbon::parse($attendance->date)->toDateString();
        $checkIn = $data['check_in'] ?? $attendance->check_in;
        $checkOut = $data['check_out'] ?? $attendance->check_out;
        $hours = 0.0;

        if ($checkIn && $checkOut) {
            $t1 = Carbon::parse("{$dateStr} {$checkIn}");
            $t2 = Carbon::parse("{$dateStr} {$checkOut}");
            $hours = round($t1->diffInMinutes($t2) / 60, 2);
        }

        $attendance->update([
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'total_hours' => $hours,
            'status' => $data['status'] ?? $attendance->status,
            'notes' => ($attendance->notes ? "{$attendance->notes} | " : '') . "Corrected by {$admin->name}: " . ($data['reason'] ?? 'Manual correction'),
        ]);

        AuditLogger::log(
            event: 'attendance_corrected',
            auditableType: Attendance::class,
            auditableId: $attendance->id,
            description: "Attendance ID {$attendance->id} corrected by {$admin->name}."
        );

        return $attendance;
    }

    /**
     * Get attendance report for a company by date or month.
     */
    public function getCompanyAttendance(Company $company, ?string $date = null, ?string $month = null, ?int $userId = null): array
    {
        $query = Attendance::where('company_id', $company->id)->with('user:id,name,email,designation,department');

        if ($date) {
            $query->whereDate('date', $date);
        } elseif ($month) {
            $start = "{$month}-01";
            $end = date('Y-m-t', strtotime($start));
            $query->whereBetween('date', [$start, $end]);
        } else {
            $query->whereDate('date', now()->toDateString());
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $records = $query->orderBy('date', 'desc')->get();

        return [
            'company_id' => $company->id,
            'total_records' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'half_day' => $records->where('status', 'half_day')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'on_leave' => $records->where('status', 'on_leave')->count(),
            'records' => $records,
        ];
    }
}
