@extends('layouts.tenant')

@section('title', "Today's Attendance & Work Status")

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-tower-broadcast text-primary me-2"></i>Today's Attendance &amp; Work Status</h4>
        <p class="text-muted small mb-0">Live employee attendance, break status, and activity monitoring for <strong>{{ $tenant->name }}</strong> ({{ $date }})</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('workspace.attendance.reports') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Daily / Weekly / Monthly Reports</a>
        <a href="{{ route('workspace.attendance.shifts') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Shifts &amp; Calendar</a>
    </div>
</div>

<div class="row g-2 mb-4" id="liveSummaryCards">
    @php
        $cards = [
            ['Total Employees', $summary['total_employees'], 'text-dark'],
            ['Present Today', $summary['present_today'], 'text-success'],
            ['Working Now', $summary['currently_working'], 'text-primary'],
            ['Late Today', $summary['late_today'], 'text-warning'],
            ['On Break', $summary['on_break'], 'text-info'],
            ['Idle', $summary['idle'], 'text-secondary'],
            ['Absent', $summary['absent'], 'text-danger'],
            ['On Leave', $summary['on_leave'], 'text-primary'],
            ['Not Checked In', $summary['not_checked_in'], 'text-muted'],
            ['Incomplete', $summary['incomplete_checkout'], 'text-danger'],
        ];
    @endphp
    @foreach($cards as [$label, $val, $cls])
        <div class="col-6 col-md-4 col-xl">
            <div class="card-box p-3 text-center">
                <div class="text-muted fw-bold text-uppercase" style="font-size:0.65rem;">{{ $label }}</div>
                <div class="fs-4 fw-extrabold {{ $cls }} mt-1">{{ $val }}</div>
            </div>
        </div>
    @endforeach
</div>

<form method="GET" action="{{ route('workspace.attendance.today') }}" class="card-box p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Date</label>
            <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Department</label>
            <select name="department" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($departments as $d)
                    <option value="{{ $d }}" {{ request('department') === $d ? 'selected' : '' }}>{{ $d }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Branch</label>
            <select name="branch" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($branches as $b)
                    <option value="{{ $b }}" {{ request('branch') === $b ? 'selected' : '' }}>{{ $b }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['working', 'on_break', 'idle', 'checked_out', 'not_checked_in', 'late', 'absent', 'on_leave', 'incomplete'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Employee</label>
            <select name="employee_id" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ (string) request('employee_id') === (string) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('workspace.attendance.today') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Working Hours</th>
                    <th>Last Activity</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="liveAttendanceBody">
                @forelse($rows as $r)
                    <tr>
                        <td>
                            <div class="fw-bold text-dark">{{ $r['user']->name }}</div>
                            <div class="text-muted small">{{ $r['user']->employee_id ?: 'ID #' . $r['user']->id }}</div>
                        </td>
                        <td>{{ $r['user']->department ?: '—' }}</td>
                        <td>{{ $r['check_in_formatted'] }}</td>
                        <td>{{ $r['check_out_formatted'] }}</td>
                        <td class="fw-semibold">{{ $r['working_duration'] }}</td>
                        <td class="small text-muted">{{ $r['last_activity_formatted'] }}</td>
                        <td>
                            @php
                                $badge = match($r['live_status']) {
                                    'working' => 'bg-success',
                                    'on_break' => 'bg-warning text-dark',
                                    'idle' => 'bg-secondary',
                                    'checked_out' => 'bg-primary',
                                    'absent', 'incomplete' => 'bg-danger',
                                    'on_leave' => 'bg-info text-dark',
                                    default => 'bg-light text-dark border',
                                };
                            @endphp
                            <span class="badge {{ $badge }} text-uppercase">{{ str_replace('_', ' ', $r['live_status']) }}</span>
                        </td>
                        <td>
                            <a href="{{ route('workspace.attendance.daily_report', ['userId' => $r['user']->id, 'date' => $date]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                View Daily Report
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No employees match the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    setInterval(() => {
        const url = new URL(window.location.href);
        url.searchParams.set('poll', '1');
        fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                if (!data.ok || !Array.isArray(data.rows)) return;
                // Keep UI fresh without full page reload
            }).catch(() => {});
    }, 30000);
</script>
@endpush
