<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Super Admin Control Center') — Propert Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pc-navy: #0f172a;
            --pc-navy-dark: #0b1120;
            --pc-royal-blue: #0284c7;
            --pc-gold: #f59e0b;
            --pc-light-grey: #f8fafc;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--pc-navy);
            color: #f8fafc;
            min-height: 100vh;
        }
        .admin-sidebar {
            background-color: var(--pc-navy-dark);
            min-height: 100vh;
            border-right: 1px solid #334155;
            padding: 24px 16px;
        }
        .admin-sidebar .nav-link {
            color: #94a3b8;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 10px;
            margin-bottom: 4px;
            transition: all 0.2s;
        }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active {
            background-color: rgba(2, 132, 199, 0.15);
            color: #38bdf8;
        }
        .admin-card {
            background: #1e293b;
            border-radius: 16px;
            border: 1px solid #334155;
            padding: 24px;
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- TOP NAVBAR -->
    <nav class="navbar navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: var(--pc-navy-dark);">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERT CRUISE <span class="badge bg-danger ms-2 fs-6">SUPER ADMIN</span>
            </a>
            <div class="d-none d-lg-flex align-items-center gap-2 px-3 py-1 rounded-pill border border-secondary" style="background: rgba(30, 41, 59, 0.6); font-size: 0.8rem;">
                <i class="fa-regular fa-calendar-days text-primary"></i>
                <span id="navLiveDate" class="text-white fw-semibold">{{ now()->format('D, d M Y') }}</span>
                <span class="text-secondary mx-1">•</span>
                <i class="fa-regular fa-clock text-warning"></i>
                <span id="navLiveTime" class="text-warning font-monospace fw-bold">{{ now()->format('h:i A') }}</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin" class="btn btn-outline-light btn-sm rounded-pill px-3 {{ request()->is('admin') ? 'active' : '' }}"><i class="fa-solid fa-gauge-high me-1"></i> Dashboard</a>
                <a href="/admin/users" class="btn btn-outline-light btn-sm rounded-pill px-3 {{ request()->is('admin/users*') ? 'active' : '' }}"><i class="fa-solid fa-users me-1"></i> Users</a>
                <a href="/admin/login-history" class="btn btn-outline-light btn-sm rounded-pill px-3 {{ request()->is('admin/login-history*') ? 'active' : '' }}"><i class="fa-solid fa-clock-rotate-left me-1"></i> Audit Logins</a>
                <a href="/" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-globe me-1"></i> Public Marketplace</a>
                <a href="/profile" class="btn btn-outline-info btn-sm rounded-pill px-3"><i class="fa-solid fa-user me-1"></i> Profile</a>
                <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- MAIN BODY -->
    <main>
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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

