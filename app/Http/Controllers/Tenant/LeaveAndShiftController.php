<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AgencyHoliday;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Company;
use App\Models\EmployeeShift;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LeaveAndShiftController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AttendanceService $attendanceService
    ) {
    }

    protected function resolveTenant()
    {
        $user = Auth::user();
        if ($user && ($user->isSuperAdmin() || $user->isPlatformManager())) {
            $inspectId = session('super_admin_inspecting_agency_id');
            $tenant = $inspectId
                ? Company::find($inspectId)
                : ($this->tenantContext->getTenant() ?? Company::where('is_active', true)->first() ?? Company::first());
            abort_unless($tenant, 403, 'No active agency workspace.');
            return $tenant;
        }

        $tenant = $this->tenantContext->getTenant() ?? $user?->company;
        abort_unless($tenant, 403);
        return $tenant;
    }

    protected function canManageHr(): bool
    {
        $u = Auth::user();
        return $u && ($u->isSuperAdmin() || $u->isCompanyOwner() || $u->isCompanyAdmin()
            || $u->hasPermission('employees.attendance.manage')
            || $u->hasPermission('employees.attendance.correct')
            || $u->hasPermission('attendance.manage'));
    }

    public function leavesIndex(): View
    {
        $tenant = $this->resolveTenant();
        $user = Auth::user();
        $isHr = $this->canManageHr();

        $requests = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->when(! $isHr, fn ($q) => $q->where('user_id', $user->id))
            ->with(['user', 'approver'])
            ->latest()
            ->paginate(20);

        $balances = LeaveBalance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->where('year', now()->year)
            ->get();

        return view('tenant.attendance.leaves', compact('tenant', 'requests', 'balances', 'isHr'));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        $user = Auth::user();

        $validated = $request->validate([
            'leave_type' => 'required|in:annual,sick,casual,emergency,unpaid,other',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $path = null;
        if ($request->hasFile('attachment')) {
            $dir = public_path('uploads/leave_docs');
            if (! file_exists($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file = $request->file('attachment');
            $filename = 'leave_' . $tenant->id . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $path = '/uploads/leave_docs/' . $filename;
        }

        $days = Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) + 1;

        LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'user_id' => $user->id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $days,
            'reason' => $validated['reason'],
            'attachment_path' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Leave request submitted for approval.');
    }

    public function actionLeave(Request $request, int $id): RedirectResponse
    {
        abort_unless($this->canManageHr(), 403, 'Unauthorized to approve or reject leaves.');
        $tenant = $this->resolveTenant();

        $leave = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($leave, $validated, $tenant) {
            $leave->update([
                'status' => $validated['decision'],
                'approved_by_user_id' => Auth::id(),
                'rejection_reason' => $validated['rejection_reason'] ?? null,
                'actioned_at' => now(),
            ]);

            if ($validated['decision'] === 'approved') {
                $balance = LeaveBalance::withoutGlobalScopes()->firstOrCreate(
                    [
                        'company_id' => $tenant->id,
                        'user_id' => $leave->user_id,
                        'year' => $leave->start_date->year,
                        'leave_type' => $leave->leave_type,
                    ],
                    ['allocated_days' => 14, 'used_days' => 0]
                );
                $balance->increment('used_days', $leave->total_days);

                // Reflect approved leave on attendance dates so employee is never marked absent
                $cursor = $leave->start_date->copy();
                while ($cursor->lte($leave->end_date)) {
                    Attendance::withoutGlobalScopes()->updateOrCreate(
                        [
                            'company_id' => $tenant->id,
                            'user_id' => $leave->user_id,
                            'date' => $cursor->toDateString(),
                        ],
                        [
                            'status' => 'on_leave',
                            'live_status' => 'on_leave',
                            'notes' => "Approved {$leave->leave_type} leave",
                        ]
                    );
                    $cursor->addDay();
                }

                $this->attendanceService->notifyOnce(
                    $tenant->id,
                    $leave->user_id,
                    $leave->user_id,
                    'leave_approved',
                    'Leave Approved',
                    "Your {$leave->leave_type} leave ({$leave->start_date->toDateString()} to {$leave->end_date->toDateString()}) was approved.",
                    $leave->start_date->toDateString()
                );
            }
        });

        return back()->with('success', 'Leave request ' . $validated['decision'] . '.');
    }

    public function correctionsIndex(): View
    {
        $tenant = $this->resolveTenant();
        $user = Auth::user();
        $isHr = $this->canManageHr();

        $corrections = AttendanceCorrection::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->when(! $isHr, fn ($q) => $q->where('user_id', $user->id))
            ->with(['user', 'reviewer', 'attendance'])
            ->latest()
            ->paginate(20);

        return view('tenant.attendance.corrections', compact('tenant', 'corrections', 'isHr'));
    }

    public function storeCorrection(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        $user = Auth::user();

        $validated = $request->validate([
            'date' => 'required|date',
            'requested_check_in' => 'nullable|date_format:H:i',
            'requested_check_out' => 'nullable|date_format:H:i',
            'reason' => 'required|string|max:1000',
        ]);

        $shift = $this->attendanceService->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';

        $attendance = Attendance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->whereDate('date', $validated['date'])
            ->first();

        $reqInAt = ! empty($validated['requested_check_in'])
            ? Carbon::parse($validated['date'] . ' ' . $validated['requested_check_in'], $tz)->utc()
            : null;
        $reqOutAt = ! empty($validated['requested_check_out'])
            ? Carbon::parse($validated['date'] . ' ' . $validated['requested_check_out'], $tz)->utc()
            : null;

        AttendanceCorrection::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'attendance_id' => $attendance?->id,
            'user_id' => $user->id,
            'date' => $validated['date'],
            'original_check_in_at' => $attendance?->check_in_at,
            'requested_check_in_at' => $reqInAt,
            'original_check_out_at' => $attendance?->check_out_at,
            'requested_check_out_at' => $reqOutAt,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Attendance correction request submitted for approval.');
    }

    public function actionCorrection(Request $request, int $id): RedirectResponse
    {
        abort_unless($this->canManageHr(), 403, 'Unauthorized to approve attendance corrections.');
        $tenant = $this->resolveTenant();

        $correction = AttendanceCorrection::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'review_notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($correction, $validated, $tenant) {
            $correction->update([
                'status' => $validated['decision'],
                'reviewed_by_user_id' => Auth::id(),
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            if ($validated['decision'] === 'approved') {
                $att = $correction->attendance ?: Attendance::withoutGlobalScopes()->firstOrCreate(
                    [
                        'company_id' => $tenant->id,
                        'user_id' => $correction->user_id,
                        'date' => $correction->date->toDateString(),
                    ],
                    ['status' => 'present', 'check_in_method' => 'corrected']
                );

                $oldValues = [
                    'check_in_at' => $att->check_in_at?->toIso8601String(),
                    'check_out_at' => $att->check_out_at?->toIso8601String(),
                ];

                $newIn = $correction->requested_check_in_at ?? $att->check_in_at;
                $newOut = $correction->requested_check_out_at ?? $att->check_out_at;
                $netMins = ($newIn && $newOut)
                    ? max(0, (int) $newIn->diffInMinutes($newOut) - (int) $att->total_break_minutes)
                    : (int) $att->net_working_minutes;

                $att->update([
                    'check_in_at' => $newIn,
                    'check_in' => $newIn ? $newIn->format('H:i:s') : $att->check_in,
                    'check_out_at' => $newOut,
                    'check_out' => $newOut ? $newOut->format('H:i:s') : $att->check_out,
                    'net_working_minutes' => $netMins,
                    'total_hours' => round($netMins / 60, 2),
                    'is_incomplete' => false,
                    'live_status' => $newOut ? 'checked_out' : $att->live_status,
                    'corrected_by_user_id' => Auth::id(),
                    'corrected_at' => now(),
                ]);

                AuditLogger::log(
                    event: 'attendance_corrected',
                    auditableType: Attendance::class,
                    auditableId: $att->id,
                    oldValues: $oldValues,
                    newValues: [
                        'check_in_at' => $newIn?->toIso8601String(),
                        'check_out_at' => $newOut?->toIso8601String(),
                        'reason' => $correction->reason,
                    ],
                    description: "Attendance #{$att->id} corrected via approved request #{$correction->id}."
                );
            }
        });

        return back()->with('success', 'Correction request ' . $validated['decision'] . '.');
    }

    public function shiftsIndex(): View
    {
        abort_unless($this->canManageHr(), 403);
        $tenant = $this->resolveTenant();

        $shifts = EmployeeShift::where('company_id', $tenant->id)->orderByDesc('is_default')->orderBy('name')->get();
        $holidays = AgencyHoliday::where('company_id', $tenant->id)->orderBy('holiday_date')->get();

        return view('tenant.attendance.shifts', compact('tenant', 'shifts', 'holidays'));
    }

    public function storeShift(Request $request): RedirectResponse
    {
        abort_unless($this->canManageHr(), 403);
        $tenant = $this->resolveTenant();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'grace_period_minutes' => 'required|integer|min:0|max:180',
            'half_day_threshold_minutes' => 'required|integer|min:60|max:720',
            'max_break_minutes' => 'required|integer|min:0|max:240',
            'idle_threshold_minutes' => 'required|integer|min:1|max:180',
            'timezone' => 'required|timezone',
            'working_days' => 'nullable|array',
            'department' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
        ]);

        if ($request->boolean('is_default')) {
            EmployeeShift::where('company_id', $tenant->id)->update(['is_default' => false]);
        }

        EmployeeShift::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'name' => $validated['name'],
            'start_time' => $validated['start_time'] . ':00',
            'end_time' => $validated['end_time'] . ':00',
            'grace_period_minutes' => $validated['grace_period_minutes'],
            'half_day_threshold_minutes' => $validated['half_day_threshold_minutes'],
            'max_break_minutes' => $validated['max_break_minutes'],
            'idle_threshold_minutes' => $validated['idle_threshold_minutes'],
            'is_overnight' => $request->boolean('is_overnight'),
            'is_default' => $request->boolean('is_default'),
            'allow_wfh' => $request->boolean('allow_wfh'),
            'timezone' => $validated['timezone'],
            'working_days' => $validated['working_days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            'department' => $validated['department'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Shift & working calendar saved.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        abort_unless($this->canManageHr(), 403);
        $tenant = $this->resolveTenant();

        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'holiday_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        AgencyHoliday::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $tenant->id, 'holiday_date' => $validated['holiday_date']],
            ['title' => $validated['title'], 'notes' => $validated['notes'] ?? null]
        );

        return back()->with('success', 'Holiday saved to agency calendar.');
    }
}
