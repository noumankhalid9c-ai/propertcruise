<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Lead & Agency Performance Reports — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .stat-card { background: #131d31; border-radius: 12px; border: 1px solid #22324e; padding: 18px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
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
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/leads/distribution"><i class="fa-solid fa-diagram-project me-1"></i> Distribution</a></li>
                    <li class="nav-item"><a class="nav-link text-white active px-3" href="/admin/reports" style="color: #38bdf8 !important; font-weight: 700; border-bottom: 2px solid #38bdf8;"><i class="fa-solid fa-chart-line me-1"></i> Reports</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/reports/export-leads" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-download me-1"></i> Export All Leads CSV
                    </a>
                    <a href="/admin/reports/export-performance" class="btn btn-outline-light btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-file-csv me-1"></i> Export Performance CSV
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-chart-line text-primary me-2"></i>Global Lead Assignment & Agency Conversion Reports</h3>
                <div class="text-secondary small">Cross-agency conversion velocity, sales funnel efficiency, and SLA compliance metrics</div>
            </div>
            <div class="d-flex gap-2">
                <a href="/admin/reports/export-performance" class="btn btn-outline-info rounded-3 px-3">
                    <i class="fa-solid fa-file-csv me-1"></i> Export Agency CSV
                </a>
                <a href="/admin/reports/export-leads" class="btn btn-primary rounded-3 px-3 fw-bold">
                    <i class="fa-solid fa-download me-1"></i> Export Leads CSV
                </a>
            </div>
        </div>

        <!-- TOP METRICS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">TOTAL LEADS GENERATED</div>
                    <div class="fs-2 fw-bold text-white mt-1">{{ number_format($metrics['total_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">LEADS IN ACTIVE PIPELINE</div>
                    <div class="fs-2 fw-bold text-info mt-1">{{ number_format($metrics['in_progress_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">CLOSED DEALS (WON)</div>
                    <div class="fs-2 fw-bold text-success mt-1">{{ number_format($metrics['converted_leads']) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">UNASSIGNED POOL LEADS</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ number_format($metrics['unassigned_leads']) }}</div>
                </div>
            </div>
        </div>

        <!-- AGENCY PERFORMANCE MATRIX TABLE -->
        <div class="admin-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-trophy text-warning me-2"></i>Agency Conversion & Performance Scorecard</h5>
                    <div class="text-secondary small">Comparative analysis of how each B2B tenant processes distributed marketplace inquiries</div>
                </div>
                <a href="/admin/reports/export-performance" class="btn btn-outline-light btn-sm">
                    <i class="fa-solid fa-file-csv me-1"></i> Download Scorecard CSV
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Agency ID</th>
                            <th>Agency Name</th>
                            <th>City</th>
                            <th>Operational Status</th>
                            <th>Staff Count</th>
                            <th>Leads Received</th>
                            <th>Contacted Leads</th>
                            <th>Site Visits</th>
                            <th>Deals Won</th>
                            <th>Leads Lost</th>
                            <th>Conversion Rate (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($agencyPerformance as $row)
                            <tr>
                                <td><code class="text-info fw-bold">{{ $row['agency_code'] }}</code></td>
                                <td class="fw-bold text-white">
                                    <a href="/admin/agencies/{{ $row['agency_id'] }}" class="text-white text-decoration-none">
                                        {{ $row['name'] }}
                                    </a>
                                </td>
                                <td>{{ $row['city'] }}</td>
                                <td>
                                    @if($row['is_active'] && $row['status'] === 'active')
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Suspended</span>
                                    @endif
                                </td>
                                <td>{{ $row['total_users'] }}</td>
                                <td class="fw-bold text-warning">{{ $row['leads_received'] }}</td>
                                <td>{{ $row['leads_contacted'] }}</td>
                                <td>{{ $row['site_visits'] }}</td>
                                <td class="fw-bold text-success">{{ $row['deals_won'] }}</td>
                                <td class="text-danger">{{ $row['leads_lost'] }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px; background: #334155;">
                                            <div class="progress-bar bg-success" style="width: {{ min(100, $row['conversion_rate']) }}%;"></div>
                                        </div>
                                        <span class="fw-bold text-white small" style="min-width: 40px;">{{ $row['conversion_rate'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-secondary">No agencies available for reporting.</td>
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

