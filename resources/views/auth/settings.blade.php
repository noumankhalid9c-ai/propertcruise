<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings & Security — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .settings-card { background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/workspace" class="btn btn-outline-primary btn-sm rounded-pill px-3">Workspace</a>
                <a href="/profile" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Profile</a>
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

                @if($errors->any())
                    <div class="alert alert-danger p-3 rounded-3 mb-4 small">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="settings-card mb-4">
                    <h5 class="fw-bold mb-1"><i class="fa-solid fa-lock text-primary me-2"></i>Change Password</h5>
                    <p class="text-muted small mb-4">Ensure your account is protected with a strong, distinct password.</p>

                    <form action="/settings/password" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">New Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Confirm New Password</label>
                                <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat new password" required>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3">
                                    Update Password
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="settings-card">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-shield-halved text-success me-2"></i>Multi-Tenant Security & Isolation</h5>
                        <a href="/login-history" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Sign-In Logs
                        </a>
                    </div>
                    <p class="text-muted small mb-3">Your active tenant boundary is enforced automatically across all requests.</p>
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Tenant Workspace:</span>
                            <strong>{{ auth()->user()->company->name ?? 'Global Platform Scope' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Subdomain / Slug:</span>
                            <code>{{ auth()->user()->company->slug ?? 'central' }}.propertycruise.com</code>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Status:</span>
                            <span class="badge bg-success-subtle text-success">Active & Encrypted</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

