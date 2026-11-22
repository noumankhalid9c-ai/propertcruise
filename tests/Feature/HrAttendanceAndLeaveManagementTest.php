<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\Operations\AttendanceService;
use App\Services\Operations\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HrAttendanceAndLeaveManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Icon Properties',
            'slug' => 'icon-properties',
            'agency_code' => 'PC-088',
            'email' => 'admin@icon.pk',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'name' => 'HR Director Fatima',
            'email' => 'fatima@icon.pk',
            'password' => bcrypt('password'),
            'designation' => 'HR Manager',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->employee = User::create([
            'company_id' => $this->company->id,
            'name' => 'Bilal Consultant',
            'email' => 'bilal@icon.pk',
            'password' => bcrypt('password'),
            'designation' => 'Property Specialist',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_daily_check_in_and_check_out_calculates_hours(): void
    {
        $attendanceService = app(AttendanceService::class);

        // 1. Employee Check In
        $att = $attendanceService->checkIn($this->employee, 'Morning shift');
        $this->assertNotNull($att);
        $this->assertEquals($this->employee->id, $att->user_id);
        $this->assertNotNull($att->check_in);

        // Cannot check in twice on same day
        $this->expectException(ValidationException::class);
        $attendanceService->checkIn($this->employee, 'Second attempt');
    }

    public function test_employee_can_check_out_and_system_records_hours(): void
    {
        $attendanceService = app(AttendanceService::class);
        $att = $attendanceService->checkIn($this->employee);

        $checkedOut = $attendanceService->checkOut($this->employee, 'Completed site visits');
        $this->assertNotNull($checkedOut->check_out);
        $this->assertNotNull($checkedOut->total_hours);
    }

    public function test_admin_can_correct_attendance_record_with_reason(): void
    {
        $attendanceService = app(AttendanceService::class);
        $att = Attendance::create([
            'company_id' => $this->company->id,
            'user_id' => $this->employee->id,
            'date' => now()->subDay()->toDateString(),
            'check_in' => '10:15',
            'check_out' => '18:00',
            'total_hours' => 7.75,
            'status' => 'late',
        ]);

        $corrected = $attendanceService->correctAttendance($att, [
            'check_in' => '09:30',
            'check_out' => '18:00',
            'status' => 'present',
            'reason' => 'Biometric device network failure at DHA branch',
        ], $this->admin);

        $this->assertEquals('present', $corrected->status);
        $this->assertEquals('09:30', $corrected->check_in);
        $this->assertStringContainsString('Corrected by HR Director Fatima', $corrected->notes);
    }

    public function test_leave_application_and_approval_workflow(): void
    {
        $leaveService = app(LeaveService::class);

        $startDate = now()->addDays(2)->toDateString();
        $endDate = now()->addDays(4)->toDateString();

        // 1. Submit leave request (3 days)
        $leave = $leaveService->applyLeave($this->employee, [
            'leave_type' => 'annual',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Family travel to Islamabad',
        ]);

        $this->assertEquals(3, $leave->total_days);
        $this->assertEquals('pending', $leave->status);

        // 2. Approve leave
        $approved = $leaveService->approveLeave($leave, $this->admin);
        $this->assertEquals('approved', $approved->status);
        $this->assertEquals($this->admin->id, $approved->approved_by_user_id);
        $this->assertNotNull($approved->actioned_at);

        // 3. Verify attendance records were automatically marked as on_leave
        $attRecord = Attendance::where('user_id', $this->employee->id)
            ->whereDate('date', $startDate)
            ->first();

        $this->assertNotNull($attRecord);
        $this->assertEquals('on_leave', $attRecord->status);
    }

    public function test_leave_rejection_requires_valid_reason(): void
    {
        $leaveService = app(LeaveService::class);

        $leave = $leaveService->applyLeave($this->employee, [
            'leave_type' => 'casual',
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(1)->toDateString(),
            'reason' => 'Personal work',
        ]);

        // Attempting to reject without reason throws ValidationException
        try {
            $leaveService->rejectLeave($leave, $this->admin, '');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('rejection_reason', $e->errors());
        }

        // Reject with reason
        $rejected = $leaveService->rejectLeave($leave, $this->admin, 'Upcoming critical client site visit scheduled');
        $this->assertEquals('rejected', $rejected->status);
        $this->assertEquals('Upcoming critical client site visit scheduled', $rejected->rejection_reason);
    }

    public function test_leave_balance_calculation_tracks_remaining_days(): void
    {
        $leaveService = app(LeaveService::class);

        // Apply and approve 4 days annual leave
        $leave = $leaveService->applyLeave($this->employee, [
            'leave_type' => 'annual',
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'reason' => 'Annual vacation',
        ]);
        $leaveService->approveLeave($leave, $this->admin);

        $balances = $leaveService->getLeaveBalance($this->employee);

        $this->assertEquals(14, $balances['balances']['annual']['entitled']);
        $this->assertEquals(4, $balances['balances']['annual']['used']);
        $this->assertEquals(10, $balances['balances']['annual']['remaining']);

        // Sick leave is unused
        $this->assertEquals(10, $balances['balances']['sick']['remaining']);
    }
}
