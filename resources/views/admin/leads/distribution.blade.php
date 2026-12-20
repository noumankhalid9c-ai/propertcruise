<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Distribution & Agency Workload — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
        .stat-card { background: #131d31; border-radius: 12px; border: 1px solid #22324e; padding: 18px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto ms-4 gap-1">
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin"><i class="fa-solid fa-gauge me-1"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/agencies"><i class="fa-solid fa-building me-1"></i> Agencies</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/leads"><i class="fa-solid fa-filter-circle-dollar me-1"></i> Global Leads</a></li>
                    <li class="nav-item"><a class="nav-link text-white active px-3" href="/admin/leads/distribution" style="color: #38bdf8 !important; font-weight: 700; border-bottom: 2px solid #38bdf8;"><i class="fa-solid fa-diagram-project me-1"></i> Distribution</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/reports"><i class="fa-solid fa-chart-line me-1"></i> Reports</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/leads/create" class="btn btn-warning btn-sm rounded-pill px-3 text-dark fw-bold">
                        <i class="fa-solid fa-plus me-1"></i> Enter Lead
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-diagram-project text-info me-2"></i>Central Lead Distribution & Capacity</h3>
                <div class="text-secondary small">Monitor agency lead workloads, conversion efficiency, and unassigned inventory</div>
            </div>
            <div class="d-flex gap-2">
                <a href="/admin/leads/history" class="btn btn-outline-light rounded-3 px-3">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Assignment History
                </a>
            </div>
        </div>

        <!-- KPI SUMMARY -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">TOTAL LEADS</div>
                    <div class="fs-2 fw-bold text-white mt-1">{{ number_format($metrics['total_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">UNASSIGNED POOL</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ number_format($metrics['unassigned_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">ASSIGNED TO AGENCIES</div>
                    <div class="fs-2 fw-bold text-primary mt-1">{{ number_format($metrics['assigned_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">OVERALL CONVERSION RATE</div>
                    @php
                        $rate = $metrics['total_leads'] > 0 ? round(($metrics['converted_leads'] / $metrics['total_leads']) * 100, 1) : 0;
                    @endphp
                    <div class="fs-2 fw-bold text-success mt-1">{{ $rate }}%</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- AGENCY WORKLOAD AND PERFORMANCE -->
            <div class="col-xl-8">
                <div class="admin-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-building text-primary me-2"></i>Agency Distribution Benchmarks</h5>
                        <span class="badge bg-secondary">Real-Time Routing Analysis</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Agency Name</th>
                                    <th>City</th>
                                    <th>Staff</th>
                                    <th>Received</th>
                                    <th>Contacted</th>
                                    <th>Site Visits</th>
                                    <th>Won</th>
                                    <th>Lost</th>
                                    <th>Conv. Rate</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($agencyPerformance as $perf)
                                    <tr>
                                        <td>
                                            <a href="/admin/agencies/{{ $perf['agency_id'] }}" class="fw-bold text-white text-decoration-none">
                                                {{ $perf['name'] }}
                                            </a>
                                            <div class="small text-secondary" style="font-size: 0.7rem;"><code>{{ $perf['agency_code'] }}</code></div>
                                        </td>
                                        <td>{{ $perf['city'] }}</td>
                                        <td>{{ $perf['total_users'] }}</td>
                                        <td class="fw-bold text-warning">{{ $perf['leads_received'] }}</td>
                                        <td>{{ $perf['leads_contacted'] }}</td>
                                        <td>{{ $perf['site_visits'] }}</td>
                                        <td class="fw-bold text-success">{{ $perf['deals_won'] }}</td>
                                        <td class="text-danger">{{ $perf['leads_lost'] }}</td>
                                        <td>
                                            <span class="badge {{ $perf['conversion_rate'] > 15 ? 'bg-success' : 'bg-primary' }}">
                                                {{ $perf['conversion_rate'] }}%
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="/admin/leads?company_id={{ $perf['agency_id'] }}" class="btn btn-outline-info btn-sm">
                                                Leads
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-4 text-secondary">No agencies enrolled yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- UNASSIGNED LEADS QUEUE -->
            <div class="col-xl-4">
                <div class="admin-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-inbox text-warning me-2"></i>Unassigned Queue</h5>
                        <span class="badge bg-warning text-dark">{{ $metrics['unassigned_leads'] }} Pending</span>
                    </div>

                    @forelse($unassignedLeads as $uLead)
                        <div class="p-3 mb-2 rounded border border-secondary" style="background: rgba(255,255,255,0.02);">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-white">{{ $uLead->customer_name }}</span>
                                <code class="text-warning small">{{ $uLead->lead_code }}</code>
                            </div>
                            <div class="small text-secondary mb-2">
                                <i class="fa-solid fa-location-dot me-1"></i> {{ $uLead->preferred_society ?? $uLead->preferred_city ?? 'Lahore' }} •
                                PKR {{ number_format($uLead->budget ?? $uLead->budget_max ?? 0) }}
                            </div>
                            <a href="/admin/leads/{{ $uLead->id }}" class="btn btn-warning btn-sm py-1 px-3 fw-bold text-dark w-100">
                                <i class="fa-solid fa-share me-1"></i> Route to Agency
                            </a>
                        </div>
                    @empty
                        <div class="text-center py-4 text-secondary">
                            <i class="fa-solid fa-circle-check fs-2 text-success mb-2"></i>
                            <div>All leads have been distributed to agencies!</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- RECENT ASSIGNMENT AUDIT LOG -->
        <div class="admin-card">
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-clock-rotate-left text-info me-2"></i>Recent Distribution History</h5>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Lead Code & Client</th>
                            <th>From Agency</th>
                            <th>To Agency</th>
                            <th>Assigned By</th>
                            <th>Type</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAssignments as $assign)
                            <tr>
                                <td>{{ $assign->created_at->format('M d, H:i') }}</td>
                                <td>
                                    <a href="/admin/leads/{{ $assign->lead_id }}" class="text-info fw-bold text-decoration-none">
                                        <code>{{ $assign->lead?->lead_code }}</code>
                                    </a>
                                    <div class="small text-secondary">{{ $assign->lead?->customer_name }}</div>
                                </td>
                                <td>{{ $assign->fromCompany?->name ?? 'Global Pool' }}</td>
                                <td class="fw-bold text-primary">{{ $assign->toCompany?->name ?? 'Global Pool' }}</td>
                                <td>{{ $assign->assignedBy?->name ?? 'Super Admin' }}</td>
                                <td><span class="badge bg-secondary text-uppercase" style="font-size: 0.7rem;">{{ $assign->assignment_type }}</span></td>
                                <td class="small text-light">{{ $assign->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-3 text-secondary">No recent assignment history.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

