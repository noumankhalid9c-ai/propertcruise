<?php

namespace App\Services\Operations;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    /**
     * Standard Annual Entitlements in Pakistan Real Estate Agencies.
     */
    public const QUOTAS = [
        'annual' => 14,
        'sick' => 10,
        'casual' => 10,
        'unpaid' => 30,
    ];

    /**
     * Submit a leave application.
     */
    public function applyLeave(User $user, array $data): LeaveRequest
    {
        $startDate = Carbon::parse($data['start_date'])->toDateString();
        $endDate = Carbon::parse($data['end_date'])->toDateString();

        if (Carbon::parse($endDate)->lessThan(Carbon::parse($startDate))) {
            throw ValidationException::withMessages([
                'end_date' => ['End date cannot be earlier than start date.'],
            ]);
        }

        $totalDays = (int)(Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $leave = LeaveRequest::create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'leave_type' => $data['leave_type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        AuditLogger::log(
            event: 'leave_applied',
            auditableType: LeaveRequest::class,
            auditableId: $leave->id,
            description: "User {$user->name} applied for {$totalDays} days {$leave->leave_type} leave."
        );

        return $leave;
    }

    /**
     * Approve leave request and mark attendance records.
     */
    public function approveLeave(LeaveRequest $leave, User $approver): LeaveRequest
    {
        $leave->update([
            'status' => 'approved',
            'approved_by_user_id' => $approver->id,
            'actioned_at' => now(),
        ]);

        // Auto-mark attendance dates as on_leave
        $start = Carbon::parse($leave->start_date);
        $end = Carbon::parse($leave->end_date);
        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $date) {
            $dStr = $date->toDateString();
            $existing = Attendance::where('company_id', $leave->company_id)
                ->where('user_id', $leave->user_id)
                ->whereDate('date', $dStr)
                ->first();

            if ($existing) {
                $existing->update([
                    'status' => 'on_leave',
                    'notes' => "Approved {$leave->leave_type} leave (Ref #{$leave->id})",
                ]);
            } else {
                Attendance::create([
                    'company_id' => $leave->company_id,
                    'user_id' => $leave->user_id,
                    'date' => $dStr,
                    'status' => 'on_leave',
                    'notes' => "Approved {$leave->leave_type} leave (Ref #{$leave->id})",
                ]);
            }
        }

        AuditLogger::log(
            event: 'leave_approved',
            auditableType: LeaveRequest::class,
            auditableId: $leave->id,
            description: "Leave ID {$leave->id} approved by {$approver->name}."
        );

        return $leave;
    }

    /**
     * Reject leave request with mandatory reason.
     */
    public function rejectLeave(LeaveRequest $leave, User $approver, string $reason): LeaveRequest
    {
        if (empty(trim($reason))) {
            throw ValidationException::withMessages([
                'rejection_reason' => ['A valid reason is required when rejecting a leave request.'],
            ]);
        }

        $leave->update([
            'status' => 'rejected',
            'approved_by_user_id' => $approver->id,
            'rejection_reason' => $reason,
            'actioned_at' => now(),
        ]);

        AuditLogger::log(
            event: 'leave_rejected',
            auditableType: LeaveRequest::class,
            auditableId: $leave->id,
            description: "Leave ID {$leave->id} rejected by {$approver->name}. Reason: {$reason}"
        );

        return $leave;
    }

    /**
     * Calculate leave balance for an employee.
     */
    public function getLeaveBalance(User $user, ?int $year = null): array
    {
        $year = $year ?: (int)now()->year;
        $startOfYear = "{$year}-01-01";
        $endOfYear = "{$year}-12-31";

        $approvedLeaves = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereBetween('start_date', [$startOfYear, $endOfYear])
            ->get();

        $balances = [];
        foreach (self::QUOTAS as $type => $totalEntitled) {
            $used = (int)$approvedLeaves->where('leave_type', $type)->sum('total_days');
            $balances[$type] = [
                'entitled' => $totalEntitled,
                'used' => $used,
                'remaining' => max(0, $totalEntitled - $used),
            ];
        }

        return [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'year' => $year,
            'balances' => $balances,
        ];
    }

    /**
     * List company leave requests.
     */
    public function getCompanyLeaveRequests(Company $company, ?string $status = null, ?int $userId = null)
    {
        $query = LeaveRequest::where('company_id', $company->id)
            ->with(['user:id,name,email,designation', 'approver:id,name']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->latest()->get();
    }
}
