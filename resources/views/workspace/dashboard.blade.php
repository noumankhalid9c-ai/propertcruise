<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $company->name }} — Agency CRM & Operating Platform | Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pc-navy: #0b1120;
            --pc-navy-dark: #070b14;
            --pc-surface: #131d31;
            --pc-card: #182235;
            --pc-border: #25334d;
            --pc-gold: #f59e0b;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--pc-navy); color: #f8fafc; }
        .sidebar { background: linear-gradient(180deg, #070b14 0%, #0b1222 100%); border-right: 1px solid var(--pc-border); min-height: 100vh; color: #94a3b8; }
        .sidebar .nav-link { color: #94a3b8; font-weight: 600; border-radius: 10px; margin-bottom: 4px; padding: 10px 14px; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.06); color: #fff; }
        .sidebar .nav-link.active { background: linear-gradient(90deg, rgba(2,132,199,0.22), rgba(2,132,199,0.06)); color: #fff; border-left: 3px solid #38bdf8; }
        .kanban-col { background: #0f172a; border: 1px solid var(--pc-border); border-radius: 12px; min-width: 280px; max-width: 280px; padding: 16px; display: flex; flex-direction: column; }
        .kanban-card { background: var(--pc-card); color: #f8fafc; border-radius: 10px; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.25); margin-bottom: 12px; cursor: grab; transition: all 0.2s; border-left: 4px solid #f59e0b; }
        .kanban-card:hover { transform: translateY(-2px); box-shadow: 0 8px 15px -3px rgba(0,0,0,0.35); }
        .kpi-card { background: var(--pc-card); color: #f8fafc; border-radius: 16px; border: 1px solid var(--pc-border); padding: 20px; }
        .text-muted { color: #94a3b8 !important; }
        .text-secondary { color: #cbd5e1 !important; }
        .text-dark:not(.badge):not(.btn) { color: #f8fafc !important; }
        .bg-light:not(.badge) { background-color: #0f172a !important; color: #e2e8f0 !important; border-color: var(--pc-border) !important; }
        .bg-white:not(.badge) { background-color: var(--pc-card) !important; color: #f8fafc !important; }
        .border { border-color: var(--pc-border) !important; }
        .table { --bs-table-color: #e2e8f0; --bs-table-bg: transparent; --bs-table-border-color: var(--pc-border); color: #e2e8f0; }
        .table-light, .table thead.table-light th { background-color: #0f172a !important; color: #fbbf24 !important; border-color: var(--pc-border) !important; }
        .form-control, .form-select { background-color: #070b14 !important; border-color: var(--pc-border) !important; color: #f8fafc !important; }
    </style>
</head>
<body>
    @if(session('super_admin_inspecting_agency_id') || (!empty($isSuperAdmin) && $isSuperAdmin))
        <div class="alert alert-warning py-2 px-4 mb-0 rounded-0 border-bottom border-warning shadow-sm sticky-top" style="background: #fef08a; color: #854d0e; z-index: 1050;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-danger text-uppercase px-2 py-1"><i class="fa-solid fa-crown me-1"></i> SUPER ADMIN INSPECTION MODE</span>
                    <span class="small fw-bold">Active Agency Workspace:</span>

                    @if(isset($allAgencies) && $allAgencies->count() > 0)
                        <!-- 1-CLICK AGENCY WORKSPACE SWITCHER -->
                        <div class="d-inline-flex align-items-center gap-1">
                            <select class="form-select form-select-sm fw-bold border-dark bg-white shadow-sm" style="min-width: 300px;" onchange="if(this.value) window.location.href='/admin/agencies/' + this.value + '/workspace-access'">
                                @foreach($allAgencies as $ag)
                                    <option value="{{ $ag->id }}" {{ $ag->id === $company->id ? 'selected' : '' }}>
                                        🏢 {{ $ag->name }} ({{ $ag->agency_code ?? ('PC-00' . $ag->id) }}) — {{ $ag->city }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="badge bg-dark text-white small" title="Total active agencies">{{ $allAgencies->count() }} Agencies</span>
                        </div>
                    @else
                        <strong>{{ $company->name }}</strong> ({{ $company->agency_code ?? ('PC-00' . $company->id) }})
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/agencies/{{ $company->id }}" class="btn btn-outline-dark btn-sm rounded-pill fw-bold" title="View Agency Credentials & Management">
                        <i class="fa-solid fa-key me-1"></i> Agency Credentials
                    </a>
                    <a href="/workspace/exit-inspection" class="btn btn-dark btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Return to Super Admin Console
                    </a>
                </div>
            </div>
        </div>
    @endif
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-md-2 sidebar p-4 d-flex flex-column">
                <a href="/" class="text-white text-decoration-none fs-5 fw-extrabold mb-4">
                    <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY CRUISE
                </a>

                <div class="bg-white bg-opacity-10 p-3 rounded-3 mb-4">
                    <h6 class="fw-bold text-white mb-0">{{ $company->name }}</h6>
                    <span class="badge bg-primary text-uppercase" style="font-size: 0.65rem;">Premium Agency Plan</span>
                    <div class="text-white-50 mt-1" style="font-size: 0.75rem;"><i class="fa-solid fa-location-dot me-1"></i> DHA Lahore</div>
                </div>

                <ul class="nav flex-column mb-auto">
                    <li class="nav-item"><a class="nav-link active" href="/workspace"><i class="fa-solid fa-gauge-high me-2"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/leads"><i class="fa-solid fa-filter-circle-dollar me-2"></i> Global Leads</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/leads/distribution"><i class="fa-solid fa-diagram-project me-2"></i> Distribution</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/leads/history"><i class="fa-solid fa-timeline me-2"></i> Lead History</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/inventory"><i class="fa-solid fa-boxes-stacked me-2"></i> Inventory Bank</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/requirements"><i class="fa-solid fa-clipboard-list me-2"></i> Requirements</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/parser"><i class="fa-solid fa-wand-magic-sparkles me-2"></i> Magic Tool</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/attendance/my"><i class="fa-solid fa-fingerprint me-2"></i> My Attendance</a></li>
                    @if(auth()->user()->isCompanyAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('employees.attendance.view') || auth()->user()->hasPermission('employees.attendance.manage'))
                        <li class="nav-item"><a class="nav-link" href="/workspace/attendance/today"><i class="fa-solid fa-tower-broadcast me-2"></i> Today's Attendance</a></li>
                        <li class="nav-item"><a class="nav-link" href="/workspace/attendance/reports"><i class="fa-solid fa-chart-line me-2"></i> Employee Reports</a></li>
                        <li class="nav-item"><a class="nav-link" href="/workspace/attendance/shifts"><i class="fa-solid fa-calendar-days me-2"></i> Shifts &amp; Calendar</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link" href="/workspace/attendance/leaves"><i class="fa-solid fa-plane-departure me-2"></i> Leaves</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/attendance/corrections"><i class="fa-solid fa-clock-rotate-left me-2"></i> Corrections</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/users"><i class="fa-solid fa-users me-2"></i> Employees</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace/roles"><i class="fa-solid fa-shield-halved me-2"></i> Roles &amp; Permissions</a></li>
                    <li class="nav-item mt-2 pt-2 border-top border-secondary"><a class="nav-link small" data-bs-toggle="tab" href="#tab-kanban"><i class="fa-solid fa-table-columns me-2"></i> Sales Pipeline</a></li>
                    <li class="nav-item"><a class="nav-link small" data-bs-toggle="tab" href="#tab-properties"><i class="fa-solid fa-house me-2"></i> Properties</a></li>
                    <li class="nav-item"><a class="nav-link small" data-bs-toggle="tab" href="#tab-deals"><i class="fa-solid fa-handshake me-2"></i> Transactions</a></li>
                    <li class="nav-item"><a class="nav-link small" data-bs-toggle="tab" href="#tab-finance"><i class="fa-solid fa-chart-line me-2"></i> Accounting &amp; P&amp;L</a></li>
                    <li class="nav-item"><a class="nav-link small" data-bs-toggle="tab" href="#tab-ai"><i class="fa-solid fa-wand-magic-sparkles me-2 text-warning"></i> AI Copywriter</a></li>
                </ul>

                <hr class="text-white-50">
                <div class="d-grid gap-2">
                    <a href="/properties" class="btn btn-outline-light btn-sm rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Marketplace</a>
                    <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out</a>
                </div>
            </div>

            <!-- MAIN CONTENT AREA -->
            <div class="col-md-10 p-4">
                <!-- TOP HEADER -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold text-dark mb-1">Agency Operating Platform</h3>
                        <p class="text-muted small mb-0">Managing leads, sales pipeline, inventory, commissions, and staff operations.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm rounded-3 fw-bold" onclick="alert('Exporting full audit & performance logs...')">
                            <i class="fa-solid fa-download me-1"></i> Export Reports
                        </button>
                        <button class="btn btn-primary btn-sm rounded-3 fw-bold" onclick="alert('Simulating Lead Distribution: Received 1 new verified buyer lead for DHA Phase 6!')">
                            <i class="fa-solid fa-plus me-1"></i> Simulate Inbound Lead
                        </button>
                    </div>
                </div>

                <!-- KPI CARDS -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="kpi-card shadow-sm">
                            <div class="text-muted small fw-bold">MONTHLY LEADS ALLOCATION</div>
                            <div class="d-flex justify-content-between align-items-end mt-2">
                                <div class="fs-3 fw-bold text-dark">12 <span class="fs-6 text-muted">/ 75 Quota</span></div>
                                <span class="badge bg-success-subtle text-success">Healthy Quota</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-card shadow-sm">
                            <div class="text-muted small fw-bold">ACTIVE PROPERTIES INVENTORY</div>
                            <div class="d-flex justify-content-between align-items-end mt-2">
                                <div class="fs-3 fw-bold text-primary">{{ $properties->count() }} <span class="fs-6 text-muted">/ 250 Limit</span></div>
                                <span class="badge bg-primary-subtle text-primary">Public & Private</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-card shadow-sm">
                            <div class="text-muted small fw-bold">STAFF ACCOUNTS ACTIVE</div>
                            <div class="d-flex justify-content-between align-items-end mt-2">
                                <div class="fs-3 fw-bold text-dark">{{ $staff->count() }} <span class="fs-6 text-muted">/ 15 Staff Quota</span></div>
                                <span class="badge bg-info-subtle text-info">Agents & Managers</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="kpi-card shadow-sm">
                            <div class="text-muted small fw-bold">CLOSED SALES VOLUME</div>
                            <div class="d-flex justify-content-between align-items-end mt-2">
                                <div class="fs-3 fw-bold text-success">PKR {{ number_format($deals->sum('deal_value')) }}</div>
                                <span class="badge bg-success-subtle text-success">{{ $deals->count() }} Closed Won</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- AGENCY WORK ANALYTICS & GRAPHS (DATE-WISE) -->
                <div class="kpi-card shadow-sm mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-chart-line text-primary me-2"></i>Agency Daily Activity, Leads &amp; Requirements Report</h5>
                            <div class="small text-muted">Filter date-wise to see attendance, who is working on which leads, and who filled requirements</div>
                        </div>
                        <form method="GET" action="/workspace" class="d-flex flex-wrap gap-2 align-items-center">
                            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm" style="width:auto;">
                            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm" style="width:auto;">
                            <select name="employee_id" class="form-select form-select-sm" style="width:auto;">
                                <option value="">All Employees</option>
                                @foreach($staff as $emp)
                                    <option value="{{ $emp->id }}" {{ (string) request('employee_id') === (string) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary btn-sm fw-bold px-3">Filter</button>
                            <a href="/workspace/attendance/reports" class="btn btn-outline-secondary btn-sm">Full Reports</a>
                        </form>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-lg-7">
                            <div class="border rounded-3 p-3 bg-light h-100">
                                <div class="small fw-bold text-dark mb-2">Date-Wise Daily Activity ({{ $startDate }} to {{ $endDate }})</div>
                                <canvas id="wsDailyChart" height="125"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="border rounded-3 p-3 bg-light h-100">
                                <div class="small fw-bold text-dark mb-2">Employee Workload Breakdown</div>
                                <canvas id="wsEmployeeChart" height="170"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="small fw-bold text-dark mb-2"><i class="fa-solid fa-calendar-day text-primary me-1"></i> Date-Wise Results</div>
                                <div class="table-responsive" style="max-height:220px;">
                                    <table class="table table-sm mb-0 text-center small">
                                        <thead class="table-light"><tr><th>Date</th><th>Staff</th><th>Leads</th><th>Reqs</th><th>Tasks</th></tr></thead>
                                        <tbody>
                                            @foreach(array_reverse($analytics['daily_series']) as $d)
                                                <tr>
                                                    <td class="text-nowrap">{{ $d['label'] }}</td>
                                                    <td class="text-success fw-bold">{{ $d['present_count'] }}</td>
                                                    <td class="text-primary fw-bold">{{ $d['leads_worked'] }}</td>
                                                    <td class="text-warning fw-bold">{{ $d['requirements_filled'] }}</td>
                                                    <td>{{ $d['tasks_completed'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="small fw-bold text-dark mb-2"><i class="fa-solid fa-filter-circle-dollar text-warning me-1"></i> Working On Which Leads</div>
                                <div class="table-responsive" style="max-height:220px;">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Lead</th><th>Working User</th><th>Date</th></tr></thead>
                                        <tbody>
                                            @forelse($analytics['lead_assignments'] as $l)
                                                <tr>
                                                    <td><strong>{{ $l->lead_code }}</strong><div class="text-muted">{{ $l->customer_name }}</div></td>
                                                    <td class="fw-semibold">{{ $l->assignedAgent?->name ?? 'Unassigned' }}</td>
                                                    <td class="text-muted text-nowrap">{{ $l->created_at?->format('d M') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-center text-muted py-3">No leads in range.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="small fw-bold text-dark mb-2"><i class="fa-solid fa-clipboard-list text-info me-1"></i> Who Filled Requirements</div>
                                <div class="table-responsive" style="max-height:220px;">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Property</th><th>Requirement</th><th>By</th></tr></thead>
                                        <tbody>
                                            @forelse($analytics['requirement_work'] as $rq)
                                                <tr>
                                                    <td class="fw-semibold">{{ $rq->phase ?: '-' }} {{ $rq->plot_no ?: '' }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($rq->requirements, 36) }}</td>
                                                    <td class="text-primary fw-semibold">{{ $rq->requirementUpdatedBy?->name ?? 'Team' }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-center text-muted py-3">No requirements in range.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TABS CONTENT -->
                <div class="tab-content">
                    <!-- 1. KANBAN TAB -->
                    <div class="tab-pane fade show active" id="tab-kanban">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-table-columns text-primary me-2"></i>Drag-and-Drop CRM Sales Pipeline (13 Real-Estate Stages)</h5>
                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-clock text-warning me-1"></i> First Contact SLA: 2 Hours</span>
                        </div>

                        <div class="d-flex gap-3 overflow-auto pb-4" style="min-height: 480px;">
                            @foreach($stages as $stage)
                                <div class="kanban-col">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small text-dark" style="color: {{ $stage->color }} !important;">{{ $stage->name }}</span>
                                        <span class="badge bg-white text-dark shadow-sm">{{ $stage->leads->count() }}</span>
                                    </div>
                                    <hr class="my-1 border-secondary-subtle">
                                    <div class="kanban-cards-wrapper flex-grow-1 pt-2">
                                        @forelse($stage->leads as $lead)
                                            <div class="kanban-card">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <h6 class="fw-bold mb-1 fs-6">{{ $lead->customer_name }}</h6>
                                                    <span class="badge bg-primary text-uppercase" style="font-size: 0.65rem;">{{ $lead->priority }}</span>
                                                </div>
                                                <div class="text-muted small mb-2"><i class="fa-solid fa-phone me-1"></i> {{ $lead->phone }}</div>
                                                <div class="text-dark small fw-semibold mb-2">
                                                    <i class="fa-solid fa-house me-1 text-primary"></i> {{ $lead->property?->title ?? '1 Kanal DHA 6 House' }}
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2" style="font-size: 0.75rem;">
                                                    <span class="text-muted"><i class="fa-solid fa-user me-1"></i> {{ $lead->assignedAgent?->name ?? 'Usman Ali' }}</span>
                                                    <button class="btn btn-outline-danger btn-sm py-0 px-2 rounded-pill" onclick="alert('Lead dispute initiated for Super Admin review.')">
                                                        Dispute
                                                    </button>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center py-4 text-muted small" style="opacity: 0.6;">No leads in this stage</div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. INVENTORY TAB -->
                    <div class="tab-pane fade" id="tab-properties">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold mb-0">Agency Property Inventory (Public Marketplace & Private Workspace)</h5>
                                <button class="btn btn-primary btn-sm rounded-3 fw-bold" onclick="alert('Submit Property modal: Check Quota -> Fill Specs -> Select Public vs Private')">
                                    <i class="fa-solid fa-plus me-1"></i> Add Property
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Code</th>
                                            <th>Title</th>
                                            <th>Location</th>
                                            <th>Size</th>
                                            <th>Price (PKR)</th>
                                            <th>Visibility</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($properties as $p)
                                            <tr>
                                                <td class="fw-bold text-primary">{{ $p->unique_code }}</td>
                                                <td class="fw-semibold">{{ $p->title }}</td>
                                                <td class="text-muted small">{{ $p->location?->name ?? 'DHA Phase 6' }}</td>
                                                <td>{{ $p->size }} {{ ucfirst($p->size_unit->value) }}</td>
                                                <td class="fw-bold text-success">{{ number_format($p->price) }}</td>
                                                <td>
                                                    @if($p->is_public)
                                                        <span class="badge bg-success"><i class="fa-solid fa-globe me-1"></i> Public Marketplace</span>
                                                    @else
                                                        <span class="badge bg-secondary"><i class="fa-solid fa-lock me-1"></i> Private CRM Inventory</span>
                                                    @endif
                                                </td>
                                                <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($p->status->value) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- 3. TRANSACTIONS & DEALS -->
                    <div class="tab-pane fade" id="tab-deals">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold mb-0">Transactions, Booking & Commission Engine</h5>
                                <button class="btn btn-success btn-sm rounded-3 fw-bold" onclick="alert('Create Deal & Installment Schedule')">
                                    <i class="fa-solid fa-plus me-1"></i> Record Closed Deal
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Deal Code</th>
                                            <th>Title</th>
                                            <th>Buyer</th>
                                            <th>Seller</th>
                                            <th>Deal Value</th>
                                            <th>Commission Pool (1%)</th>
                                            <th>Agent Share (60%)</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold text-primary">DEAL-DHA6-101</td>
                                            <td>1 Kanal House DHA 6 Block J</td>
                                            <td>Chaudhry Bilal (+923009998877)</td>
                                            <td>Brigadier Mansoor</td>
                                            <td class="fw-bold">PKR 95,000,000</td>
                                            <td class="fw-bold text-info">PKR 950,000</td>
                                            <td class="fw-bold text-success">PKR 570,000</td>
                                            <td><span class="badge bg-success">Approved / Completed</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- 4. STAFF & TEAM -->
                    <div class="tab-pane fade" id="tab-staff">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h5 class="fw-bold mb-0">Agency Staff, Roles & Itemized Payroll</h5>
                                    <div class="text-muted small">Manage real estate agents, managers, accountants, and staff accounts.</div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="/workspace/users" class="btn btn-outline-secondary btn-sm rounded-3 fw-bold">
                                        <i class="fa-solid fa-users me-1"></i> All Staff Directory
                                    </a>
                                    <a href="/workspace/users/create" class="btn btn-primary btn-sm rounded-3 fw-bold">
                                        <i class="fa-solid fa-user-plus me-1"></i> Add Agency Employee
                                    </a>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Designation</th>
                                            <th>Department</th>
                                            <th>Email</th>
                                            <th>Monthly Net Salary</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($staff as $member)
                                            <tr>
                                                <td class="fw-bold">{{ $member->name }}</td>
                                                <td><span class="badge bg-primary">{{ $member->roles->first()?->name ?? 'Agent' }}</span></td>
                                                <td class="text-muted">{{ $member->designation ?? 'Sales Consultant' }}</td>
                                                <td>{{ $member->department ?? 'Sales' }}</td>
                                                <td><code>{{ $member->email }}</code></td>
                                                <td class="fw-bold text-success">PKR 85,000 + Comm.</td>
                                                <td><span class="badge bg-success-subtle text-success">Active</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- 5. ACCOUNTING & P&L -->
                    <div class="tab-pane fade" id="tab-finance">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="bg-white p-4 rounded-4 border shadow-sm">
                                    <h5 class="fw-bold mb-3">Profit & Loss Summary (Current Month)</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="d-flex justify-content-between py-2">
                                            <span>Commission & Service Income:</span>
                                            <span class="fw-bold text-success">+ PKR 950,000</span>
                                        </li>
                                        <li class="d-flex justify-content-between py-2">
                                            <span>Office Rent & Utilities (DHA 6):</span>
                                            <span class="fw-bold text-danger">- PKR 180,000</span>
                                        </li>
                                        <li class="d-flex justify-content-between py-2">
                                            <span>Marketing & Social Ads:</span>
                                            <span class="fw-bold text-danger">- PKR 75,000</span>
                                        </li>
                                        <li class="d-flex justify-content-between py-2">
                                            <span>Staff Basic Salaries:</span>
                                            <span class="fw-bold text-danger">- PKR 220,000</span>
                                        </li>
                                        <li class="d-flex justify-content-between py-3 border-top border-dark border-2 fs-5">
                                            <span class="fw-bold">Net Agency Profit:</span>
                                            <span class="fw-extrabold text-success">+ PKR 475,000</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="bg-white p-4 rounded-4 border shadow-sm">
                                    <h5 class="fw-bold mb-3">Agency Accounts (Cash & Bank)</h5>
                                    <div class="mb-3 p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold mb-0">HBL DHA Phase 6 Branch</h6>
                                            <small class="text-muted">Account: 0123-4567890-01</small>
                                        </div>
                                        <div class="fs-5 fw-bold text-primary">PKR 3,450,000</div>
                                    </div>
                                    <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold mb-0">Petty Cash Drawer</h6>
                                            <small class="text-muted">Office Cashier</small>
                                        </div>
                                        <div class="fs-5 fw-bold text-dark">PKR 85,000</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6. AI COPYWRITER TAB -->
                    <div class="tab-pane fade" id="tab-ai">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold mb-2"><i class="fa-solid fa-wand-magic-sparkles text-warning me-2"></i>AI Marketing Assistant (English & Urdu Listing Generator)</h5>
                            <p class="text-muted small mb-4">Automatically generate high-converting promotional copy and WhatsApp messages for your listings.</p>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="border p-3 rounded-3 bg-light">
                                        <span class="badge bg-primary mb-2">English Listing Copy</span>
                                        <p class="small text-muted mb-0">
                                            "Introducing an exceptional opportunity in DHA Phase 6! This brand new 1 Kanal Designer Spanish Villa is listed for sale at PKR 95,000,000. Boasting solid ash wood finishings, imported Italian kitchen, 5 master suites, home theater, basement, and solar backup. Immediate possession ready."
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="border p-3 rounded-3 bg-light text-end" dir="rtl">
                                        <span class="badge bg-success mb-2 float-end">اردو اشتہار (Urdu Description)</span>
                                        <div class="clearfix"></div>
                                        <p class="small text-muted mb-0">
                                            "ڈی ایچ اے فیز 6 لاہور کے بہترین بلاک میں 1 کنال کا برانڈ نیو اسپینش ڈیزائنر گھر برائے فروخت! 5 بیڈ رومز، بیسمنٹ، ہوم تھیٹر، امپورٹڈ کچن اور سولر سسٹم۔ رہائش اور سرمایہ کاری کے لیے سنہری موقع۔"
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            Chart.defaults.color = '#cbd5e1';
            Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.08)';
            const dailySeries = @json($analytics['daily_series'] ?? []);
            const empSeries = @json($analytics['employee_series'] ?? []);

            const dailyEl = document.getElementById('wsDailyChart');
            if (dailyEl) {
                new Chart(dailyEl, {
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
                    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                });
            }

            const empEl = document.getElementById('wsEmployeeChart');
            if (empEl) {
                new Chart(empEl, {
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
                    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                });
            }
        })();
    </script>
</body>
</html>

