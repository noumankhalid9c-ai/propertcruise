@extends('layouts.admin')

@section('title', 'Global Attendance Oversight')

@section('content')
<div class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h4 class="fw-bold text-white mb-1"><i class="fa-solid fa-user-clock text-primary me-2"></i>Global Attendance &amp; Work Oversight</h4>
            <p class="text-secondary small mb-0">Platform-wide agency attendance summary for {{ $date }} (audited read-only view; tenant ownership preserved).</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm bg-dark text-white border-secondary">
            <button class="btn btn-primary btn-sm px-3">Load</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Agencies</div><div class="fs-4 fw-bold text-white">{{ $totals['agencies'] }}</div></div></div>
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Employees</div><div class="fs-4 fw-bold text-info">{{ $totals['employees'] }}</div></div></div>
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Present</div><div class="fs-4 fw-bold text-success">{{ $totals['present'] }}</div></div></div>
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Late</div><div class="fs-4 fw-bold text-warning">{{ $totals['late'] }}</div></div></div>
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Absent</div><div class="fs-4 fw-bold text-danger">{{ $totals['absent'] }}</div></div></div>
        <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-label">Activities Today</div><div class="fs-4 fw-bold text-primary">{{ $totals['activities'] }}</div></div></div>
    </div>

    <div class="table-responsive">
        <table class="table table-dark table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Agency</th>
                    <th>Total Staff</th>
                    <th>Present</th>
                    <th>Late</th>
                    <th>On Leave</th>
                    <th>Absent</th>
                    <th>Incomplete</th>
                    <th>CRM Activities</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td class="fw-bold text-white">{{ $r['agency']->name }} <span class="text-secondary small">({{ $r['agency']->agency_code }})</span></td>
                        <td>{{ $r['total_employees'] }}</td>
                        <td class="text-success fw-bold">{{ $r['present'] }}</td>
                        <td class="text-warning">{{ $r['late'] }}</td>
                        <td class="text-info">{{ $r['on_leave'] }}</td>
                        <td class="text-danger">{{ $r['absent'] }}</td>
                        <td>{{ $r['incomplete'] }}</td>
                        <td class="text-primary fw-bold">{{ $r['activities_today'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-4">No active agencies found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
