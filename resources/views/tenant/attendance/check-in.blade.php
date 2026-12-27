@extends('layouts.tenant')

@section('title', 'Mark Attendance')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-lg-6">
        <div class="card-box text-center">
            <div class="mb-3">
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold">
                    <i class="fa-solid fa-sun me-1"></i> Daily Check-In
                </span>
            </div>

            <h2 class="fw-extrabold text-dark mb-1">Good Morning — Mark Your Attendance</h2>
            <p class="text-muted small mb-4">Please check in to start your workday in <strong>{{ $tenant->name }}</strong>.</p>

            <div class="bg-light rounded-4 p-4 text-start mb-4 border">
                <div class="row g-3 small">
                    <div class="col-6">
                        <div class="text-muted">Employee Name</div>
                        <div class="fw-bold text-dark">{{ $user->name }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Employee ID</div>
                        <div class="fw-bold text-dark">{{ $user->employee_id ?: 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Agency Name</div>
                        <div class="fw-bold text-dark">{{ $tenant->name }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Assigned Shift</div>
                        <div class="fw-bold text-dark">{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }} – {{ substr($shift->end_time, 0, 5) }})</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Current Date</div>
                        <div class="fw-bold text-dark">{{ $localNow->format('l, d M Y') }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Current Time ({{ $timezone }})</div>
                        <div class="fw-bold text-primary font-monospace" id="checkInClock">{{ $localNow->format('h:i:s A') }}</div>
                    </div>
                </div>
            </div>

            @if($todayAttendance && $todayAttendance->check_in_at)
                <div class="alert alert-success rounded-3">
                    <i class="fa-solid fa-circle-check me-1"></i>
                    Already checked in today at <strong>{{ $todayAttendance->check_in_at->copy()->setTimezone($timezone)->format('h:i A') }}</strong>
                    ({{ strtoupper(str_replace('_', ' ', $todayAttendance->status)) }}).
                </div>
                <a href="/workspace" class="btn btn-primary rounded-pill px-4 fw-bold">Go to Workspace</a>
                <a href="{{ route('workspace.attendance.my') }}" class="btn btn-outline-secondary rounded-pill px-4 ms-2">My Attendance</a>
            @else
                <form method="POST" action="{{ route('workspace.attendance.checkin') }}">
                    @csrf
                    @if($shift->allow_wfh)
                        <div class="form-check d-inline-block mb-3">
                            <input class="form-check-input" type="checkbox" name="is_work_from_home" value="1" id="wfhCheck">
                            <label class="form-check-label small fw-semibold" for="wfhCheck">Working From Home (WFH)</label>
                        </div>
                    @endif
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm">
                            <i class="fa-solid fa-fingerprint me-2"></i> Check In Now
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    setInterval(() => {
        const el = document.getElementById('checkInClock');
        if (!el) return;
        el.textContent = new Date().toLocaleTimeString('en-US', { timeZone: @json($timezone), hour12: true });
    }, 1000);
</script>
@endpush
