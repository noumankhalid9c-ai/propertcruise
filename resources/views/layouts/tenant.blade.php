<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Agency Workspace') — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pc-navy: #0f172a;
            --pc-royal-blue: #0284c7;
            --pc-light-grey: #f8fafc;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
        }
        .tenant-sidebar {
            background: #0f172a;
            min-height: 100vh;
            color: #94a3b8;
            padding: 24px 16px;
        }
        .tenant-sidebar .nav-link {
            color: #94a3b8;
            font-weight: 600;
            border-radius: 8px;
            margin-bottom: 4px;
            padding: 10px 16px;
            transition: all 0.2s;
        }
        .tenant-sidebar .nav-link:hover, .tenant-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .card-box {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            padding: 24px;
        }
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
                    <h6 class="fw-bold text-white mb-0">{{ auth()->user()->company->name ?? 'Apex Properties DHA' }}</h6>
                    <span class="badge bg-primary text-uppercase" style="font-size: 0.65rem;">Agency Workspace</span>
                    <div class="text-white-50 mt-1" style="font-size: 0.75rem;"><i class="fa-solid fa-location-dot me-1"></i> Lahore, Pakistan</div>
                </div>

                <ul class="nav flex-column mb-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('workspace') ? 'active' : '' }}" href="/workspace">
                            <i class="fa-solid fa-gauge-high me-2"></i> Workspace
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
    @stack('scripts')
</body>
</html>

