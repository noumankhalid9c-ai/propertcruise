<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Agency Workspace') — Property Cruise</title>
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
            --pc-royal-blue: #0284c7;
            --pc-gold: #f59e0b;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--pc-navy);
            color: #f8fafc;
            min-height: 100vh;
        }
        .tenant-sidebar {
            background: linear-gradient(180deg, #070b14 0%, #0b1222 100%);
            border-right: 1px solid var(--pc-border);
            min-height: 100vh;
            color: #94a3b8;
            padding: 24px 16px;
        }
        .tenant-sidebar .nav-link {
            color: #94a3b8;
            font-weight: 600;
            border-radius: 10px;
            margin-bottom: 4px;
            padding: 10px 14px;
            transition: all 0.2s;
        }
        .tenant-sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #f8fafc;
        }
        .tenant-sidebar .nav-link.active {
            background: linear-gradient(90deg, rgba(2, 132, 199, 0.22), rgba(2, 132, 199, 0.06));
            color: #ffffff;
            border-left: 3px solid #38bdf8;
        }
        .card-box {
            background: var(--pc-card);
            border-radius: 16px;
            border: 1px solid var(--pc-border);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
            padding: 24px;
            color: #f8fafc;
        }
        .text-muted { color: #94a3b8 !important; }
        .text-secondary { color: #cbd5e1 !important; }
        .text-dark:not(.badge):not(.btn) { color: #f8fafc !important; }
        .bg-light:not(.badge) {
            background-color: #0f172a !important;
            color: #e2e8f0 !important;
            border-color: var(--pc-border) !important;
        }
        .table {
            --bs-table-color: #e2e8f0;
            --bs-table-bg: transparent;
            --bs-table-border-color: var(--pc-border);
            --bs-table-hover-bg: rgba(245, 158, 11, 0.06);
            --bs-table-hover-color: #ffffff;
            color: #e2e8f0;
        }
        .table-light, .table thead.table-light th {
            background-color: #0f172a !important;
            color: #fbbf24 !important;
            border-color: var(--pc-border) !important;
        }
        .form-control, .form-select {
            background-color: #070b14 !important;
            border-color: var(--pc-border) !important;
            color: #f8fafc !important;
        }
        .form-control::placeholder { color: #94a3b8 !important; opacity: 1; }
        .modal-content {
            background-color: var(--pc-card) !important;
            color: #f8fafc !important;
            border: 1px solid var(--pc-border) !important;
        }
        .modal-header, .modal-footer { border-color: var(--pc-border) !important; }
        .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
    </style>
    @stack('styles')
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR -->
            <div class="col-md-2 tenant-sidebar d-flex flex-column">
                <a href="/" class="text-white text-decoration-none fs-5 fw-extrabold mb-4">
                    <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY CRUISE
                </a>

                <div class="bg-white bg-opacity-10 p-3 rounded-3 mb-4">
                    <h6 class="fw-bold text-white mb-0">{{ $tenant->name ?? auth()->user()->company->name ?? 'Agency Workspace' }}</h6>
                    <span class="badge bg-primary text-uppercase" style="font-size: 0.65rem;">Agency Workspace</span>
                    <div class="text-white-50 mt-1" style="font-size: 0.75rem;"><i class="fa-solid fa-location-dot me-1"></i> Lahore, Pakistan</div>
                </div>

                <ul class="nav flex-column mb-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace') ? 'active' : '' }}" href="/workspace">
                            <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/leads') ? 'active' : '' }}" href="/workspace/leads">
                            <i class="fa-solid fa-filter-circle-dollar me-2"></i> Global Leads
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/leads/distribution*') ? 'active' : '' }}" href="/workspace/leads/distribution">
                            <i class="fa-solid fa-diagram-project me-2"></i> Distribution
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/leads/history*') ? 'active' : '' }}" href="/workspace/leads/history">
                            <i class="fa-solid fa-timeline me-2"></i> Lead History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/inventory*') ? 'active' : '' }}" href="/workspace/inventory">
                            <i class="fa-solid fa-boxes-stacked me-2"></i> Inventory Bank
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/requirements*') ? 'active' : '' }}" href="/workspace/requirements">
                            <i class="fa-solid fa-clipboard-list me-2"></i> Requirements
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/parser*') ? 'active' : '' }}" href="/workspace/parser">
                            <i class="fa-solid fa-wand-magic-sparkles me-2"></i> Magic Tool
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/my*') || request()->is('workspace/attendance/check-in*') ? 'active' : '' }}" href="/workspace/attendance/my">
                            <i class="fa-solid fa-fingerprint me-2"></i> My Attendance
                        </a>
                    </li>
                    @if(auth()->user()->isCompanyAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('employees.attendance.view') || auth()->user()->hasPermission('employees.attendance.manage'))
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/today*') ? 'active' : '' }}" href="/workspace/attendance/today">
                            <i class="fa-solid fa-tower-broadcast me-2"></i> Today's Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/reports*') ? 'active' : '' }}" href="/workspace/attendance/reports">
                            <i class="fa-solid fa-chart-line me-2"></i> Employee Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/shifts*') ? 'active' : '' }}" href="/workspace/attendance/shifts">
                            <i class="fa-solid fa-calendar-days me-2"></i> Shifts &amp; Calendar
                        </a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/leaves*') ? 'active' : '' }}" href="/workspace/attendance/leaves">
                            <i class="fa-solid fa-plane-departure me-2"></i> Leaves
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/attendance/corrections*') ? 'active' : '' }}" href="/workspace/attendance/corrections">
                            <i class="fa-solid fa-clock-rotate-left me-2"></i> Corrections
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/users*') ? 'active' : '' }}" href="/workspace/users">
                            <i class="fa-solid fa-users me-2"></i> Employees
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace/roles*') ? 'active' : '' }}" href="/workspace/roles">
                            <i class="fa-solid fa-shield-halved me-2"></i> Roles & Permissions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('profile') ? 'active' : '' }}" href="/profile">
                            <i class="fa-solid fa-user me-2"></i> User Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('settings*') ? 'active' : '' }}" href="/settings">
                            <i class="fa-solid fa-gear me-2"></i> Account Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('login-history') ? 'active' : '' }}" href="/login-history">
                            <i class="fa-solid fa-clock-rotate-left me-2"></i> Login History
                        </a>
                    </li>
                </ul>

                <hr class="text-white-50">
                <div class="d-grid gap-2">
                    <a href="/" class="btn btn-outline-light btn-sm rounded-pill"><i class="fa-solid fa-globe me-1"></i> Public Marketplace</a>
                    <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out</a>
                </div>
            </div>

            <!-- MAIN CONTENT AREA -->
            <div class="col-md-10 p-4">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-3 p-3 mb-4 small" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 p-3 mb-4 small" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            let lastPing = Date.now();
            let interacted = false;
            ['click', 'keydown', 'scroll'].forEach(evt => {
                window.addEventListener(evt, () => { interacted = true; }, { passive: true });
            });
            setInterval(() => {
                if (interacted && Date.now() - lastPing >= 60000) {
                    interacted = false;
                    lastPing = Date.now();
                    fetch('/workspace/heartbeat', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                    }).catch(() => {});
                }
            }, 15000);
        })();
    </script>
    @stack('scripts')
</body>
</html>

