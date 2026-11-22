<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Platform Control Center — Propert Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 22px; transition: transform 0.15s ease; }
        .admin-card:hover { border-color: #475569; }
        .stat-card { background: #131d31; border-radius: 14px; border: 1px solid #22324e; padding: 18px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
        .badge-subtle-primary { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-subtle-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-subtle-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-subtle-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-subtle-info { background: rgba(6, 182, 212, 0.15); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.3); }
        .nav-link.active { color: #38bdf8 !important; font-weight: 700; border-bottom: 2px solid #38bdf8; }
        @keyframes livePulse {
            0% { opacity: 0.4; transform: scale(0.9); }
            50% { opacity: 1; transform: scale(1.2); }
            100% { opacity: 0.4; transform: scale(0.9); }
        }
        .live-dot {
            width: 8px;
            height: 8px;
            background-color: #22c55e;
            border-radius: 50%;
            display: inline-block;
            animation: livePulse 1.8s infinite ease-in-out;
        }
    </style>
</head>
<body>
    <!-- SUPER ADMIN GLOBAL NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white d-flex align-items-center" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2 fs-5"></i>PROPERT CRUISE
                <span class="badge bg-danger ms-2 fs-7 px-2 py-1">SUPER ADMIN</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-1">
                    <li class="nav-item">
                        <a class="nav-link text-white active px-3" href="/admin"><i class="fa-solid fa-gauge me-1"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/agencies"><i class="fa-solid fa-building me-1"></i> Agencies</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/leads"><i class="fa-solid fa-filter-circle-dollar me-1"></i> Global Leads</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/leads/distribution"><i class="fa-solid fa-diagram-project me-1"></i> Distribution</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/reports"><i class="fa-solid fa-chart-line me-1"></i> Reports</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/moderation"><i class="fa-solid fa-shield-halved me-1"></i> Moderation</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/agency-verification"><i class="fa-solid fa-building-circle-check me-1"></i> Verification</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary px-3" href="/admin/users"><i class="fa-solid fa-users me-1"></i> Users & Roles</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/leads/create" class="btn btn-warning btn-sm rounded-pill px-3 text-dark fw-bold">
                        <i class="fa-solid fa-plus-circle me-1"></i> Enter Lead
                    </a>
                    <a href="/admin/agencies/create" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-plus me-1"></i> Provision Agency
                    </a>
                    <a href="/" class="btn btn-outline-light btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-store me-1"></i> Public Site
                    </a>
                    <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <!-- HEADER TITLE & QUICK ACTIONS -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold text-white mb-1">Super Admin Platform Command Center</h3>
                <div class="text-secondary small">Comprehensive multi-tenant supervision, agency workspace cloning & global lead distribution</div>
            </div>

            <!-- LIVE DATE & TIME WIDGET -->
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-3 px-3 py-2 rounded-3 border border-secondary shadow-sm" style="background: rgba(30, 41, 59, 0.85); backdrop-filter: blur(8px);">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-regular fa-calendar-days text-primary fs-5"></i>
                        <div>
                            <div class="text-secondary text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">Current Date</div>
                            <div id="liveDateDisplay" class="fw-bold text-white small">{{ now()->format('l, d M Y') }}</div>
                        </div>
                    </div>
                    <div class="vr bg-secondary" style="height: 28px; opacity: 0.4;"></div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-regular fa-clock text-warning fs-5"></i>
                        <div>
                            <div class="text-secondary text-uppercase fw-bold d-flex align-items-center gap-1" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                                <span class="live-dot"></span>
                                Live Time
                            </div>
                            <div id="liveTimeDisplay" class="fw-bold text-warning font-monospace small">{{ now()->format('h:i:s A') }}</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <a href="/admin/agencies/create" class="btn btn-outline-primary btn-sm px-3 rounded-3">
                        <i class="fa-solid fa-copy me-1"></i> Clone Agency Workspace
                    </a>
                    <a href="/admin/reports/export-leads" class="btn btn-outline-secondary btn-sm px-3 rounded-3">
                        <i class="fa-solid fa-download me-1"></i> Export Leads CSV
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- QUICK WORKSPACE ACCESS BAR FOR ALL AGENCIES -->
        <div class="admin-card mb-4 py-3" style="background: linear-gradient(135deg, #131d31, #1e293b); border: 1px solid #3b82f6;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 p-2 bg-primary bg-opacity-25 text-primary">
                        <i class="fa-solid fa-arrow-up-right-from-square fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-white fs-6">Super Admin Workspace Access (All Agencies)</div>
                        <div class="small text-secondary">Instantly open any agency's operational CRM workspace or switch between tenants with complete platform authority.</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <select class="form-select form-select-sm bg-dark border-secondary text-white fw-bold" style="min-width: 280px;" onchange="if(this.value) window.location.href='/admin/agencies/' + this.value + '/workspace-access'">
                        <option value="">-- Choose Agency Workspace to Open --</option>
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}">
                                🏢 {{ $comp->name }} ({{ $comp->agency_code ?? ('PC-00' . $comp->id) }}) — {{ $comp->city ?? 'Lahore' }}
                            </option>
                        @endforeach
                    </select>
                    <a href="/workspace" class="btn btn-primary btn-sm px-3 fw-bold">
                        <i class="fa-solid fa-desktop me-1"></i> Open Default Workspace
                    </a>
                </div>
            </div>
        </div>

        <!-- 12 SUMMARY KPI CARDS REQUIRED IN SECTION 2 -->
        <div class="mb-4">
            <div class="text-uppercase text-secondary fw-bold small mb-2 tracking-wide"><i class="fa-solid fa-chart-pie me-1 text-primary"></i> Platform Core Performance Metrics (12 KPI Counters)</div>
            <div class="row g-3">
                <!-- 1. Total Agencies -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Total Agencies</div>
                        <div class="fs-3 fw-bold text-white mt-1">{{ number_format($stats['total_agencies']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-building text-primary me-1"></i> All Registered</div>
                    </div>
                </div>

                <!-- 2. Active Agencies -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Active Agencies</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ number_format($stats['active_agencies']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-circle-check text-success me-1"></i> Operational</div>
                    </div>
                </div>

                <!-- 3. Suspended Agencies -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Suspended Agencies</div>
                        <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($stats['suspended_agencies']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-ban text-danger me-1"></i> Access Restricted</div>
                    </div>
                </div>

                <!-- 4. Total Agency Users -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Total Agency Users</div>
                        <div class="fs-3 fw-bold text-info mt-1">{{ number_format($stats['total_agency_users']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-users text-info me-1"></i> Staff Members</div>
                    </div>
                </div>

                <!-- 5. Total Leads -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Total Leads</div>
                        <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($stats['total_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-filter-circle-dollar text-warning me-1"></i> Platform-Wide</div>
                    </div>
                </div>

                <!-- 6. Unassigned Leads -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Unassigned Leads</div>
                        <div class="fs-3 fw-bold text-secondary mt-1">{{ number_format($stats['unassigned_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-inbox text-secondary me-1"></i> Global Pool</div>
                    </div>
                </div>

                <!-- 7. Leads Assigned to Agencies -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Assigned to Agencies</div>
                        <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($stats['assigned_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-share-nodes text-primary me-1"></i> Distributed</div>
                    </div>
                </div>

                <!-- 8. Leads in Progress -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Leads in Progress</div>
                        <div class="fs-3 fw-bold text-info mt-1">{{ number_format($stats['in_progress_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-spinner text-info me-1"></i> Active Pipeline</div>
                    </div>
                </div>

                <!-- 9. Converted Leads -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Converted Leads</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ number_format($stats['converted_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-trophy text-success me-1"></i> Deals Closed</div>
                    </div>
                </div>

                <!-- 10. Lost Leads -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Lost Leads</div>
                        <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($stats['lost_leads']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-xmark text-danger me-1"></i> Unqualified/Lost</div>
                    </div>
                </div>

                <!-- 11. Total Properties -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Total Properties</div>
                        <div class="fs-3 fw-bold text-white mt-1">{{ number_format($stats['total_properties']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-hotel text-white me-1"></i> Listings Total</div>
                    </div>
                </div>

                <!-- 12. Total Transactions -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-card">
                        <div class="text-secondary small fw-semibold">Total Transactions</div>
                        <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($stats['total_transactions']) }}</div>
                        <div class="text-muted small mt-1"><i class="fa-solid fa-file-invoice-dollar text-warning me-1"></i> Deals Won</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- REGISTERED AGENCIES OVERVIEW -->
            <div class="col-xl-7">
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-building text-primary me-2"></i>Agency Workspaces</h5>
                            <div class="text-secondary small">Real estate agencies managed under Propert Cruise</div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="/admin/agencies" class="btn btn-outline-light btn-sm rounded-3">View All Agencies</a>
                            <a href="/admin/agencies/create" class="btn btn-primary btn-sm rounded-3 fw-bold">
                                <i class="fa-solid fa-plus me-1"></i> New Agency
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Agency ID</th>
                                    <th>Agency Name</th>
                                    <th>City</th>
                                    <th>Owner</th>
                                    <th>Staff</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($companies as $comp)
                                    <tr>
                                        <td><code class="text-info fw-bold">{{ $comp->agency_code ?? ('PC-00' . $comp->id) }}</code></td>
                                        <td>
                                            <a href="/admin/agencies/{{ $comp->id }}" class="fw-bold text-white text-decoration-none">
                                                {{ $comp->name }}
                                            </a>
                                            <div class="small text-secondary" style="font-size: 0.75rem;">{{ $comp->slug }}.propertcruise.test</div>
                                        </td>
                                        <td>{{ $comp->city ?? 'Lahore' }}</td>
                                        <td>{{ $comp->owner?->name ?? 'Administrator' }}</td>
                                        <td><span class="badge bg-secondary">{{ $comp->users_count }} Staff</span></td>
                                        <td>
                                            @if($comp->is_active && $comp->status === 'active')
                                                <span class="badge badge-subtle-success">Active</span>
                                            @else
                                                <span class="badge badge-subtle-danger">Suspended</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="/admin/agencies/{{ $comp->id }}" class="btn btn-outline-light btn-sm" title="View Agency Details">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <a href="/admin/agencies/{{ $comp->id }}/workspace-access" class="btn btn-outline-info btn-sm" title="Inspect Workspace">
                                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-secondary">No agencies registered yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RECENT GLOBAL LEADS -->
            <div class="col-xl-5">
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-filter-circle-dollar text-warning me-2"></i>Recent Leads</h5>
                            <div class="text-secondary small">Direct marketplace and manually entered leads</div>
                        </div>
                        <a href="/admin/leads" class="btn btn-outline-light btn-sm rounded-3">View All Leads</a>
                    </div>

                    @forelse($recentLeads as $lead)
                        <div class="p-3 mb-2 rounded-3 border border-secondary" style="background: rgba(255,255,255,0.02);">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <span class="fw-bold text-white">{{ $lead->customer_name }}</span>
                                    <code class="text-info small ms-2">{{ $lead->lead_code }}</code>
                                </div>
                                <span class="badge {{ $lead->company ? 'badge-subtle-primary' : 'badge-subtle-warning' }}">
                                    {{ $lead->company ? $lead->company->name : 'Unassigned Pool' }}
                                </span>
                            </div>
                            <div class="small text-secondary mb-2">
                                <i class="fa-solid fa-phone me-1"></i> {{ $lead->phone }} •
                                <i class="fa-solid fa-location-dot ms-1 me-1"></i> {{ $lead->preferred_society ?? $lead->preferred_city ?? 'Lahore' }} •
                                PKR {{ number_format($lead->budget ?? $lead->budget_max ?? 0) }}
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-dark border border-secondary text-capitalize">{{ str_replace('_', ' ', $lead->status?->value ?? (string)$lead->status) }}</span>
                                <a href="/admin/leads/{{ $lead->id }}" class="btn btn-outline-warning btn-sm py-0 px-2 fs-7">
                                    Manage Lead <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-secondary">
                            <i class="fa-solid fa-inbox fs-3 mb-2"></i>
                            <div>No leads entered yet. <a href="/admin/leads/create" class="text-warning">Enter a lead</a>.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateDashboardLiveClock() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
            const dateStr = now.toLocaleDateString(undefined, dateOptions);
            const timeStr = now.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

            const dateEl = document.getElementById('liveDateDisplay');
            const timeEl = document.getElementById('liveTimeDisplay');
            if (dateEl) dateEl.textContent = dateStr;
            if (timeEl) timeEl.textContent = timeStr;
        }
        setInterval(updateDashboardLiveClock, 1000);
        updateDashboardLiveClock();
    </script>
</body>
</html>
