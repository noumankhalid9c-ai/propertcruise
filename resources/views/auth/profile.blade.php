<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile — Propert Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .profile-card { background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERT <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/workspace" class="btn btn-outline-primary btn-sm rounded-pill px-3">Workspace</a>
                <a href="/settings" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Settings</a>
                <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3">Sign Out</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                @if(session('success'))
                    <div class="alert alert-success p-3 rounded-3 mb-4 small">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                    </div>
                @endif

                <div class="profile-card">
                    <div class="d-flex align-items-center gap-4 mb-4 pb-4 border-bottom">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 70px; height: 70px; font-size: 1.8rem;">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-1">{{ auth()->user()->name ?? 'User Name' }}</h4>
                            <span class="badge bg-primary-subtle text-primary fw-semibold me-2">
                                {{ auth()->user()->roles->first()?->name ?? ucfirst(auth()->user()->user_type?->value ?? 'User') }}
                            </span>
                            @if(auth()->user()->company)
                                <span class="badge bg-secondary-subtle text-secondary fw-semibold">
                                    <i class="fa-solid fa-building me-1"></i> {{ auth()->user()->company->name }}
                                </span>
                            @endif
                            <div class="text-muted small mt-1">Email: {{ auth()->user()->email }}</div>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-3">Edit Profile Information</h5>
                    <form action="/profile" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Full Name</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" value="{{ old('phone', auth()->user()->phone) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Email (Read-only)</label>
                                <input type="email" class="form-control bg-light" value="{{ auth()->user()->email }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Designation</label>
                                <input type="text" name="designation" class="form-control" value="{{ old('designation', auth()->user()->designation) }}">
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3">
                                    Save Profile Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
