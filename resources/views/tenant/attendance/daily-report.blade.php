@extends('layouts.tenant')

@section('title', 'Employee Daily Work Report')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-lines text-primary me-2"></i>Daily Employee Work Report</h4>
        <p class="text-muted small mb-0">{{ $employee->name }} ({{ $employee->employee_id ?: 'ID #' . $employee->id }}) &bull; {{ $date }}</p>
    </div>
    <form method="GET" class="d-flex gap-2">
        <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm">
        <button class="btn btn-primary btn-sm rounded-pill px-3">Load Date</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-box h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Employee Information</h6>
            <div class="small">
                <div class="mb-1"><strong>Name:</strong> {{ $employee->name }}</div>
                <div class="mb-1"><strong>Employee ID:</strong> {{ $employee->employee_id ?: '—' }}</div>
                <div class="mb-1"><strong>Agency:</strong> {{ $tenant->name }}</div>
                <div class="mb-1"><strong>Department:</strong> {{ $employee->department ?: '—' }}</div>
                <div class="mb-1"><strong>Designation:</strong> {{ $employee->designation ?: '—' }}</div>
                <div class="mb-1"><strong>Manager:</strong> {{ $employee->manager?->name ?: '—' }}</div>
                <div><strong>Report Date:</strong> {{ $date }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-box h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Attendance Summary</h6>
            <div class="small">
                <div class="mb-1"><strong>Shift:</strong> {{ $report['shift']['name'] }}</div>
                <div class="mb-1"><strong>Check-in:</strong> {{ $report['attendance']['check_in_at'] ?? '—' }}</div>
                <div class="mb-1"><strong>Check-out:</strong> {{ $report['attendance']['check_out_at'] ?? '—' }}</div>
                <div class="mb-1"><strong>Status:</strong> <span class="text-uppercase fw-bold">{{ str_replace('_', ' ', $report['attendance']['status']) }}</span></div>
                <div class="mb-1"><strong>Break Duration:</strong> {{ $report['attendance']['total_break_minutes'] }} mins</div>
                <div class="mb-1"><strong>Net Working:</strong> {{ floor($report['attendance']['net_working_minutes'] / 60) }}h {{ $report['attendance']['net_working_minutes'] % 60 }}m</div>
                <div class="mb-1"><strong>Late Arrival:</strong> {{ $report['attendance']['late_minutes'] }} mins</div>
                <div><strong>Corrections:</strong> {{ $report['attendance']['corrections_count'] }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-box h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Daily Work &amp; Performance</h6>
            <div class="row g-1 small">
                <div class="col-6">Leads Assigned: <strong>{{ $report['work_summary']['leads_assigned'] }}</strong></div>
                <div class="col-6">Leads Contacted: <strong>{{ $report['work_summary']['leads_contacted'] }}</strong></div>
                <div class="col-6">Calls Logged: <strong>{{ $report['work_summary']['calls_logged'] }}</strong></div>
                <div class="col-6">Follow-ups Done: <strong>{{ $report['work_summary']['followups_completed'] }}</strong></div>
                <div class="col-6">Overdue Follow-ups: <strong>{{ $report['work_summary']['followups_overdue'] }}</strong></div>
                <div class="col-6">Meetings Done: <strong>{{ $report['work_summary']['meetings_completed'] }}</strong></div>
                <div class="col-6">Site Visits: <strong>{{ $report['work_summary']['site_visits'] }}</strong></div>
                <div class="col-6">Properties Added: <strong>{{ $report['work_summary']['properties_added'] }}</strong></div>
                <div class="col-6">Tasks Completed: <strong>{{ $report['work_summary']['tasks_completed'] }}</strong></div>
                <div class="col-6">Pending Tasks: <strong>{{ $report['work_summary']['tasks_pending'] }}</strong></div>
                <div class="col-6">Overdue Tasks: <strong>{{ $report['work_summary']['tasks_overdue'] }}</strong></div>
                <div class="col-6">Deals Closed: <strong>{{ $report['work_summary']['deals_closed'] }}</strong></div>
            </div>
        </div>
    </div>
</div>

<div class="card-box">
    <h6 class="fw-bold border-bottom pb-2 mb-3">Chronological Activity Timeline</h6>
    @forelse($report['timeline'] as $event)
        <div class="d-flex gap-3 border-bottom py-2 small">
            <span class="fw-bold text-primary text-nowrap" style="width:90px;">{{ $event['time'] }}</span>
            <span class="badge bg-light text-dark border text-uppercase">{{ $event['source'] }}</span>
            <span>{{ $event['description'] }}</span>
        </div>
    @empty
        <div class="text-muted small py-3">No recorded activities for this date.</div>
    @endforelse
</div>
@endsection
