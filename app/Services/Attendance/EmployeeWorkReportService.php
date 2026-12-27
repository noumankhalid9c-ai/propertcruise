<?php

namespace App\Services\Attendance;

use App\Enums\UserType;
use App\Models\AgencyTask;
use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\Company;
use App\Models\Deal;
use App\Models\EmployeeActivityLog;
use App\Models\EmployeeDailyReport;
use App\Models\InventoryProperty;
use App\Models\InventoryRequirementComment;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeaveRequest;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;

class EmployeeWorkReportService
{
    public function __construct(protected AttendanceService $attendanceService)
    {
    }

    public function buildDailyReportData(User $user, string $date): array
    {
        $companyId = (int) $user->company_id;
        $shift = $this->attendanceService->resolveShiftForUser($user);
        $tz = $shift->timezone ?: 'Asia/Karachi';

        $dayStartUtc = Carbon::parse($date . ' 00:00:00', $tz)->utc();
        $dayEndUtc = Carbon::parse($date . ' 23:59:59', $tz)->utc();

        $attendance = Attendance::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->whereDate('date', $date)
            ->with(['breaks', 'corrections'])
            ->first();

        $leadsAssigned = Lead::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('assigned_user_id', $user->id)
            ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $leadActivities = LeadActivity::query()
            ->where('user_id', $user->id)
            ->whereHas('lead', fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId))
            ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
            ->get();

        $leadsContacted = $leadActivities->pluck('lead_id')->unique()->count();
        $callsLogged = $leadActivities->where('type', 'call')->count();
        $followupsCompleted = $leadActivities->whereNotNull('completed_at')->count();
        $followupsOverdue = LeadActivity::query()
            ->where('user_id', $user->id)
            ->whereHas('lead', fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId))
            ->whereNull('completed_at')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $dayEndUtc)
            ->count();
        $meetingsCompleted = $leadActivities->where('type', 'meeting')->whereNotNull('completed_at')->count();
        $siteVisits = $leadActivities->whereIn('type', ['site_visit', 'visit'])->count();

        $propertiesAdded = Property::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('created_by_user_id', $user->id)
            ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $dealsCreated = Deal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('agent_id', $user->id)
            ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $dealsClosed = Deal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('agent_id', $user->id)
            ->whereIn('status', ['closed', 'won', 'completed'])
            ->whereBetween('updated_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $tasksCompleted = AgencyTask::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('assigned_user_id', $user->id)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $tasksPending = AgencyTask::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('assigned_user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->count();

        $tasksOverdue = AgencyTask::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('assigned_user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->where('due_date', '<', $dayEndUtc)
            ->count();

        $activityLogs = EmployeeActivityLog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->whereBetween('occurred_at', [$dayStartUtc, $dayEndUtc])
            ->orderBy('occurred_at')
            ->get();

        $timeline = collect();
        foreach ($activityLogs as $log) {
            $timeline->push([
                'time' => $log->occurred_at->copy()->setTimezone($tz)->format('h:i A'),
                'timestamp' => $log->occurred_at->timestamp,
                'source' => $log->source,
                'description' => $log->description,
            ]);
        }
        foreach ($leadActivities as $la) {
            $timeline->push([
                'time' => $la->created_at->copy()->setTimezone($tz)->format('h:i A'),
                'timestamp' => $la->created_at->timestamp,
                'source' => 'crm',
                'description' => ucfirst(str_replace('_', ' ', $la->type)) . ' on Lead #' . $la->lead_id . ($la->notes ? " — {$la->notes}" : ''),
            ]);
        }
        $timeline = $timeline->sortBy('timestamp')->values()->all();

        $netMinutes = (int) ($attendance?->net_working_minutes ?? 0);
        if ($attendance && $attendance->check_in_at && ! $attendance->check_out_at) {
            $gross = max(0, (int) $attendance->check_in_at->diffInMinutes(now()));
            $netMinutes = max(0, $gross - (int) $attendance->total_break_minutes);
        }

        return [
            'date' => $date,
            'timezone' => $tz,
            'shift' => [
                'name' => $shift->name,
                'start_time' => $shift->start_time,
                'end_time' => $shift->end_time,
            ],
            'attendance' => [
                'id' => $attendance?->id,
                'status' => $attendance?->status ?? 'not_checked_in',
                'live_status' => $this->attendanceService->computeLiveStatus($user, $attendance, $shift),
                'check_in_at' => $attendance?->check_in_at?->copy()->setTimezone($tz)->format('h:i A'),
                'check_out_at' => $attendance?->check_out_at?->copy()->setTimezone($tz)->format('h:i A'),
                'total_break_minutes' => (int) ($attendance?->total_break_minutes ?? 0),
                'net_working_minutes' => $netMinutes,
                'late_minutes' => (int) ($attendance?->late_minutes ?? 0),
                'early_checkout_minutes' => (int) ($attendance?->early_checkout_minutes ?? 0),
                'is_incomplete' => (bool) ($attendance?->is_incomplete ?? false),
                'corrections_count' => $attendance?->corrections?->count() ?? 0,
            ],
            'work_summary' => [
                'leads_assigned' => $leadsAssigned,
                'leads_contacted' => $leadsContacted,
                'calls_logged' => $callsLogged,
                'followups_completed' => $followupsCompleted,
                'followups_overdue' => $followupsOverdue,
                'meetings_completed' => $meetingsCompleted,
                'site_visits' => $siteVisits,
                'properties_added' => $propertiesAdded,
                'deals_created' => $dealsCreated,
                'deals_closed' => $dealsClosed,
                'tasks_completed' => $tasksCompleted,
                'tasks_pending' => $tasksPending,
                'tasks_overdue' => $tasksOverdue,
                'total_crm_actions' => $leadActivities->count() + $propertiesAdded + $dealsCreated + $tasksCompleted,
            ],
            'timeline' => $timeline,
        ];
    }

    public function generateDailyReport(User $user, string $date): EmployeeDailyReport
    {
        $summary = $this->buildDailyReportData($user, $date);

        $existing = EmployeeDailyReport::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereDate('report_date', $date)
            ->first();

        if ($existing) {
            $existing->update([
                'attendance_id' => $summary['attendance']['id'],
                'summary' => $summary,
                'generated_at' => now(),
            ]);
            return $existing->fresh();
        }

        return EmployeeDailyReport::withoutGlobalScopes()->create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'report_date' => $date,
            'attendance_id' => $summary['attendance']['id'],
            'summary' => $summary,
            'generated_at' => now(),
        ]);
    }

    public function agencyTodayRows(Company $company, string $date, array $filters = []): array
    {
        $empQuery = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('user_type', UserType::TENANT_STAFF)
            ->where('is_active', true)
            ->with(['shift', 'manager', 'roles'])
            ->orderBy('name');

        if (! empty($filters['department'])) {
            $empQuery->where('department', $filters['department']);
        }
        if (! empty($filters['branch'])) {
            $empQuery->where('branch', $filters['branch']);
        }
        if (! empty($filters['team'])) {
            $empQuery->where('team', $filters['team']);
        }
        if (! empty($filters['employee_id'])) {
            $empQuery->where('id', (int) $filters['employee_id']);
        }
        if (! empty($filters['shift_id'])) {
            $empQuery->where('shift_id', (int) $filters['shift_id']);
        }

        $employees = $empQuery->get();
        $attendances = Attendance::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('date', $date)
            ->with('breaks')
            ->get()
            ->keyBy('user_id');

        $approvedLeaves = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->pluck('user_id')
            ->flip();

        $rows = [];
        $summary = [
            'total_employees' => $employees->count(),
            'present_today' => 0,
            'currently_working' => 0,
            'late_today' => 0,
            'on_break' => 0,
            'idle' => 0,
            'absent' => 0,
            'on_leave' => 0,
            'not_checked_in' => 0,
            'incomplete_checkout' => 0,
        ];

        foreach ($employees as $emp) {
            $att = $attendances->get($emp->id);
            $shift = $this->attendanceService->resolveShiftForUser($emp);
            $tz = $shift->timezone ?: 'Asia/Karachi';

            $liveStatus = $approvedLeaves->has($emp->id)
                ? 'on_leave'
                : $this->attendanceService->computeLiveStatus($emp, $att, $shift);

            if ($att && $att->check_in_at) {
                $summary['present_today']++;
            }
            if ($att && $att->status === 'late') {
                $summary['late_today']++;
            }
            if ($att && $att->is_incomplete) {
                $summary['incomplete_checkout']++;
            }
            match ($liveStatus) {
                'working' => $summary['currently_working']++,
                'on_break' => $summary['on_break']++,
                'idle' => $summary['idle']++,
                'absent' => $summary['absent']++,
                'on_leave' => $summary['on_leave']++,
                'not_checked_in' => $summary['not_checked_in']++,
                default => null,
            };

            if (! empty($filters['status']) && $liveStatus !== $filters['status'] && ($att?->status ?? '') !== $filters['status']) {
                continue;
            }

            $workingMinutes = 0;
            if ($att && $att->check_in_at) {
                $endRef = $att->check_out_at ?? now();
                $workingMinutes = max(0, (int) $att->check_in_at->diffInMinutes($endRef) - (int) $att->total_break_minutes);
            }

            $rows[] = [
                'user' => $emp,
                'attendance' => $att,
                'live_status' => $liveStatus,
                'check_in_formatted' => $att?->check_in_at ? $att->check_in_at->copy()->setTimezone($tz)->format('h:i A') : '—',
                'check_out_formatted' => $att?->check_out_at ? $att->check_out_at->copy()->setTimezone($tz)->format('h:i A') : '—',
                'working_duration' => $att?->check_in_at ? floor($workingMinutes / 60) . 'h ' . ($workingMinutes % 60) . 'm' : '0h 0m',
                'working_minutes' => $workingMinutes,
                'last_activity_formatted' => $emp->last_activity_at ? $emp->last_activity_at->copy()->setTimezone($tz)->format('h:i A') : '—',
            ];
        }

        return [
            'summary' => $summary,
            'rows' => $rows,
        ];
    }

    public function periodReport(Company $company, string $startDate, string $endDate, ?int $userId = null): array
    {
        $employees = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('user_type', UserType::TENANT_STAFF)
            ->when($userId, fn ($q) => $q->where('id', $userId))
            ->orderBy('name')
            ->get();

        $attendances = Attendance::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->groupBy('user_id');

        $startUtc = Carbon::parse($startDate)->startOfDay()->utc();
        $endUtc = Carbon::parse($endDate)->endOfDay()->utc();

        $tasksByUser = AgencyTask::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$startUtc, $endUtc])
            ->selectRaw('assigned_user_id, count(*) as cnt')
            ->groupBy('assigned_user_id')
            ->pluck('cnt', 'assigned_user_id');

        $leadsByUser = Lead::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->selectRaw('assigned_user_id, count(*) as cnt')
            ->groupBy('assigned_user_id')
            ->pluck('cnt', 'assigned_user_id');

        $dealsByUser = Deal::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereIn('status', ['closed', 'won', 'completed'])
            ->whereBetween('updated_at', [$startUtc, $endUtc])
            ->selectRaw('agent_id, count(*) as cnt')
            ->groupBy('agent_id')
            ->pluck('cnt', 'agent_id');

        $totalPeriodDays = max(1, Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $rows = [];
        foreach ($employees as $emp) {
            $atts = $attendances->get($emp->id, collect());
            $presentDays = $atts->whereIn('status', ['present', 'late', 'work_from_home', 'checked_out'])->count();
            $lateDays = $atts->where('status', 'late')->count();
            $halfDays = $atts->where('status', 'half_day')->count();
            $leaveDays = $atts->where('status', 'on_leave')->count();
            $absentDays = $atts->where('status', 'absent')->count();
            $netMins = (int) $atts->sum('net_working_minutes');
            $breakMins = (int) $atts->sum('total_break_minutes');
            $overtimeMins = (int) $atts->sum('overtime_minutes');

            $rows[] = [
                'user' => $emp,
                'present_days' => $presentDays,
                'late_days' => $lateDays,
                'half_days' => $halfDays,
                'leave_days' => $leaveDays,
                'absent_days' => $absentDays,
                'attendance_percentage' => round(($presentDays / $totalPeriodDays) * 100, 1),
                'total_working_hours' => round($netMins / 60, 2),
                'avg_working_hours' => $presentDays > 0 ? round(($netMins / 60) / $presentDays, 2) : 0,
                'total_break_hours' => round($breakMins / 60, 2),
                'overtime_hours' => round($overtimeMins / 60, 2),
                'tasks_completed' => (int) ($tasksByUser[$emp->id] ?? 0),
                'leads_handled' => (int) ($leadsByUser[$emp->id] ?? 0),
                'deals_closed' => (int) ($dealsByUser[$emp->id] ?? 0),
            ];
        }

        return $rows;
    }

    public function agencyAnalytics(Company $company, string $startDate, string $endDate, ?int $userId = null): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();
        if ($start->diffInDays($end) > 62) {
            $start = $end->copy()->subDays(61)->startOfDay();
        }

        $attendances = Attendance::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $leads = Lead::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($userId, fn ($q) => $q->where('assigned_user_id', $userId))
            ->with(['assignedAgent:id,name', 'creator:id,name'])
            ->whereBetween('created_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderByDesc('created_at')
            ->get();

        $reqProperties = InventoryProperty::query()
            ->where('company_id', $company->id)
            ->whereNotNull('requirements')
            ->whereRaw("TRIM(requirements) != ''")
            ->when($userId, fn ($q) => $q->where('requirement_updated_by', $userId))
            ->with(['requirementUpdatedBy:id,name'])
            ->withCount('requirementComments')
            ->whereBetween('updated_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderByDesc('requirement_updated_at')
            ->get();

        $reqComments = InventoryRequirementComment::query()
            ->where('company_id', $company->id)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->with(['user:id,name', 'inventoryProperty:id,phase,block,plot_no,requirements'])
            ->whereBetween('created_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderByDesc('created_at')
            ->get();

        $tasks = AgencyTask::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($userId, fn ($q) => $q->where('assigned_user_id', $userId))
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->get();

        $deals = Deal::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($userId, fn ($q) => $q->where('agent_id', $userId))
            ->whereIn('status', ['closed', 'won', 'completed'])
            ->whereBetween('updated_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->get();

        $dailySeries = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $d = $cursor->toDateString();
            $dayAtt = $attendances->filter(fn ($a) => $a->date?->toDateString() === $d);
            $dayLeads = $leads->filter(fn ($l) => $l->created_at?->toDateString() === $d);
            $dayReqs = $reqProperties->filter(fn ($p) => ($p->requirement_updated_at ?? $p->updated_at)?->toDateString() === $d);
            $dayComments = $reqComments->filter(fn ($c) => $c->created_at?->toDateString() === $d);
            $dayTasks = $tasks->filter(fn ($t) => $t->completed_at?->toDateString() === $d);
            $dayDeals = $deals->filter(fn ($dl) => $dl->updated_at?->toDateString() === $d);

            $dailySeries[] = [
                'date' => $d,
                'label' => $cursor->format('d M'),
                'present_count' => $dayAtt->whereIn('status', ['present', 'late', 'work_from_home', 'checked_out'])->count(),
                'late_count' => $dayAtt->where('status', 'late')->count(),
                'leads_worked' => $dayLeads->count(),
                'requirements_filled' => $dayReqs->count(),
                'requirement_comments' => $dayComments->count(),
                'tasks_completed' => $dayTasks->count(),
                'deals_closed' => $dayDeals->count(),
            ];
            $cursor->addDay();
        }

        $employees = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('user_type', UserType::TENANT_STAFF)
            ->when($userId, fn ($q) => $q->where('id', $userId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $employeeSeries = $employees->map(function ($emp) use ($leads, $reqProperties, $reqComments, $tasks, $attendances) {
            return [
                'name' => $emp->name,
                'leads_handled' => $leads->where('assigned_user_id', $emp->id)->count(),
                'requirements_filled' => $reqProperties->where('requirement_updated_by', $emp->id)->count(),
                'requirement_comments' => $reqComments->where('user_id', $emp->id)->count(),
                'tasks_completed' => $tasks->where('assigned_user_id', $emp->id)->count(),
                'working_hours' => round((int) $attendances->where('user_id', $emp->id)->sum('net_working_minutes') / 60, 1),
            ];
        })->values()->all();

        return [
            'daily_series' => $dailySeries,
            'employee_series' => $employeeSeries,
            'lead_assignments' => $leads->take(25),
            'requirement_work' => $reqProperties->take(25),
            'requirement_comments' => $reqComments->take(25),
        ];
    }
}
