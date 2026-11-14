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
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-slate-900 border-bottom border-secondary py-3 sticky-top" style="background: #0b1120;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERT CRUISE <span class="badge bg-danger ms-2 fs-6">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/moderation" class="btn btn-warning btn-sm rounded-pill px-3 text-dark fw-bold"><i class="fa-solid fa-shield-halved me-1"></i> Moderation Center</a>
                <a href="/admin/agencies/verification" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-building-circle-check me-1"></i> Verify Agencies</a>
                <a href="/admin/users" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-users me-1"></i> Users</a>
                <a href="/" class="btn btn-outline-light btn-sm rounded-pill px-3">Public Marketplace</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm rounded-pill px-3">Demo Agency CRM</a>
                <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <!-- TOP KPI STATS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="admin-card">
                    <div class="text-secondary small fw-bold">TOTAL REGISTERED AGENCIES</div>
                    <div class="fs-2 fw-bold text-white mt-1">{{ $companies->count() }} <span class="fs-6 text-success">Agencies Active</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card">
                    <div class="text-secondary small fw-bold">ESTIMATED RECURRING REVENUE (MRR)</div>
                    <div class="fs-2 fw-bold text-success mt-1">PKR {{ number_format($mrr) }} <span class="fs-6 text-muted">/mo</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card">
                    <div class="text-secondary small fw-bold">PENDING MODERATION LISTINGS</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ $pendingProperties->count() }} <span class="fs-6 text-muted">Awaiting Review</span></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card">
                    <div class="text-secondary small fw-bold">TOTAL MARKETPLACE LEADS</div>
                    <div class="fs-2 fw-bold text-info mt-1">{{ $totalLeads }} <span class="fs-6 text-muted">Distributed</span></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- REGISTERED COMPANIES (TENANTS) -->
            <div class="col-lg-7">
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-building text-primary me-2"></i>B2B Tenant Real Estate Agencies</h5>
                        <a href="/register-agency" class="btn btn-primary btn-sm rounded-3 fw-bold">
                            <i class="fa-solid fa-plus me-1"></i> Provision Agency
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-secondary small">
                                    <th>Agency Name</th>
                                    <th>City</th>
                                    <th>Package Plan</th>
                                    <th>Staff</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($companies as $comp)
                                    <tr>
                                        <td class="fw-bold text-white">
                                            {{ $comp->name }}
                                            <div class="small text-secondary" style="font-size: 0.75rem;"><code>{{ $comp->slug }}.propertcruise.test</code></div>
                                        </td>
                                        <td>{{ $comp->city }}</td>
                                        <td><span class="badge bg-primary text-uppercase">{{ $comp->activeSubscription?->package?->name ?? 'Premium Agency' }}</span></td>
                                        <td>{{ $comp->users_count }} Staff</td>
                                        <td><span class="badge bg-success-subtle text-success">Active</span></td>
                                        <td>
                                            <button class="btn btn-outline-danger btn-sm py-1 px-2" onclick="alert('Workspace for {{ $comp->name }} suspended!')">
                                                Suspend
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MODERATION & QUALITY QUEUE -->
            <div class="col-lg-5">
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-shield-halved text-success me-2"></i>Property Verification Queue</h5>
                        <span class="badge bg-warning text-dark">{{ $pendingProperties->count() }} Pending</span>
                    </div>

                    @forelse($pendingProperties as $pend)
                        <div class="p-3 mb-3 rounded-3 border border-secondary" style="background: rgba(255,255,255,0.03);">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold text-white mb-0">{{ $pend->title }}</h6>
                                <span class="badge bg-warning text-dark">PENDING</span>
                            </div>
                            <div class="small text-secondary mb-2">
                                <i class="fa-solid fa-location-dot me-1"></i> {{ $pend->location?->name ?? 'Lahore' }} • PKR {{ number_format($pend->price) }}
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-success btn-sm fw-bold px-3" onclick="alert('Property approved and published to public marketplace!')">
                                    <i class="fa-solid fa-check me-1"></i> Approve
                                </button>
                                <button class="btn btn-outline-danger btn-sm fw-bold px-3" onclick="alert('Property rejected: Reason recorded in audit log.')">
                                    <i class="fa-solid fa-xmark me-1"></i> Reject
                                </button>
                                <button class="btn btn-outline-info btn-sm fw-bold px-3" onclick="alert('Verified listing badge granted!')">
                                    <i class="fa-solid fa-circle-check me-1"></i> Verify Badge
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-secondary">
                            <i class="fa-solid fa-circle-check fs-2 text-success mb-2"></i>
                            <div>All property listings are moderated and verified!</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</body>
</html>

