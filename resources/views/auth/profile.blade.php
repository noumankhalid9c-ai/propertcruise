<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile — Property Cruise</title>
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
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()->isSuperAdmin())
                    <a href="/admin" class="btn btn-outline-danger btn-sm rounded-pill px-3">Super Admin</a>
                @elseif(auth()->user()->company_id)
                    <a href="/workspace" class="btn btn-outline-primary btn-sm rounded-pill px-3">Workspace</a>
                @endif
                <a href="/login-history" class="btn btn-outline-dark btn-sm rounded-pill px-3"><i class="fa-solid fa-clock-rotate-left me-1"></i> Sign-In Logs</a>
                <a href="/settings" class="btn btn-outline-secondary btn-sm rounded-pill px-3"><i class="fa-solid fa-lock me-1"></i> Security</a>
                <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3">Sign Out</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                @if(session('success'))
                    <div class="alert alert-success p-3 rounded-3 mb-4 small">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger p-3 mb-4 rounded-3 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="profile-card mb-4">
                    <!-- HEADER PROFILE SUMMARY -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-4 mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-center gap-4">
                            @if(auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="Avatar" class="rounded-circle object-fit-cover shadow-sm" style="width: 75px; height: 75px;">
                            @else
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 75px; height: 75px; font-size: 1.8rem;">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                </div>
                            @endif
                            <div>
                                <h4 class="fw-bold text-dark mb-1">{{ auth()->user()->name }}</h4>
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                                    <span class="badge bg-primary rounded-pill px-3 py-1">
                                        {{ auth()->user()->roles->first()?->name ?? ucfirst(auth()->user()->user_type?->value ?? 'User') }}
                                    </span>
                                    @if(auth()->user()->company)
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">
                                            <i class="fa-solid fa-building me-1"></i> {{ auth()->user()->company->name }}
                                        </span>
                                    @endif
                                    @if(auth()->user()->isActive())
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Account Active</span>
                                    @elseif(auth()->user()->isSuspended())
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Account Suspended</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Inactive</span>
                                    @endif
                                </div>
                                <span class="text-muted small"><i class="fa-regular fa-envelope me-1"></i> {{ auth()->user()->email }}</span>
                            </div>
                        </div>

                        <div>
                            <a href="/settings" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                <i class="fa-solid fa-key me-1"></i> Change Password
                            </a>
                        </div>
                    </div>

                    <!-- ACCOUNT STATUS & DATES SUMMARY -->
                    <div class="row g-3 p-3 bg-light rounded-3 mb-4">
                        <div class="col-md-3 col-6">
                            <span class="text-muted small d-block">Account Status</span>
                            <span class="fw-bold text-dark text-capitalize">{{ auth()->user()->status ?? 'active' }}</span>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted small d-block">Email Verification</span>
                            @if(auth()->user()->email_verified_at)
                                <span class="badge bg-success-subtle text-success border rounded-pill px-2 py-1 small">
                                    <i class="fa-solid fa-check me-1"></i> Verified
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border rounded-pill px-2 py-1 small">
                                    Pending Verification
                                </span>
                            @endif
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted small d-block">Last Sign-In</span>
                            <span class="fw-semibold text-dark small">{{ auth()->user()->last_login_at ? auth()->user()->last_login_at->format('M d, Y h:i A') : 'Never' }}</span>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted small d-block">Member Since</span>
                            <span class="fw-semibold text-dark small">{{ auth()->user()->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>

                    <!-- PROFILE EDIT FORM -->
                    <h5 class="fw-bold text-dark mb-3">Update Profile Information</h5>
                    <form action="/profile" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Email Address (Fixed)</label>
                                <input type="email" class="form-control bg-light" value="{{ auth()->user()->email }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" value="{{ old('phone', auth()->user()->phone) }}" placeholder="0300-1234567">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">WhatsApp Line</label>
                                <input type="tel" name="whatsapp" class="form-control" value="{{ old('whatsapp', auth()->user()->whatsapp) }}" placeholder="0300-1234567">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Designation</label>
                                <input type="text" name="designation" class="form-control" value="{{ old('designation', auth()->user()->designation) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Department</label>
                                <input type="text" class="form-control bg-light" value="{{ auth()->user()->department ?? 'General' }}" disabled>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Branch</label>
                                <input type="text" class="form-control bg-light" value="{{ auth()->user()->branch ?? 'Head Office' }}" disabled>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-muted">Profile Avatar (JPG, PNG, WebP · Max 2MB)</label>
                                <input type="file" name="avatar" class="form-control">
                            </div>
                            <div class="col-12 mt-4 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-pill shadow-sm">
                                    <i class="fa-solid fa-save me-2"></i> Save Profile Details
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
