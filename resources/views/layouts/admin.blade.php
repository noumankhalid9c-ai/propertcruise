<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin Control Center') — Property Cruise</title>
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
            --pc-sidebar-width: 264px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--pc-navy);
            color: #f8fafc;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }
        .text-muted { color: #94a3b8 !important; }
        .text-secondary { color: #cbd5e1 !important; }
        .admin-main .text-dark:not(.badge):not(.btn) { color: #f1f5f9 !important; }
        .admin-main .bg-light:not(.badge) {
            background-color: #0f172a !important;
            color: #e2e8f0 !important;
            border-color: var(--pc-border) !important;
        }
        .admin-main .form-control::placeholder,
        .admin-main textarea::placeholder {
            color: #94a3b8 !important;
            opacity: 1;
        }

        /* Layout Shell */
        .admin-shell {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Left Sidebar */
        .admin-sidebar {
            width: var(--pc-sidebar-width);
            min-width: var(--pc-sidebar-width);
            background: linear-gradient(180deg, #070b14 0%, #0b1222 100%);
            border-right: 1px solid var(--pc-border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 1040;
            transition: transform 0.25s ease;
        }
        .sidebar-brand {
            padding: 18px 20px;
            border-bottom: 1px solid var(--pc-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .sidebar-brand-link {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #ffffff;
        }
        .sidebar-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(2, 132, 199, 0.2));
            border: 1px solid rgba(245, 158, 11, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fbbf24;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #25334d; border-radius: 10px; }

        .sidebar-section-label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            padding: 12px 12px 6px;
        }
        .admin-sidebar .nav-link {
            color: #94a3b8;
            font-weight: 500;
            font-size: 0.875rem;
            padding: 9px 12px;
            border-radius: 10px;
            margin-bottom: 3px;
            display: flex;
            align-items: center;
            gap: 11px;
            transition: all 0.16s ease;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .admin-sidebar .nav-link i {
            width: 18px;
            text-align: center;
            font-size: 0.9rem;
            color: #64748b;
            transition: color 0.16s ease;
        }
        .admin-sidebar .nav-link:hover {
            background-color: rgba(56, 189, 248, 0.08);
            color: #e2e8f0;
        }
        .admin-sidebar .nav-link:hover i {
            color: #38bdf8;
        }
        .admin-sidebar .nav-link.active {
            background: linear-gradient(90deg, rgba(2, 132, 199, 0.22) 0%, rgba(2, 132, 199, 0.06) 100%);
            color: #38bdf8;
            font-weight: 600;
            border-color: rgba(56, 189, 248, 0.28);
            box-shadow: inset 3px 0 0 #38bdf8;
        }
        .admin-sidebar .nav-link.active i {
            color: #38bdf8;
        }

        .sidebar-footer {
            padding: 12px;
            border-top: 1px solid var(--pc-border);
            background: rgba(7, 11, 20, 0.65);
        }

        /* Main Area */
        .admin-main-wrapper {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        /* Top Header Bar */
        .admin-topbar {
            background: rgba(8, 13, 26, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--pc-border);
            padding: 12px 24px;
            position: sticky;
            top: 0;
            z-index: 1030;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .topbar-btn {
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            padding: 7px 14px;
            border-radius: 9px;
            font-weight: 600;
        }
        .live-clock-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px;
            border-radius: 10px;
            background: rgba(19, 29, 49, 0.9);
            border: 1px solid var(--pc-border);
            font-size: 0.8rem;
            white-space: nowrap;
        }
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

        /* Shared Cards & Tables */
        .admin-content {
            padding: 24px;
            flex: 1;
        }
        .admin-card {
            background: var(--pc-card);
            border-radius: 16px;
            border: 1px solid var(--pc-border);
            padding: 22px;
            transition: border-color 0.15s ease;
        }
        .admin-card:hover { border-color: #36496b; }
        .stat-card {
            background: var(--pc-surface);
            border-radius: 14px;
            border: 1px solid #22324e;
            padding: 18px;
            height: 100%;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            border-color: #3b527a;
        }
        .stat-label {
            color: #94a3b8;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .stat-sub {
            color: #94a3b8;
            font-size: 0.75rem;
            margin-top: 6px;
        }
        .table-dark {
            --bs-table-bg: transparent;
            color: #cbd5e1;
        }
        .table-dark th {
            border-color: #2c3c5a;
            color: #94a3b8;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .table-dark td { border-color: #24324b; }
        .badge-subtle-primary { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-subtle-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-subtle-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-subtle-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-subtle-info { background: rgba(6, 182, 212, 0.15); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.3); }

        /* Mobile Drawer */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.7);
            z-index: 1035;
        }
        @media (max-width: 991.98px) {
            .admin-sidebar {
                position: fixed;
                left: 0;
                top: 0;
                transform: translateX(-100%);
            }
            .admin-sidebar.show {
                transform: translateX(0);
            }
            .sidebar-backdrop.show {
                display: block;
            }
            .admin-content {
                padding: 16px;
            }
            .admin-topbar {
                padding: 12px 16px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

    <div class="admin-shell">
        <!-- LEFT VERTICAL SIDEBAR -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-brand">
                <a class="sidebar-brand-link" href="/admin">
                    <div class="sidebar-brand-icon">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div>
                        <div class="fw-bold lh-1" style="font-size: 0.95rem; letter-spacing: 0.03em;">PROPERTY CRUISE</div>
                        <span class="badge bg-danger mt-1" style="font-size: 0.62rem; letter-spacing: 0.06em;">SUPER ADMIN</span>
                    </div>
                </a>
                <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="toggleAdminSidebar(false)" aria-label="Close Menu">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="sidebar-scroll">
                <div class="sidebar-section-label">Core Operations</div>
                <nav class="nav flex-column">
                    <a class="nav-link {{ request()->is('admin') ? 'active' : '' }}" href="/admin">
                        <i class="fa-solid fa-gauge-high"></i> Dashboard
                    </a>
                    <a class="nav-link {{ request()->is('admin/agencies*') ? 'active' : '' }}" href="/admin/agencies">
                        <i class="fa-solid fa-building"></i> Agencies
                    </a>
                    <a class="nav-link {{ request()->is('admin/leads') || request()->is('admin/leads/create') || (request()->is('admin/leads/*') && !request()->is('admin/leads/distribution') && !request()->is('admin/leads/history')) ? 'active' : '' }}" href="/admin/leads">
                        <i class="fa-solid fa-filter-circle-dollar"></i> Global Leads
                    </a>
                    <a class="nav-link {{ request()->is('admin/leads/distribution') ? 'active' : '' }}" href="/admin/leads/distribution">
                        <i class="fa-solid fa-diagram-project"></i> Distribution
                    </a>
                    <a class="nav-link {{ request()->is('admin/leads/history') ? 'active' : '' }}" href="/admin/leads/history">
                        <i class="fa-solid fa-timeline"></i> Lead History
                    </a>
                    <a class="nav-link {{ request()->is('admin/inventory*') ? 'active' : '' }}" href="/admin/inventory">
                        <i class="fa-solid fa-boxes-stacked"></i> Inventory Bank
                    </a>
                    <a class="nav-link {{ request()->is('admin/requirements*') ? 'active' : '' }}" href="/admin/requirements">
                        <i class="fa-solid fa-clipboard-list"></i> Requirements
                    </a>
                    <a class="nav-link {{ request()->is('admin/attendance*') ? 'active' : '' }}" href="/admin/attendance">
                        <i class="fa-solid fa-user-clock"></i> Global Attendance
                    </a>
                    <a class="nav-link {{ request()->is('admin/parser') ? 'active' : '' }}" href="/admin/parser">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Magic Tool
                    </a>
                    <a class="nav-link {{ request()->is('admin/parser/locations*') ? 'active' : '' }}" href="/admin/parser/locations">
                        <i class="fa-solid fa-map-location-dot"></i> DHA Locations
                    </a>
                    <a class="nav-link {{ request()->is('admin/ticker*') ? 'active' : '' }}" href="/admin/ticker">
                        <i class="fa-solid fa-tv"></i> Live Sheet Ticker
                    </a>
                </nav>

                <div class="sidebar-section-label">Leads Intelligence</div>
                <nav class="nav flex-column">
                    <a class="nav-link {{ request()->is('admin/intelligence') ? 'active' : '' }}" href="/admin/intelligence">
                        <i class="fa-solid fa-brain"></i> Intel Dashboard
                    </a>
                    <a class="nav-link {{ request()->is('admin/intelligence/search*') || request()->is('admin/intelligence/properties*') ? 'active' : '' }}" href="/admin/intelligence/search">
                        <i class="fa-solid fa-magnifying-glass-location"></i> Global Search
                    </a>
                    <a class="nav-link {{ request()->is('admin/intelligence/review*') ? 'active' : '' }}" href="/admin/intelligence/review">
                        <i class="fa-solid fa-clipboard-check"></i> AI Review Queue
                    </a>
                    <a class="nav-link {{ request()->is('admin/intelligence/agents*') ? 'active' : '' }}" href="/admin/intelligence/agents">
                        <i class="fa-solid fa-user-tie"></i> Global Agents
                    </a>
                    <a class="nav-link {{ request()->is('admin/intelligence/locations*') ? 'active' : '' }}" href="/admin/intelligence/locations">
                        <i class="fa-solid fa-earth-asia"></i> Global Locations
                    </a>
                </nav>

                <div class="sidebar-section-label">Governance &amp; Trust</div>
                <nav class="nav flex-column">
                    <a class="nav-link {{ request()->is('admin/moderation') || (request()->is('admin/moderation/*') && !request()->is('admin/moderation/reports')) ? 'active' : '' }}" href="/admin/moderation">
                        <i class="fa-solid fa-shield-halved"></i> Moderation
                    </a>
                    <a class="nav-link {{ request()->is('admin/moderation/reports*') ? 'active' : '' }}" href="/admin/moderation/reports">
                        <i class="fa-solid fa-flag"></i> Abuse Reports
                    </a>
                    <a class="nav-link {{ request()->is('admin/agency-verification*') ? 'active' : '' }}" href="/admin/agency-verification">
                        <i class="fa-solid fa-building-circle-check"></i> Verification
                    </a>
                </nav>

                <div class="sidebar-section-label">Intelligence &amp; Access</div>
                <nav class="nav flex-column">
                    <a class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}" href="/admin/reports">
                        <i class="fa-solid fa-chart-line"></i> Global Reports
                    </a>
                    <a class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="/admin/users">
                        <i class="fa-solid fa-users-gear"></i> Users &amp; Roles
                    </a>
                    <a class="nav-link {{ request()->is('admin/login-history*') ? 'active' : '' }}" href="/admin/login-history">
                        <i class="fa-solid fa-clock-rotate-left"></i> Login History
                    </a>
                    <a class="nav-link {{ request()->is('admin/audit-logs*') ? 'active' : '' }}" href="/admin/audit-logs">
                        <i class="fa-solid fa-clipboard-list"></i> Audit Logs
                    </a>
                    <a class="nav-link {{ request()->is('admin/settings*') ? 'active' : '' }}" href="/admin/settings">
                        <i class="fa-solid fa-sliders"></i> Platform Settings
                    </a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <nav class="nav flex-column">
                    <a class="nav-link" href="/">
                        <i class="fa-solid fa-store"></i> Public Marketplace
                    </a>
                    <a class="nav-link" href="/profile">
                        <i class="fa-solid fa-user-shield"></i> My Profile
                    </a>
                    <a class="nav-link text-danger" href="/logout">
                        <i class="fa-solid fa-right-from-bracket text-danger"></i> Logout
                    </a>
                </nav>
            </div>
        </aside>

        <!-- MAIN WORKSPACE COLUMN -->
        <div class="admin-main-wrapper">
            <!-- TOP ACTION & STATUS BAR -->
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" onclick="toggleAdminSidebar(true)" aria-label="Open Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div>
                        <div class="fw-bold text-white" style="font-size: 1rem;">@yield('page_title', 'Super Admin Command Center')</div>
                        <div class="d-none d-sm-block" style="font-size: 0.72rem; color: #94a3b8;">@yield('page_subtitle', 'Multi-tenant platform governance & global lead operations')</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="live-clock-pill d-none d-xl-inline-flex">
                        <i class="fa-regular fa-calendar-days text-primary"></i>
                        <span id="navLiveDate" class="text-white fw-semibold">{{ now()->format('D, d M Y') }}</span>
                        <span class="text-secondary">•</span>
                        <span class="live-dot"></span>
                        <span id="navLiveTime" class="text-warning font-monospace fw-bold">{{ now()->format('h:i:s A') }}</span>
                    </div>

                    <a href="/admin/leads/create" class="btn btn-warning text-dark topbar-btn">
                        <i class="fa-solid fa-plus-circle"></i> Enter Lead
                    </a>
                    <a href="/admin/agencies/create" class="btn btn-primary topbar-btn">
                        <i class="fa-solid fa-plus"></i> Provision Agency
                    </a>
                    <a href="/" class="btn btn-outline-light topbar-btn d-none d-md-inline-flex">
                        <i class="fa-solid fa-globe"></i> Public Site
                    </a>
                    <a href="/logout" class="btn btn-outline-danger topbar-btn d-none d-sm-inline-flex">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                </div>
            </header>

            <!-- MAIN BODY -->
            <main class="admin-content">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleAdminSidebar(open) {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('show', open);
            backdrop.classList.toggle('show', open);
        }

        function updateNavLiveClock() {
            const now = new Date();
            const dateStr = now.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
            const timeStr = now.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            const d = document.getElementById('navLiveDate');
            const t = document.getElementById('navLiveTime');
            if (d) d.textContent = dateStr;
            if (t) t.textContent = timeStr;
        }
        setInterval(updateNavLiveClock, 1000);
        updateNavLiveClock();
    </script>
    @stack('scripts')
</body>
</html>
