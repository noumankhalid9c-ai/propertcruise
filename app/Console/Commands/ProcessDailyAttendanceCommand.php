<?php

namespace App\Console\Commands;

use App\Enums\UserType;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\EmployeeWorkReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessDailyAttendanceCommand extends Command
{
    protected $signature = 'attendance:process-daily {--date=}';
    protected $description = 'Detect missing checkouts, mark unexcused absences, and generate daily employee work reports idempotently';

    public function handle(AttendanceService $attendanceService, EmployeeWorkReportService $reportService): int
    {
        $companies = Company::where('is_active', true)->get();

        foreach ($companies as $company) {
            $employees = User::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('user_type', UserType::TENANT_STAFF)
                ->where('is_active', true)
                ->get();

            foreach ($employees as $emp) {
                $shift = $attendanceService->resolveShiftForUser($emp);
                $tz = $shift->timezone ?: 'Asia/Karachi';
                $date = $this->option('date') ?: Carbon::now($tz)->toDateString();

                $offReason = $attendanceService->isHolidayOrOff($emp, $date);

                $att = Attendance::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('user_id', $emp->id)
                    ->whereDate('date', $date)
                    ->first();

                if ($offReason !== null) {
                    if (! $att) {
                        Attendance::withoutGlobalScopes()->create([
                            'company_id' => $company->id,
                            'user_id' => $emp->id,
                            'shift_id' => $shift->id,
                            'date' => $date,
                            'status' => $offReason,
                            'live_status' => $offReason === 'on_leave' ? 'on_leave' : 'not_checked_in',
                        ]);
                    }
                    continue;
                }

                // If checked in but forgot checkout after shift end + 1h grace
                $shiftEnd = Carbon::parse($date . ' ' . $shift->end_time, $tz);
                if ($shift->is_overnight) {
                    $shiftEnd->addDay();
                }

                if ($att && $att->check_in_at && ! $att->check_out_at && Carbon::now($tz)->greaterThan($shiftEnd->copy()->addHour())) {
                    $att->update([
                        'is_incomplete' => true,
                        'live_status' => 'incomplete',
                    ]);
                    $attendanceService->notifyOnce(
                        $company->id,
                        $emp->id,
                        $emp->id,
                        'missing_checkout',
                        'Missing Checkout',
                        "You forgot to check out on {$date}. Please submit an attendance correction.",
                        $date
                    );
                }

                // If no attendance and workday closed -> mark absent (never overwrite approved leave)
                if (! $att && Carbon::now($tz)->greaterThan($shiftEnd)) {
                    Attendance::withoutGlobalScopes()->create([
                        'company_id' => $company->id,
                        'user_id' => $emp->id,
                        'shift_id' => $shift->id,
                        'date' => $date,
                        'status' => 'absent',
                        'live_status' => 'absent',
                    ]);
                }

                $reportService->generateDailyReport($emp, $date);
            }
        }

        $this->info('Daily attendance processing completed.');
        return self::SUCCESS;
    }
}
