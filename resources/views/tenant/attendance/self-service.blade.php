@extends('layouts.tenant')

@section('title', 'My Attendance & Work')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-fingerprint text-primary me-2"></i>My Attendance &amp; Daily Work</h4>
        <p class="text-muted small mb-0">{{ $user->name }} ({{ $user->employee_id ?: 'ID #' . $user->id }}) &bull; {{ $shift->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('workspace.attendance.leaves') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Apply Leave</a>
        <a href="{{ route('workspace.attendance.corrections') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Request Correction</a>
        <a href="{{ route('workspace.attendance.daily_report', $user->id) }}" class="btn btn-primary btn-sm rounded-pill px-3">Full Daily Report</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-box h-100">
            <div class="text-muted small fw-bold text-uppercase">Today's Session ({{ $workDate }})</div>
            <div class="mt-2">
                <span class="badge bg-info-subtle text-info text-uppercase px-3 py-2">{{ str_replace('_', ' ', $liveStatus) }}</span>
            </div>
            <div class="mt-3 small">
                <div><strong>Check In:</strong> {{ $dailyReport['attendance']['check_in_at'] ?? '—' }}</div>
                <div><strong>Check Out:</strong> {{ $dailyReport['attendance']['check_out_at'] ?? '—' }}</div>
                <div><strong>Breaks:</strong> {{ $dailyReport['attendance']['total_break_minutes'] }} mins</div>
                <div><strong>Net Working:</strong> {{ floor($dailyReport['attendance']['net_working_minutes'] / 60) }}h {{ $dailyReport['attendance']['net_working_minutes'] % 60 }}m</div>
            </div>
            <div class="mt-3 d-flex flex-wrap gap-2">
                @if(!$todayAttendance || !$todayAttendance->check_in_at)
                    <a href="{{ route('workspace.attendance.checkin_screen') }}" class="btn btn-primary btn-sm rounded-pill">Check In</a>
                @elseif(!$todayAttendance->check_out_at)
                    @if($activeBreak)
                        <form method="POST" action="{{ route('workspace.attendance.breaks.end') }}">
                            @csrf
                            <button class="btn btn-warning btn-sm rounded-pill fw-bold">End {{ ucfirst($activeBreak->break_type) }} Break</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('workspace.attendance.breaks.start') }}" class="d-flex gap-1">
                            @csrf
                            <select name="break_type" class="form-select form-select-sm" style="width:auto;">
                                <option value="lunch">Lunch</option>
                                <option value="tea">Tea</option>
                                <option value="personal">Personal</option>
                                <option value="other">Other</option>
                            </select>
                            <button class="btn btn-outline-warning btn-sm rounded-pill fw-bold">Start Break</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('workspace.attendance.checkout') }}">
                        @csrf
                        @if($activeBreak)<input type="hidden" name="confirm_close_break" value="1">@endif
                        <button class="btn btn-danger btn-sm rounded-pill fw-bold">Check Out</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-box h-100">
            <div class="text-muted small fw-bold text-uppercase">Monthly Attendance</div>
            <div class="fs-2 fw-extrabold text-primary mt-2">{{ $monthlyPct }}%</div>
            <div class="small text-muted mb-3">Present days this month: {{ $monthlyRecords->whereIn('status', ['present', 'late', 'work_from_home', 'checked_out'])->count() }}</div>
            <div class="text-muted small fw-bold text-uppercase mb-1">Leave Balances</div>
            @forelse($leaveBalances as $lb)
                <div class="d-flex justify-content-between small border-bottom py-1">
                    <span class="text-capitalize">{{ $lb->leave_type }}</span>
                    <strong>{{ $lb->remainingDays() }} / {{ $lb->allocated_days }} days</strong>
                </div>
            @empty
                <div class="small text-muted">Standard leave policy applies.</div>
            @endforelse
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-box h-100">
            <div class="text-muted small fw-bold text-uppercase mb-2">Today's CRM Work Summary</div>
            <div class="row g-2 small">
                <div class="col-6">Leads Assigned: <strong>{{ $dailyReport['work_summary']['leads_assigned'] }}</strong></div>
                <div class="col-6">Leads Contacted: <strong>{{ $dailyReport['work_summary']['leads_contacted'] }}</strong></div>
                <div class="col-6">Calls Logged: <strong>{{ $dailyReport['work_summary']['calls_logged'] }}</strong></div>
                <div class="col-6">Follow-ups: <strong>{{ $dailyReport['work_summary']['followups_completed'] }}</strong></div>
                <div class="col-6">Tasks Done: <strong>{{ $dailyReport['work_summary']['tasks_completed'] }}</strong></div>
                <div class="col-6">Pending Tasks: <strong>{{ $dailyReport['work_summary']['tasks_pending'] }}</strong></div>
                <div class="col-6">Properties Added: <strong>{{ $dailyReport['work_summary']['properties_added'] }}</strong></div>
                <div class="col-6">Deals Closed: <strong>{{ $dailyReport['work_summary']['deals_closed'] }}</strong></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-box">
            <h6 class="fw-bold mb-3">Recent Attendance History</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Breaks</th>
                            <th>Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monthlyRecords->take(15) as $rec)
                            <tr>
                                <td>{{ $rec->date->format('d M Y') }}</td>
                                <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ str_replace('_', ' ', $rec->status) }}</span></td>
                                <td>{{ $rec->check_in ?: '—' }}</td>
                                <td>{{ $rec->check_out ?: '—' }}</td>
                                <td>{{ $rec->total_break_minutes }}m</td>
                                <td>{{ $rec->total_hours }}h</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No attendance records this month.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-box">
            <h6 class="fw-bold mb-3">Notifications &amp; Reminders</h6>
            @forelse($notifications as $n)
                <div class="border-bottom pb-2 mb-2 small">
                    <div class="fw-bold text-dark">{{ $n->title }}</div>
                    <div class="text-muted">{{ $n->message }}</div>
                </div>
            @empty
                <div class="text-muted small">No notifications yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
