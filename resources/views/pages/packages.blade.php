<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B2B Agency Packages & Pricing — Property Cruise Lahore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .pricing-card { background: #fff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 36px; transition: all 0.3s; }
        .pricing-card.featured { border: 2px solid #0284c7; box-shadow: 0 20px 30px -10px rgba(2, 132, 199, 0.25); position: relative; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">Marketplace</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="text-center max-w-xl mx-auto mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-1 rounded-pill fw-bold mb-2">AGENCY OPERATING PLATFORM</span>
            <h1 class="fw-extrabold text-dark">Data-Driven SaaS Packages for Agencies</h1>
            <p class="text-muted">Choose the package that fits your agency size in Lahore. Every plan includes CRM, lead distribution, staff permissions, and commission tools.</p>
        </div>

        <div class="row g-4 justify-content-center mb-5">
            @foreach($packages as $pkg)
                <div class="col-md-6 col-lg-3">
                    <div class="pricing-card h-100 d-flex flex-column {{ $pkg->tier->value === 'premium' ? 'featured' : '' }}">
                        @if($pkg->tier->value === 'premium')
                            <span class="position-absolute top-0 start-50 translate-middle badge bg-primary px-3 py-1 rounded-pill shadow-sm">
                                RECOMMENDED
                            </span>
                        @endif
                        <h4 class="fw-bold mb-1">{{ $pkg->name }}</h4>
                        <p class="text-muted small mb-3">{{ $pkg->description }}</p>
                        
                        <div class="mb-4">
                            <span class="fs-2 fw-extrabold text-dark">PKR {{ number_format($pkg->monthly_price) }}</span>
                            <span class="text-muted small">/month</span>
                        </div>

                        <ul class="list-unstyled small mb-4 flex-grow-1">
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> Up to <strong>{{ $pkg->staff_limit }} Staff Accounts</strong></li>
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> <strong>{{ $pkg->monthly_leads_limit }} Verified Leads</strong> / mo</li>
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> <strong>{{ $pkg->listing_limit }} Active Listings</strong></li>
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> <strong>{{ round($pkg->storage_mb / 1024, 1) }} GB</strong> Document Storage</li>
                            <li class="mb-2 {{ $pkg->has_advanced_crm ? '' : 'text-muted text-decoration-line-through' }}">
                                <i class="fa-solid {{ $pkg->has_advanced_crm ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Advanced 13-Stage CRM Pipeline
                            </li>
                            <li class="mb-2 {{ $pkg->has_automated_lead_assignment ? '' : 'text-muted text-decoration-line-through' }}">
                                <i class="fa-solid {{ $pkg->has_automated_lead_assignment ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Automated Round-Robin Lead Assignment
                            </li>
                            <li class="mb-2 {{ $pkg->has_whatsapp_integration ? '' : 'text-muted text-decoration-line-through' }}">
                                <i class="fa-solid {{ $pkg->has_whatsapp_integration ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> WhatsApp Business Integration
                            </li>
                            <li class="mb-2 {{ $pkg->has_payroll_and_attendance ? '' : 'text-muted text-decoration-line-through' }}">
                                <i class="fa-solid {{ $pkg->has_payroll_and_attendance ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Itemized Payroll & Attendance
                            </li>
                            <li class="mb-2 {{ $pkg->has_commission_engine ? '' : 'text-muted text-decoration-line-through' }}">
                                <i class="fa-solid {{ $pkg->has_commission_engine ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Multi-Tier Commission Calculation
                            </li>
                        </ul>

                        <a href="/register-agency?package_id={{ $pkg->id }}" class="btn {{ $pkg->tier->value === 'premium' ? 'btn-primary' : 'btn-outline-primary' }} w-100 rounded-3 fw-bold py-2">
                            Start 14-Day Free Trial
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>

