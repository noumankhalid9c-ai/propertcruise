<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\EmployeeActivityLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());

        $agencies = Company::query()
            ->orderBy('name')
            ->get(['id', 'name', 'agency_code', 'is_active']);

        $staffCounts = User::withoutGlobalScopes()
            ->where('user_type', UserType::TENANT_STAFF)
            ->where('is_active', true)
            ->selectRaw('company_id, count(*) as total')
            ->groupBy('company_id')
            ->pluck('total', 'company_id');

        $attendanceByCompany = Attendance::withoutGlobalScopes()
            ->whereDate('date', $date)
            ->get()
            ->groupBy('company_id');

        $activityCounts = EmployeeActivityLog::withoutGlobalScopes()
            ->whereDate('occurred_at', $date)
            ->selectRaw('company_id, count(*) as total')
            ->groupBy('company_id')
            ->pluck('total', 'company_id');

        $rows = $agencies->map(function ($agency) use ($staffCounts, $attendanceByCompany, $activityCounts) {
            $atts = $attendanceByCompany->get($agency->id, collect());
            return [
                'agency' => $agency,
                'total_employees' => (int) ($staffCounts[$agency->id] ?? 0),
                'present' => $atts->whereIn('status', ['present', 'work_from_home', 'checked_out'])->count(),
                'late' => $atts->where('status', 'late')->count(),
                'on_leave' => $atts->where('status', 'on_leave')->count(),
                'absent' => $atts->where('status', 'absent')->count(),
                'incomplete' => $atts->where('is_incomplete', true)->count(),
                'activities_today' => (int) ($activityCounts[$agency->id] ?? 0),
            ];
        });

        AuditLogger::log(
            event: 'super_admin_global_attendance_viewed',
            description: "Super Admin viewed global attendance summary for {$date}."
        );

        return view('admin.attendance.index', [
            'date' => $date,
            'rows' => $rows,
            'totals' => [
                'agencies' => $agencies->count(),
                'employees' => $rows->sum('total_employees'),
                'present' => $rows->sum('present'),
                'late' => $rows->sum('late'),
                'absent' => $rows->sum('absent'),
                'incomplete' => $rows->sum('incomplete'),
                'activities' => $rows->sum('activities_today'),
            ],
        ]);
    }
}
