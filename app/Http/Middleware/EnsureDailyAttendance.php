<?php

namespace App\Http\Middleware;

use App\Enums\UserType;
use App\Services\Attendance\AttendanceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDailyAttendance
{
    public function __construct(protected AttendanceService $attendanceService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->isSuperAdmin() || $user->user_type !== UserType::TENANT_STAFF) {
            return $next($request);
        }

        // Always allow profile, attendance check-in/self-service, and logout routes
        if ($request->is(
            'workspace/attendance*',
            'workspace/heartbeat',
            'profile*',
            'settings*',
            'logout',
            'workspace/exit-inspection'
        )) {
            // Still record lightweight heartbeat if already checked in
            if (! $request->is('logout')) {
                $this->attendanceService->recordHeartbeat($user);
            }
            return $next($request);
        }

        if ($this->attendanceService->requiresCheckIn($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'requires_attendance' => true,
                    'message' => 'Daily attendance check-in is required before accessing the workspace.',
                    'redirect' => url('/workspace/attendance/check-in'),
                ], 403);
            }

            return redirect('/workspace/attendance/check-in');
        }

        $this->attendanceService->recordHeartbeat($user);

        return $next($request);
    }
}
