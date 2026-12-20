<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboard Your Agency — Property Cruise Lahore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0284c7;
            --primary-dark: #0369a1;
            --dark: #0f172a;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .hero-banner {
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 100%);
            color: white;
            padding: 60px 0 80px;
        }
        .card-onboarding {
            border: none;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            margin-top: -50px;
            background: #ffffff;
        }
        .step-pill {
            font-size: 0.8rem;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 50px;
            background: #e0f2fe;
            color: #0284c7;
        }
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
        }
        .benefit-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 20px;
        }
        .benefit-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(2, 132, 199, 0.1);
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #0f172a;">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/">
                <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY <span class="text-info">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/packages" class="text-white-50 text-decoration-none small fw-semibold">View Packages</a>
                <a href="/properties" class="text-white-50 text-decoration-none small fw-semibold">Marketplace</a>
                <a href="/workspace" class="btn btn-outline-info btn-sm px-3 rounded-pill fw-semibold">CRM Demo</a>
            </div>
        </div>
    </nav>

    <!-- HEADER BANNER -->
    <div class="hero-banner text-center">
        <div class="container">
            <span class="step-pill mb-3 d-inline-block">14-DAY RISK-FREE WORKSPACE TRIAL</span>
            <h1 class="display-5 fw-extrabold text-white mb-2">Launch Your Agency Operating System</h1>
            <p class="lead text-light opacity-75 max-w-lg mx-auto">
                Join Lahore's leading real estate agencies with automated lead routing, 13-stage CRM, inventory syndication, and commission payouts.
            </p>
        </div>
    </div>

    <!-- MAIN FORM CONTAINER -->
    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card card-onboarding p-4 p-md-5">
                    @if(session('success'))
                        <div class="alert alert-success d-flex align-items-center p-3 mb-4 rounded-3" role="alert">
                            <i class="fa-solid fa-circle-check fs-4 me-3 text-success"></i>
                            <div>
                                <h5 class="alert-heading fw-bold mb-1">Registration Complete!</h5>
                                <p class="mb-0">{{ session('success') }}</p>
                                <a href="/workspace" class="btn btn-success btn-sm mt-2 fw-semibold">Enter Agency Workspace</a>
                            </div>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger p-3 mb-4 rounded-3">
                            <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Please check the errors below:</h6>
                            <ul class="mb-0 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row g-5">
                        <!-- Left: Benefits -->
                        <div class="col-md-5 border-end pe-md-4">
                            <h4 class="fw-bold text-dark mb-4">What Your Agency Gets</h4>

                            <div class="benefit-item">
                                <div class="benefit-icon"><i class="fa-solid fa-diagram-project"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1">13-Stage Visual CRM</h6>
                                    <p class="small text-muted mb-0">Drag & drop leads from New Inquiry to Token Deposited, Registry, and Commission Closed.</p>
                                </div>
                            </div>

                            <div class="benefit-item">
                                <div class="benefit-icon"><i class="fa-solid fa-users-gear"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1">Fair Lead Distribution</h6>
                                    <p class="small text-muted mb-0">Automated round-robin distribution with agent capacity limits and response SLA timers.</p>
                                </div>
                            </div>

                            <div class="benefit-item">
                                <div class="benefit-icon"><i class="fa-solid fa-calculator"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1">Automatic Commission Splits</h6>
                                    <p class="small text-muted mb-0">Configurable 60% agent / 15% manager / 25% agency splits calculated automatically upon deal closing.</p>
                                </div>
                            </div>

                            <div class="benefit-item">
                                <div class="benefit-icon"><i class="fa-solid fa-building-circle-check"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1">Verified Lahore Syndication</h6>
                                    <p class="small text-muted mb-0">Publish properties to DHA, Bahria, and Gulberg marketplace with verified badges.</p>
                                </div>
                            </div>

                            <div class="benefit-item">
                                <div class="benefit-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                                <div>
                                    <h6 class="fw-bold mb-1">Staff Payroll & Attendance</h6>
                                    <p class="small text-muted mb-0">Itemized payslips including basic salary, deal bonuses, and advance deductions.</p>
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 mt-4 border">
                                <small class="text-muted d-block mb-1"><i class="fa-solid fa-lock text-success me-1"></i> <strong>Multi-Tenant Privacy</strong></small>
                                <small class="text-muted">Your private inventory, client contacts, and deals are isolated strictly under tenant boundaries.</small>
                            </div>
                        </div>

                        <!-- Right: Registration Form -->
                        <div class="col-md-7 ps-md-4">
                            <h4 class="fw-bold text-dark mb-1">Create Agency Workspace</h4>
                            <p class="text-muted small mb-4">Start your 14-day free trial. Instant provisioning in under 30 seconds.</p>

                            <form action="/register-agency" method="POST">
                                @csrf

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-muted">Agency / Brokerage Name <span class="text-danger">*</span></label>
                                        <input type="text" name="company_name" class="form-control" placeholder="e.g. Al-Miraj Real Estate & Builders" value="{{ old('company_name') }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Agency Email <span class="text-danger">*</span></label>
                                        <input type="email" name="company_email" class="form-control" placeholder="info@agency.pk" value="{{ old('company_email') }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Official Phone / WhatsApp <span class="text-danger">*</span></label>
                                        <input type="tel" name="phone" class="form-control" placeholder="+92 300 1234567" value="{{ old('phone') }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Operating City <span class="text-danger">*</span></label>
                                        <select name="city" class="form-select" required>
                                            <option value="Lahore" selected>Lahore (Primary Market)</option>
                                            <option value="Islamabad">Islamabad</option>
                                            <option value="Karachi">Karachi</option>
                                            <option value="Rawalpindi">Rawalpindi</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">SaaS Package Tier <span class="text-danger">*</span></label>
                                        <select name="package_id" class="form-select" required>
                                            @foreach($packages as $pkg)
                                                <option value="{{ $pkg->id }}" {{ (request('package_id') == $pkg->id || $pkg->tier->value === 'premium') ? 'selected' : '' }}>
                                                    {{ $pkg->name }} (PKR {{ number_format($pkg->monthly_price) }}/mo)
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <hr class="my-4">

                                    <h6 class="fw-bold text-dark mb-0">Principal Broker / Owner Credentials</h6>
                                    <p class="text-muted small mb-2">You will use this account to log in and manage your agency staff and workspace.</p>

                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-muted">Owner Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="owner_name" class="form-control" placeholder="e.g. Mian Tariq Mahmood" value="{{ old('owner_name') }}" required>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-muted">Owner Login Email <span class="text-danger">*</span></label>
                                        <input type="email" name="owner_email" class="form-control" placeholder="tariq@agency.pk" value="{{ old('owner_email') }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password" class="form-control" placeholder="At least 8 characters" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Confirm Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
                                    </div>

                                    <div class="col-12">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="termsCheck" required checked>
                                            <label class="form-check-label small text-muted" for="termsCheck">
                                                I agree to the <a href="/terms" target="_blank" class="text-primary text-decoration-none">Terms of Service</a>, verified listing policies, and agency dispute standards.
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 fs-6 shadow-sm">
                                            <i class="fa-solid fa-rocket me-2"></i> Provision Workspace & Start Free Trial
                                        </button>
                                        <small class="text-muted text-center d-block mt-2">
                                            No credit card required. 14 days full access to all features.
                                        </small>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="bg-dark text-white-50 py-4 border-top border-secondary text-center small">
        <div class="container">
            <p class="mb-1">© {{ date('Y') }} Property Cruise Pakistan. All Rights Reserved. Engineered for Lahore Real Estate.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="/" class="text-white-50 text-decoration-none">Marketplace</a>
                <a href="/packages" class="text-white-50 text-decoration-none">Packages</a>
                <a href="/terms" class="text-white-50 text-decoration-none">Terms & Privacy</a>
                <a href="/contact" class="text-white-50 text-decoration-none">Contact Us</a>
            </div>
        </div>
    </footer>

</body>
</html>

