<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\Operations\AttendanceService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AttendanceService $attendanceService
    ) {
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $attendance = $this->attendanceService->checkIn($user, $validated['notes'] ?? null, $request->ip());

        return $this->success($attendance, 'Checked in successfully.');
    }

    public function checkOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $attendance = $this->attendanceService->checkOut($user, $validated['notes'] ?? null);

        return $this->success($attendance, 'Checked out successfully.');
    }

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $date = $request->query('date');
        $month = $request->query('month');
        $userId = $request->query('user_id');

        $report = $this->attendanceService->getCompanyAttendance($company, $date, $month, $userId ? (int)$userId : null);

        return $this->success($report);
    }

    public function correct(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $attendance = Attendance::where('company_id', $company->id)->findOrFail($id);

        $validated = $request->validate([
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'status' => 'required|in:present,late,half_day,absent,on_leave',
            'reason' => 'required|string|max:255',
        ]);

        $updated = $this->attendanceService->correctAttendance($attendance, $validated, $request->user());

        return $this->success($updated, 'Attendance record corrected successfully.');
    }
}

