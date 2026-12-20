<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Lead Management & Distribution — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 22px; }
        .stat-card { background: #131d31; border-radius: 12px; border: 1px solid #22324e; padding: 16px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
        .badge-subtle-primary { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-subtle-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-subtle-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-subtle-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-subtle-info { background: rgba(6, 182, 212, 0.15); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.3); }
        .bulk-bar { background: #172554; border: 1px solid #1e40af; border-radius: 12px; padding: 14px 20px; }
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
                    <li class="nav-item"><a class="nav-link text-white active px-3" href="/admin/leads" style="color: #38bdf8 !important; font-weight: 700; border-bottom: 2px solid #38bdf8;"><i class="fa-solid fa-filter-circle-dollar me-1"></i> Global Leads</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/leads/distribution"><i class="fa-solid fa-diagram-project me-1"></i> Distribution</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/reports"><i class="fa-solid fa-chart-line me-1"></i> Reports</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/moderation"><i class="fa-solid fa-shield-halved me-1"></i> Moderation</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/leads/create" class="btn btn-warning btn-sm rounded-pill px-3 text-dark fw-bold">
                        <i class="fa-solid fa-plus-circle me-1"></i> Enter Global Lead
                    </a>
                    <a href="/admin/reports/export-leads" class="btn btn-outline-light btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-download me-1"></i> Export CSV
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-filter-circle-dollar text-warning me-2"></i>Global Leads Control & Distribution</h3>
                <div class="text-secondary small">Supervise all property inquiries, manually enter leads, and assign them directly to licensed agencies</div>
            </div>
            <div class="d-flex gap-2">
                <a href="/admin/leads/create" class="btn btn-warning fw-bold text-dark rounded-3 px-3">
                    <i class="fa-solid fa-plus me-1"></i> Enter Lead Manually
                </a>
                <a href="/admin/leads/distribution" class="btn btn-outline-info rounded-3 px-3">
                    <i class="fa-solid fa-diagram-project me-1"></i> Distribution Analytics
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- TOP METRICS COUNTERS -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">TOTAL LEADS</div>
                    <div class="fs-3 fw-bold text-white mt-1">{{ number_format($metrics['total_leads']) }}</div>
                    <div class="text-muted small mt-1">Platform wide</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">UNASSIGNED POOL</div>
                    <div class="fs-3 fw-bold text-secondary mt-1">{{ number_format($metrics['unassigned_leads']) }}</div>
                    <div class="text-warning small mt-1"><i class="fa-solid fa-clock me-1"></i> Awaiting Assignment</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">ASSIGNED TO AGENCIES</div>
                    <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($metrics['assigned_leads']) }}</div>
                    <div class="text-info small mt-1"><i class="fa-solid fa-share-nodes me-1"></i> Level 1 Distributed</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">IN PROGRESS</div>
                    <div class="fs-3 fw-bold text-info mt-1">{{ number_format($metrics['in_progress_leads']) }}</div>
                    <div class="text-info small mt-1">Contact / Site Visit</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">CONVERTED (WON)</div>
                    <div class="fs-3 fw-bold text-success mt-1">{{ number_format($metrics['converted_leads']) }}</div>
                    <div class="text-success small mt-1"><i class="fa-solid fa-trophy me-1"></i> Deals Closed</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="text-secondary small fw-semibold">LOST / UNQUALIFIED</div>
                    <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($metrics['lost_leads']) }}</div>
                    <div class="text-danger small mt-1">Lost / Not Interested</div>
                </div>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="admin-card mb-4">
            <form method="GET" action="/admin/leads" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search customer, phone, code (PC-LD-...), society..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="company_id" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Agencies & Pools</option>
                        <option value="unassigned" {{ request('company_id') === 'unassigned' ? 'selected' : '' }}>-- Unassigned Global Pool Only --</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                                {{ $company->name }} ({{ $company->agency_code ?? ('PC-00' . $company->id) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Priorities</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="purpose" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Purposes</option>
                        <option value="for_sale" {{ request('purpose') === 'for_sale' ? 'selected' : '' }}>For Buy / Sale</option>
                        <option value="for_rent" {{ request('purpose') === 'for_rent' ? 'selected' : '' }}>For Rent</option>
                        <option value="investment" {{ request('purpose') === 'investment' ? 'selected' : '' }}>Investment</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i></button>
                    <a href="/admin/leads" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- BULK ASSIGNMENT ACTION BAR (SUBMITS CHECKBOXES) -->
        <form method="POST" action="/admin/leads/bulk-assign" id="bulkAssignForm">
            @csrf
            <div class="bulk-bar mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label text-white fw-bold small" for="selectAll">Select All</label>
                    </div>
                    <span class="text-white-50 small" id="selectedCountText">0 leads selected</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-white-50 fw-semibold">Assign Selected To:</label>
                    <select name="company_id" class="form-select form-select-sm bg-dark border-secondary text-white" style="width: 250px;" required>
                        <option value="">-- Choose Agency --</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }} ({{ $company->agency_code ?? ('PC-00' . $company->id) }})</option>
                        @endforeach
                    </select>
                    <input type="text" name="notes" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Optional notes" style="width: 200px;">
                    <button type="submit" class="btn btn-warning btn-sm fw-bold px-3 text-dark">
                        <i class="fa-solid fa-share me-1"></i> Bulk Assign
                    </button>
                </div>
            </div>

            <!-- LEADS TABLE -->
            <div class="admin-card">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;"></th>
                                <th>Lead Code</th>
                                <th>Customer Contact</th>
                                <th>Requirements & Budget</th>
                                <th>Location</th>
                                <th>Assigned Agency</th>
                                <th>Assigned Agent</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leads as $lead)
                                <tr>
                                    <td>
                                        <input class="form-check-input lead-checkbox" type="checkbox" name="lead_ids[]" value="{{ $lead->id }}">
                                    </td>
                                    <td>
                                        <a href="/admin/leads/{{ $lead->id }}" class="text-info text-decoration-none fw-bold">
                                            <code>{{ $lead->lead_code }}</code>
                                        </a>
                                        <div class="small text-secondary" style="font-size: 0.7rem;">{{ $lead->source }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-white">{{ $lead->customer_name }}</div>
                                        <div class="small text-secondary"><i class="fa-solid fa-phone me-1"></i> {{ $lead->phone }}</div>
                                        @if($lead->whatsapp)
                                            <div class="small text-success"><i class="fa-brands fa-whatsapp me-1"></i> {{ $lead->whatsapp }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-white small fw-semibold text-capitalize">{{ str_replace('_', ' ', $lead->purpose ?? 'Sale') }} • {{ $lead->preferred_property_type ?? 'Residential' }}</div>
                                        <div class="text-success small fw-bold">PKR {{ number_format($lead->budget ?? $lead->budget_max ?? 0) }}</div>
                                    </td>
                                    <td>
                                        <div class="text-white small">{{ $lead->preferred_society ?? 'Any' }}</div>
                                        <div class="text-secondary small">{{ $lead->preferred_city ?? 'Lahore' }}</div>
                                    </td>
                                    <td>
                                        @if($lead->company)
                                            <a href="/admin/agencies/{{ $lead->company->id }}" class="text-primary text-decoration-none fw-bold">
                                                {{ $lead->company->name }}
                                            </a>
                                            <div class="small text-secondary" style="font-size: 0.7rem;"><code>{{ $lead->company->agency_code ?? ('PC-00' . $lead->company->id) }}</code></div>
                                        @else
                                            <span class="badge badge-subtle-warning"><i class="fa-solid fa-inbox me-1"></i> Unassigned Pool</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small text-white">{{ $lead->assignedAgent?->name ?? 'Unassigned' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-dark border border-secondary text-capitalize">
                                            {{ str_replace('_', ' ', $lead->status?->value ?? (string)$lead->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $badgeClass = match($lead->priority) {
                                                'urgent' => 'badge-subtle-danger',
                                                'high' => 'badge-subtle-warning',
                                                'medium' => 'badge-subtle-info',
                                                default => 'badge-subtle-primary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }} text-uppercase" style="font-size: 0.7rem;">
                                            {{ $lead->priority }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small text-secondary">{{ $lead->created_at?->format('M d, H:i') }}</div>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="/admin/leads/{{ $lead->id }}" class="btn btn-outline-light" title="View Lead & History">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-warning" title="Assign / Reassign" data-bs-toggle="modal" data-bs-target="#assignModal{{ $lead->id }}">
                                                <i class="fa-solid fa-share"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-secondary">
                                        <i class="fa-solid fa-inbox fs-2 mb-3"></i>
                                        <div>No leads found. <a href="/admin/leads/create" class="text-warning">Enter a new lead manually</a>.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $leads->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </form>

        <!-- INDIVIDUAL ASSIGN MODALS -->
        @foreach($leads as $lead)
            <div class="modal fade" id="assignModal{{ $lead->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content text-white border-secondary" style="background: #1e293b;">
                        <form method="POST" action="/admin/leads/{{ $lead->id }}/assign">
                            @csrf
                            <div class="modal-header border-secondary">
                                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-share text-warning me-2"></i> Assign Lead {{ $lead->lead_code }}</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body text-start">
                                <p class="small text-secondary mb-3">
                                    Assign <strong>{{ $lead->customer_name }}</strong> ({{ $lead->phone }}) to an agency for follow-up and CRM processing.
                                </p>
                                <div class="mb-3">
                                    <label class="form-label small text-secondary fw-semibold">Target Real Estate Agency <span class="text-danger">*</span></label>
                                    <select name="company_id" class="form-select bg-dark border-secondary text-white" required>
                                        <option value="">-- Select Agency --</option>
                                        @foreach($companies as $comp)
                                            <option value="{{ $comp->id }}" {{ $lead->company_id == $comp->id ? 'selected' : '' }}>
                                                {{ $comp->name }} ({{ $comp->agency_code ?? ('PC-00' . $comp->id) }}) — {{ $comp->city }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small text-secondary fw-semibold">Assignment Notes / Instructions</label>
                                    <textarea name="notes" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="e.g. High priority buyer, requested DHA Phase 6 corner plot..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-secondary">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning btn-sm fw-bold text-dark">Confirm Assignment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('selectAll').addEventListener('change', function() {
            let checkboxes = document.querySelectorAll('.lead-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateCount();
        });

        document.querySelectorAll('.lead-checkbox').forEach(cb => {
            cb.addEventListener('change', updateCount);
        });

        function updateCount() {
            let checked = document.querySelectorAll('.lead-checkbox:checked').length;
            document.getElementById('selectedCountText').innerText = checked + ' leads selected';
        }
    </script>
</body>
</html>

