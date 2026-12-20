<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agency Management & Portals — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
        .badge-subtle-primary { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-subtle-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-subtle-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-subtle-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
    </style>
</head>
<body>
    <!-- SUPER ADMIN GLOBAL NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white d-flex align-items-center" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2 fs-5"></i>PROPERTY CRUISE
                <span class="badge bg-danger ms-2 fs-7 px-2 py-1">SUPER ADMIN</span>
            </a>

            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-1">
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin"><i class="fa-solid fa-gauge me-1"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link text-white active px-3" href="/admin/agencies" style="color: #38bdf8 !important; font-weight: 700; border-bottom: 2px solid #38bdf8;"><i class="fa-solid fa-building me-1"></i> Agencies</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/leads"><i class="fa-solid fa-filter-circle-dollar me-1"></i> Global Leads</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/leads/distribution"><i class="fa-solid fa-diagram-project me-1"></i> Distribution</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/reports"><i class="fa-solid fa-chart-line me-1"></i> Reports</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/moderation"><i class="fa-solid fa-shield-halved me-1"></i> Moderation</a></li>
                    <li class="nav-item"><a class="nav-link text-secondary px-3" href="/admin/users"><i class="fa-solid fa-users me-1"></i> Users & Roles</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <a href="/admin/agencies/create" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-plus me-1"></i> Create Agency
                    </a>
                    <a href="/admin/leads/create" class="btn btn-warning btn-sm rounded-pill px-3 text-dark fw-bold">
                        <i class="fa-solid fa-plus-circle me-1"></i> Enter Lead
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-building-circle-check text-primary me-2"></i>Agency Workspace Directory</h3>
                <div class="text-secondary small">Supervise all registered multi-tenant agencies, provision workspaces, and clone company configurations</div>
            </div>
            <div class="d-flex gap-2">
                <a href="/admin/agencies/create" class="btn btn-primary rounded-3 px-3">
                    <i class="fa-solid fa-plus me-1"></i> Create New Agency
                </a>
                <a href="/admin/agencies/create?clone=1" class="btn btn-outline-info rounded-3 px-3">
                    <i class="fa-solid fa-copy me-1"></i> Clone Agency Workspace
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- FILTER & SEARCH BAR -->
        <div class="admin-card mb-4">
            <form method="GET" action="/admin/agencies" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search by name, Agency ID (PC-001), email, phone, city..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="verified" {{ request('status') === 'verified' ? 'selected' : '' }}>Verified Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="city" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Cities</option>
                        <option value="Lahore" {{ request('city') === 'Lahore' ? 'selected' : '' }}>Lahore</option>
                        <option value="Islamabad" {{ request('city') === 'Islamabad' ? 'selected' : '' }}>Islamabad</option>
                        <option value="Karachi" {{ request('city') === 'Karachi' ? 'selected' : '' }}>Karachi</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Filter</button>
                    <a href="/admin/agencies" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- AGENCIES TABLE -->
        <div class="admin-card">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Agency ID</th>
                            <th>Agency Name & Domain</th>
                            <th>Owner / Principal</th>
                            <th>Contact Info</th>
                            <th>City</th>
                            <th>Package</th>
                            <th>Staff</th>
                            <th>Properties</th>
                            <th>Leads</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($agencies as $agency)
                            <tr>
                                <td>
                                    <code class="text-info fw-bold fs-6">{{ $agency->agency_code ?? ('PC-00' . $agency->id) }}</code>
                                </td>
                                <td>
                                    <a href="/admin/agencies/{{ $agency->id }}" class="fw-bold text-white text-decoration-none">
                                        {{ $agency->name }}
                                    </a>
                                    @if($agency->is_verified)
                                        <i class="fa-solid fa-circle-check text-primary ms-1" title="Verified Business"></i>
                                    @endif
                                    <div class="small text-secondary" style="font-size: 0.75rem;">
                                        <code>{{ $agency->slug }}.propertcruise.test</code>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-white">{{ $agency->owner?->name ?? 'Admin Assigned' }}</div>
                                    <div class="small text-warning font-monospace" title="Login Username / Email"><i class="fa-solid fa-user me-1 text-secondary"></i>{{ $agency->owner?->email ?? $agency->email }}</div>
                                </td>
                                <td>
                                    <div class="small text-white"><i class="fa-solid fa-phone me-1 text-secondary"></i> {{ $agency->phone }}</div>
                                    @if($agency->whatsapp)
                                        <div class="small text-success"><i class="fa-brands fa-whatsapp me-1"></i> {{ $agency->whatsapp }}</div>
                                    @endif
                                </td>
                                <td>{{ $agency->city ?? 'Lahore' }}</td>
                                <td>
                                    <span class="badge bg-primary text-uppercase" style="font-size: 0.7rem;">
                                        {{ $agency->activeSubscription?->package?->name ?? 'Standard' }}
                                    </span>
                                </td>
                                <td><span class="badge bg-secondary">{{ $agency->users_count }} Staff</span></td>
                                <td>{{ $agency->properties_count }}</td>
                                <td>
                                    <span class="badge badge-subtle-warning">{{ $leadCounts[$agency->id] ?? 0 }}</span>
                                </td>
                                <td>
                                    @if($agency->is_active && $agency->status === 'active')
                                        <span class="badge badge-subtle-success">Active</span>
                                    @else
                                        <span class="badge badge-subtle-danger">Suspended</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="/admin/agencies/{{ $agency->id }}" class="btn btn-outline-light" title="View Agency Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <a href="/admin/agencies/{{ $agency->id }}/edit" class="btn btn-outline-secondary" title="Edit Agency">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="/admin/agencies/create?clone_source_id={{ $agency->id }}" class="btn btn-outline-warning" title="Clone Workspace">
                                            <i class="fa-solid fa-copy"></i>
                                        </a>
                                        <a href="/admin/agencies/{{ $agency->id }}/workspace-access" class="btn btn-outline-info" title="Inspect Agency CRM Workspace">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                        @if($agency->is_active && $agency->status === 'active')
                                            <button type="button" class="btn btn-outline-danger" title="Suspend Agency" data-bs-toggle="modal" data-bs-target="#suspendModal{{ $agency->id }}">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        @else
                                            <form method="POST" action="/admin/agencies/{{ $agency->id }}/status" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-outline-success" title="Activate Agency">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    <!-- SUSPEND MODAL -->
                                    <div class="modal fade" id="suspendModal{{ $agency->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content bg-slate-900 text-white border-secondary" style="background: #1e293b;">
                                                <form method="POST" action="/admin/agencies/{{ $agency->id }}/status">
                                                    @csrf
                                                    <input type="hidden" name="status" value="suspended">
                                                    <div class="modal-header border-secondary">
                                                        <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-ban me-2"></i> Suspend Agency</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        <p>Are you sure you want to suspend <strong>{{ $agency->name }}</strong> ({{ $agency->agency_code }})?</p>
                                                        <p class="small text-secondary">Suspending this agency will immediately restrict all staff members and managers from accessing their CRM workspace.</p>
                                                        <div class="mb-3">
                                                            <label class="form-label small text-secondary">Reason for Suspension</label>
                                                            <textarea name="reason" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="e.g. Non-payment, compliance review, violation of terms..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-secondary">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger btn-sm fw-bold">Suspend Agency</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-secondary">
                                    <i class="fa-solid fa-building-circle-xmark fs-2 mb-3"></i>
                                    <div>No agencies matching your filters found.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $agencies->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

