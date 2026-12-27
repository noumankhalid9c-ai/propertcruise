<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceNotification;
use App\Models\Company;
use App\Models\EmployeeShift;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\EmployeeWorkReportService;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceAttendanceController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AttendanceService $attendanceService,
        protected EmployeeWorkReportService $reportService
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
        abort_unless($tenant, 403, 'No active agency workspace.');
        return $tenant;
    }

    protected function canManageAttendance(): bool
    {
        $u = Auth::user();
        return $u && ($u->isSuperAdmin() || $u->isCompanyOwner() || $u->isCompanyAdmin()
            || $u->hasPermission('employees.attendance.manage')
            || $u->hasPermission('employees.attendance.view')
            || $u->hasPermission('attendance.manage'));
    }

    public function checkInScreen(): View
    {
        $user = Auth::user();
        $tenant = $this->resolveTenant();
        $shift = $this->attendanceService->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';
        $workDate = $this->attendanceService->currentWorkdayDate($user);

        $todayAttendance = Attendance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->whereDate('date', $workDate)
            ->with('breaks')
            ->first();

        return view('tenant.attendance.check-in', [
            'user' => $user,
            'tenant' => $tenant,
            'shift' => $shift,
            'timezone' => $tz,
            'localNow' => Carbon::now($tz),
            'workDate' => $workDate,
            'todayAttendance' => $todayAttendance,
            'requiresCheckIn' => $this->attendanceService->requiresCheckIn($user),
        ]);
    }

    public function storeCheckIn(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $isWfh = $request->boolean('is_work_from_home');
        $attendance = $this->attendanceService->checkIn($user, $isWfh, $request->ip());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'attendance' => $attendance]);
        }

        return redirect('/workspace')->with('success', 'Good morning! Your attendance has been marked successfully.');
    }

    public function storeCheckOut(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $confirmBreak = $request->boolean('confirm_close_break');
        $attendance = $this->attendanceService->checkOut($user, $confirmBreak);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'attendance' => $attendance]);
        }

        return back()->with('success', 'Checked out successfully. Net working time recorded.');
    }

    public function startBreak(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'break_type' => 'required|in:' . implode(',', AttendanceBreak::TYPES),
            'notes' => 'nullable|string|max:500',
        ]);

        $break = $this->attendanceService->startBreak(Auth::user(), $validated['break_type'], $validated['notes'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'break' => $break]);
        }

        return back()->with('success', ucfirst($break->break_type) . ' break started.');
    }

    public function endBreak(Request $request): RedirectResponse|JsonResponse
    {
        $break = $this->attendanceService->endBreak(Auth::user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'break' => $break]);
        }

        return back()->with('success', "Break ended ({$break->duration_minutes} mins recorded).");
    }

    public function heartbeat(): JsonResponse
    {
        $user = Auth::user();
        if ($user) {
            $this->attendanceService->recordHeartbeat($user);
        }
        return response()->json(['ok' => true, 'ts' => now()->toIso8601String()]);
    }

    public function myDashboard(): View
    {
        $user = Auth::user();
        $tenant = $this->resolveTenant();
        $shift = $this->attendanceService->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';
        $workDate = $this->attendanceService->currentWorkdayDate($user);

        $todayAttendance = Attendance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->whereDate('date', $workDate)
            ->with('breaks')
            ->first();

        $monthStart = Carbon::now($tz)->startOfMonth()->toDateString();
        $monthEnd = Carbon::now($tz)->endOfMonth()->toDateString();

        $monthlyRecords = Attendance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->orderByDesc('date')
            ->get();

        $presentCount = $monthlyRecords->whereIn('status', ['present', 'late', 'work_from_home', 'checked_out'])->count();
        $daysElapsed = max(1, Carbon::now($tz)->day);
        $monthlyPct = round(($presentCount / $daysElapsed) * 100, 1);

        $leaveBalances = LeaveBalance::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->where('year', (int) Carbon::now($tz)->year)
            ->get();

        $leaveRequests = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $corrections = AttendanceCorrection::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $dailyReport = $this->reportService->buildDailyReportData($user, $workDate);

        $notifications = AttendanceNotification::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('recipient_user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('tenant.attendance.self-service', [
            'user' => $user,
            'tenant' => $tenant,
            'shift' => $shift,
            'workDate' => $workDate,
            'todayAttendance' => $todayAttendance,
            'activeBreak' => $todayAttendance?->activeBreak(),
            'liveStatus' => $this->attendanceService->computeLiveStatus($user, $todayAttendance, $shift),
            'monthlyRecords' => $monthlyRecords,
            'monthlyPct' => $monthlyPct,
            'leaveBalances' => $leaveBalances,
            'leaveRequests' => $leaveRequests,
            'corrections' => $corrections,
            'dailyReport' => $dailyReport,
            'notifications' => $notifications,
        ]);
    }

    public function todayDashboard(Request $request): View|JsonResponse
    {
        abort_unless($this->canManageAttendance(), 403, 'Unauthorized to view agency attendance dashboard.');
        $tenant = $this->resolveTenant();
        $date = $request->input('date', now()->toDateString());

        $filters = $request->only(['department', 'branch', 'team', 'employee_id', 'status', 'shift_id']);
        $data = $this->reportService->agencyTodayRows($tenant, $date, $filters);

        if ($request->expectsJson() || $request->boolean('poll')) {
            return response()->json([
                'ok' => true,
                'date' => $date,
                'summary' => $data['summary'],
                'rows' => collect($data['rows'])->map(fn ($r) => [
                    'user_id' => $r['user']->id,
                    'name' => $r['user']->name,
                    'employee_id' => $r['user']->employee_id,
                    'department' => $r['user']->department ?: '—',
                    'check_in' => $r['check_in_formatted'],
                    'check_out' => $r['check_out_formatted'],
                    'working_hours' => $r['working_duration'],
                    'live_status' => $r['live_status'],
                    'last_activity' => $r['last_activity_formatted'],
                ])->values(),
            ]);
        }

        $employees = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->orderBy('name')
            ->get(['id', 'name', 'department', 'branch', 'team']);

        $shifts = EmployeeShift::where('company_id', $tenant->id)->orderBy('name')->get();

        return view('tenant.attendance.today', [
            'tenant' => $tenant,
            'date' => $date,
            'summary' => $data['summary'],
            'rows' => $data['rows'],
            'employees' => $employees,
            'shifts' => $shifts,
            'departments' => $employees->pluck('department')->filter()->unique()->values(),
            'branches' => $employees->pluck('branch')->filter()->unique()->values(),
            'teams' => $employees->pluck('team')->filter()->unique()->values(),
        ]);
    }

    public function employeeDailyReport(Request $request, int $userId): View
    {
        $tenant = $this->resolveTenant();
        $actor = Auth::user();

        if ($actor->id !== $userId && ! $this->canManageAttendance() && ! $actor->hasPermission('employees.work_activity.view')) {
            abort(403, 'You may only view your own daily work report.');
        }

        $employee = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with(['manager', 'shift', 'roles'])
            ->findOrFail($userId);

        $date = $request->input('date', $this->attendanceService->currentWorkdayDate($employee));
        $report = $this->reportService->buildDailyReportData($employee, $date);

        return view('tenant.attendance.daily-report', [
            'tenant' => $tenant,
            'employee' => $employee,
            'report' => $report,
            'date' => $date,
        ]);
    }

    public function reports(Request $request): View|StreamedResponse
    {
        abort_unless(
            $this->canManageAttendance() || Auth::user()->hasPermission('employees.reports.view'),
            403
        );
        $tenant = $this->resolveTenant();

        $mode = $request->input('mode', 'daily');
        $date = $request->input('date', now()->toDateString());
        $startDate = $request->input('start_date', $mode === 'weekly' ? now()->startOfWeek()->toDateString() : now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', $mode === 'weekly' ? now()->endOfWeek()->toDateString() : now()->endOfMonth()->toDateString());

        $selectedEmployeeId = $request->input('employee_id') ? (int) $request->input('employee_id') : null;
        $dailyData = $this->reportService->agencyTodayRows($tenant, $date);
        $periodRows = $this->reportService->periodReport($tenant, $startDate, $endDate, $selectedEmployeeId);
        $analytics = $this->reportService->agencyAnalytics($tenant, $startDate, $endDate, $selectedEmployeeId);

        if ($request->input('export') === 'csv') {
            abort_unless(
                Auth::user()->isCompanyAdmin() || Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('employees.reports.export') || Auth::user()->hasPermission('reports.export'),
                403
            );
            $filename = "employee_report_{$mode}_{$startDate}_to_{$endDate}.csv";
            return response()->streamDownload(function () use ($periodRows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Employee ID', 'Name', 'Department', 'Present Days', 'Late Days', 'Half Days', 'Leave Days', 'Absent Days', 'Attendance %', 'Total Hours', 'Break Hours', 'Tasks Completed', 'Leads Handled', 'Deals Closed']);
                foreach ($periodRows as $r) {
                    fputcsv($out, [
                        $r['user']->employee_id,
                        $r['user']->name,
                        $r['user']->department,
                        $r['present_days'],
                        $r['late_days'],
                        $r['half_days'],
                        $r['leave_days'],
                        $r['absent_days'],
                        $r['attendance_percentage'] . '%',
                        $r['total_working_hours'],
                        $r['total_break_hours'],
                        $r['tasks_completed'],
                        $r['leads_handled'],
                        $r['deals_closed'],
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $employees = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('tenant.attendance.reports', [
            'tenant' => $tenant,
            'mode' => $mode,
            'date' => $date,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dailySummary' => $dailyData['summary'],
            'dailyRows' => $dailyData['rows'],
            'periodRows' => $periodRows,
            'analytics' => $analytics,
            'employees' => $employees,
        ]);
    }
}
