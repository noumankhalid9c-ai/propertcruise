@extends('layouts.tenant')

@section('title', 'Employee Attendance & Performance Reports')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-chart-line text-primary me-2"></i>Agency Work, Attendance &amp; Analytics Reports</h4>
        <p class="text-muted small mb-0">Date-wise graphs, lead assignments, and requirement activity for <strong>{{ $tenant->name }}</strong></p>
    </div>
    <a href="{{ route('workspace.attendance.reports', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-success btn-sm rounded-pill px-3 fw-bold">
        <i class="fa-solid fa-file-csv me-1"></i> Export CSV
    </a>
</div>

<form method="GET" class="card-box p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Report Type</label>
            <select name="mode" class="form-select form-select-sm">
                <option value="daily" {{ $mode === 'daily' ? 'selected' : '' }}>Daily</option>
                <option value="weekly" {{ $mode === 'weekly' ? 'selected' : '' }}>Weekly</option>
                <option value="monthly" {{ $mode === 'monthly' ? 'selected' : '' }}>Monthly</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-muted">Employee</label>
            <select name="employee_id" class="form-select form-select-sm">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ (string) request('employee_id') === (string) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary btn-sm w-100 fw-bold">Apply Date Filter</button>
        </div>
    </div>
</form>

<!-- GRAPHS ROW -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card-box h-100">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-chart-area text-primary me-2"></i>Date-Wise Daily Activity Graph ({{ $startDate }} to {{ $endDate }})</h6>
            <canvas id="dailyActivityChart" height="135"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-box h-100">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-users-gear text-success me-2"></i>Employee Workload (Leads, Requirements &amp; Tasks)</h6>
            <canvas id="employeeWorkloadChart" height="185"></canvas>
        </div>
    </div>
</div>

<!-- DATE-WISE DAILY BREAKDOWN -->
<div class="card-box mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Date-Wise Results Breakdown</h6>
    <div class="table-responsive" style="max-height:320px;">
        <table class="table table-sm table-hover align-middle mb-0 text-center">
            <thead class="table-light sticky-top">
                <tr>
                    <th>Date</th>
                    <th>Present Staff</th>
                    <th>Late</th>
                    <th>Leads Worked</th>
                    <th>Requirements Filled</th>
                    <th>Req Comments</th>
                    <th>Tasks Done</th>
                    <th>Deals Closed</th>
                </tr>
            </thead>
            <tbody>
                @forelse(array_reverse($analytics['daily_series']) as $day)
                    <tr>
                        <td class="fw-semibold">{{ $day['date'] }}</td>
                        <td class="text-success fw-bold">{{ $day['present_count'] }}</td>
                        <td class="text-warning">{{ $day['late_count'] }}</td>
                        <td class="text-primary fw-bold">{{ $day['leads_worked'] }}</td>
                        <td class="text-info fw-bold">{{ $day['requirements_filled'] }}</td>
                        <td>{{ $day['requirement_comments'] }}</td>
                        <td>{{ $day['tasks_completed'] }}</td>
                        <td class="fw-bold">{{ $day['deals_closed'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No daily data in range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- WHO IS WORKING ON WHICH LEADS & WHO FILLED REQUIREMENTS -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card-box h-100">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-filter-circle-dollar text-warning me-2"></i>Who Is Working On Which Leads</h6>
            <div class="table-responsive" style="max-height:300px;">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Lead</th>
                            <th>Working User</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($analytics['lead_assignments'] as $lead)
                            <tr>
                                <td class="small text-muted text-nowrap">{{ $lead->created_at?->format('d M Y') }}</td>
                                <td><strong class="text-primary">{{ $lead->lead_code }}</strong><div class="small text-muted">{{ $lead->customer_name }}</div></td>
                                <td class="fw-semibold">{{ $lead->assignedAgent?->name ?? 'Unassigned' }}</td>
                                <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ $lead->status?->value ?? 'new' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No leads in this date range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-box h-100">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-clipboard-list text-info me-2"></i>Who Filled &amp; Worked On Requirements</h6>
            <div class="table-responsive" style="max-height:300px;">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Property</th>
                            <th>Requirement</th>
                            <th>Filled / Worked By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($analytics['requirement_work'] as $req)
                            <tr>
                                <td class="small text-muted text-nowrap">{{ ($req->requirement_updated_at ?? $req->updated_at)?->format('d M Y') }}</td>
                                <td class="small fw-semibold">{{ $req->phase ?: '-' }} {{ $req->block ?: '' }} {{ $req->plot_no ?: '' }}</td>
                                <td class="small">{{ $req->requirements }}</td>
                                <td>
                                    <span class="fw-semibold text-primary">{{ $req->requirementUpdatedBy?->name ?? 'Team' }}</span>
                                    <div class="small text-muted">{{ $req->requirement_status ?: 'Open' }} &bull; {{ $req->requirement_comments_count }} logs</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No requirements filled in this date range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- EMPLOYEE PERIOD SUMMARY -->
<div class="card-box">
    <h6 class="fw-bold mb-3">Employee Attendance &amp; Performance Summary ({{ $startDate }} to {{ $endDate }})</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Employee</th>
                    <th>Present</th>
                    <th>Late</th>
                    <th>Half Day</th>
                    <th>Leave</th>
                    <th>Absent</th>
                    <th>Attendance %</th>
                    <th>Work Hrs</th>
                    <th>Break Hrs</th>
                    <th>Tasks Done</th>
                    <th>Leads</th>
                    <th>Deals Closed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($periodRows as $r)
                    <tr>
                        <td>
                            <a href="{{ route('workspace.attendance.daily_report', $r['user']->id) }}" class="fw-bold text-decoration-none">
                                {{ $r['user']->name }}
                            </a>
                        </td>
                        <td>{{ $r['present_days'] }}</td>
                        <td>{{ $r['late_days'] }}</td>
                        <td>{{ $r['half_days'] }}</td>
                        <td>{{ $r['leave_days'] }}</td>
                        <td>{{ $r['absent_days'] }}</td>
                        <td class="fw-bold text-primary">{{ $r['attendance_percentage'] }}%</td>
                        <td>{{ $r['total_working_hours'] }}h</td>
                        <td>{{ $r['total_break_hours'] }}h</td>
                        <td>{{ $r['tasks_completed'] }}</td>
                        <td>{{ $r['leads_handled'] }}</td>
                        <td>{{ $r['deals_closed'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center text-muted py-4">No records for selected period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    Chart.defaults.color = '#cbd5e1';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.08)';
    const dailySeries = @json($analytics['daily_series']);
    const empSeries = @json($analytics['employee_series']);

    new Chart(document.getElementById('dailyActivityChart'), {
        type: 'line',
        data: {
            labels: dailySeries.map(d => d.label),
            datasets: [
                { label: 'Present Staff', data: dailySeries.map(d => d.present_count), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.12)', tension: 0.3, fill: true },
                { label: 'Leads Worked', data: dailySeries.map(d => d.leads_worked), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.12)', tension: 0.3, fill: true },
                { label: 'Requirements Filled', data: dailySeries.map(d => d.requirements_filled), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.12)', tension: 0.3, fill: true },
                { label: 'Tasks Done', data: dailySeries.map(d => d.tasks_completed), borderColor: '#8b5cf6', tension: 0.3 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('employeeWorkloadChart'), {
        type: 'bar',
        data: {
            labels: empSeries.map(e => e.name),
            datasets: [
                { label: 'Leads', data: empSeries.map(e => e.leads_handled), backgroundColor: '#0284c7' },
                { label: 'Requirements', data: empSeries.map(e => e.requirements_filled), backgroundColor: '#f59e0b' },
                { label: 'Comments', data: empSeries.map(e => e.requirement_comments), backgroundColor: '#06b6d4' },
                { label: 'Tasks', data: empSeries.map(e => e.tasks_completed), backgroundColor: '#10b981' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
</script>
@endpush
