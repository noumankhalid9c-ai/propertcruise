@extends('layouts.tenant')

@section('title', 'Shifts & Working Calendar')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-days text-primary me-2"></i>Shift &amp; Working Calendar</h4>
    <p class="text-muted small mb-0">Configure working hours, grace periods, break limits, idle thresholds, timezone, and holidays for {{ $tenant->name }}</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-box mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Create Shift Schedule</h6>
            <form method="POST" action="{{ route('workspace.attendance.shifts.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Shift Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Standard Day Shift" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Start Time</label>
                        <input type="time" name="start_time" class="form-control form-control-sm" value="09:00" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">End Time</label>
                        <input type="time" name="end_time" class="form-control form-control-sm" value="18:00" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Grace Period (mins)</label>
                        <input type="number" name="grace_period_minutes" class="form-control form-control-sm" value="15" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Half-Day Threshold (mins)</label>
                        <input type="number" name="half_day_threshold_minutes" class="form-control form-control-sm" value="240" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Max Break (mins)</label>
                        <input type="number" name="max_break_minutes" class="form-control form-control-sm" value="60" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Idle Threshold (mins)</label>
                        <input type="number" name="idle_threshold_minutes" class="form-control form-control-sm" value="15" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Timezone</label>
                    <input type="text" name="timezone" class="form-control form-control-sm" value="Asia/Karachi" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold d-block">Working Days</label>
                    @foreach(['mon','tue','wed','thu','fri','sat','sun'] as $day)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="working_days[]" value="{{ $day }}" {{ $day !== 'sun' ? 'checked' : '' }}>
                            <label class="form-check-label small text-uppercase">{{ $day }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex gap-3 mb-3 small">
                    <label><input type="checkbox" name="is_overnight" value="1"> Overnight</label>
                    <label><input type="checkbox" name="allow_wfh" value="1"> Allow WFH</label>
                    <label><input type="checkbox" name="is_default" value="1"> Default</label>
                </div>
                <button class="btn btn-primary btn-sm w-100 rounded-pill fw-bold">Save Shift</button>
            </form>
        </div>

        <div class="card-box">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Add Public Holiday</h6>
            <form method="POST" action="{{ route('workspace.attendance.holidays.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Holiday Title</label>
                    <input type="text" name="title" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Date</label>
                    <input type="date" name="holiday_date" class="form-control form-control-sm" required>
                </div>
                <button class="btn btn-outline-primary btn-sm w-100 rounded-pill fw-bold">Add Holiday</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-box mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Configured Shifts</h6>
            @forelse($shifts as $s)
                <div class="border rounded-3 p-3 mb-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $s->name }} @if($s->is_default)<span class="badge bg-primary">Default</span>@endif</strong>
                        <span>{{ substr($s->start_time,0,5) }} – {{ substr($s->end_time,0,5) }} ({{ $s->timezone }})</span>
                    </div>
                    <div class="text-muted mt-1">
                        Grace: {{ $s->grace_period_minutes }}m &bull; Max Break: {{ $s->max_break_minutes }}m &bull; Idle: {{ $s->idle_threshold_minutes }}m
                    </div>
                </div>
            @empty
                <div class="text-muted small">Default 09:00–18:00 (Asia/Karachi) shift is active automatically.</div>
            @endforelse
        </div>

        <div class="card-box">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Agency Holidays</h6>
            @forelse($holidays as $h)
                <div class="d-flex justify-content-between border-bottom py-2 small">
                    <strong>{{ $h->title }}</strong>
                    <span class="text-muted">{{ $h->holiday_date->format('d M Y') }}</span>
                </div>
            @empty
                <div class="text-muted small">No holidays added yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
