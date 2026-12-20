<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Cruise — Real Estate B2B & B2C Marketplace | Lahore, Pakistan</title>
    <!-- Bootstrap 5 CSS & FontAwesome Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0284c7;
            --primary-dark: #0369a1;
            --accent: #10b981;
            --dark: #0f172a;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #334155;
            background-color: #f8fafc;
        }
        .navbar-brand {
            font-weight: 800;
            letter-spacing: -0.5px;
            color: var(--dark);
        }
        .hero-section {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(3, 105, 161, 0.8) 100%),
                        url('https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=2000&q=80') center/cover;
            padding: 90px 0 110px;
            color: #fff;
            position: relative;
        }
        .search-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.25);
            padding: 24px;
            color: #1e293b;
        }
        .nav-pills .nav-link {
            font-weight: 600;
            border-radius: 8px;
            color: #64748b;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary);
            color: #fff;
        }
        .property-card {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .property-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        .property-img {
            height: 220px;
            object-fit: cover;
            width: 100%;
        }
        .badge-verified {
            background: #10b981;
            color: #fff;
            font-size: 0.75rem;
            padding: 5px 10px;
            border-radius: 30px;
        }
        .pricing-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            padding: 32px;
            transition: all 0.3s;
        }
        .pricing-card.featured {
            border: 2px solid var(--primary);
            box-shadow: 0 20px 30px -10px rgba(2, 132, 199, 0.2);
            position: relative;
        }
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            padding: 10px 24px;
            font-weight: 600;
            border-radius: 10px;
        }
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        .navbar-public .navbar-brand {
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
        }
        .navbar-public .nav-link {
            white-space: nowrap;
            font-size: 0.86rem;
            padding: 0.45rem 0.65rem !important;
            color: #475569;
            border-radius: 8px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .navbar-public .nav-link:hover {
            color: var(--primary);
            background-color: rgba(2, 132, 199, 0.06);
        }
        .navbar-public .nav-link.active {
            color: var(--primary);
            background-color: rgba(2, 132, 199, 0.1);
            font-weight: 700;
        }
        .navbar-public .nav-action-btn {
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            padding: 0.46rem 0.9rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-add-property-pro {
            background: linear-gradient(135deg, #059669 0%, #10b981 55%, #0d9488 100%);
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.25);
            position: relative;
            overflow: hidden;
        }
        .btn-add-property-pro:hover {
            background: linear-gradient(135deg, #047857 0%, #059669 60%, #0f766e 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }
        .btn-add-property-pro .free-tag {
            background: rgba(255, 255, 255, 0.22);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            padding: 2px 6px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        /* Live Ticker Multi-Card Slider */
        .home-ticker-section {
            background: linear-gradient(155deg, #070b14 0%, #0f172a 60%, #0c1a30 100%);
            color: #f8fafc;
            position: relative;
            overflow: hidden;
        }
        .home-ticker-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            display: inline-block;
            animation: homeTickerPulse 1.6s infinite ease-in-out;
        }
        @keyframes homeTickerPulse {
            0%, 100% { opacity: 0.45; transform: scale(0.85); }
            50% { opacity: 1; transform: scale(1.25); }
        }
        .ticker-slider-viewport {
            overflow: hidden;
            width: 100%;
            mask-image: linear-gradient(to right, transparent 0%, #000 3%, #000 97%, transparent 100%);
            -webkit-mask-image: linear-gradient(to right, transparent 0%, #000 3%, #000 97%, transparent 100%);
        }
        .ticker-rows-stack {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .ticker-slider-track {
            display: flex;
            gap: 16px;
            will-change: transform;
        }
        .home-ticker-card {
            flex: 0 0 340px;
            width: 340px;
            background: rgba(30, 41, 59, 0.78);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 16px;
            padding: 16px 18px;
            cursor: pointer;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .home-ticker-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #38bdf8, #10b981, #f59e0b);
        }
        .home-ticker-card:hover {
            border-color: rgba(56, 189, 248, 0.65);
            background: rgba(30, 41, 59, 0.96);
            box-shadow: 0 14px 30px -10px rgba(0, 0, 0, 0.6);
        }
        .ticker-mini-field {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 9px;
            padding: 5px 8px;
            font-size: 0.73rem;
        }
        @media (max-width: 767.98px) {
            .home-ticker-card {
                flex: 0 0 285px;
                width: 285px;
            }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-xl navbar-light bg-white py-2.5 border-bottom sticky-top shadow-sm navbar-public">
        <div class="container-fluid px-3 px-lg-4" style="max-width: 1400px;">
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand fs-4 mb-0" href="/">
                    <i class="fa-solid fa-compass text-primary me-2"></i>PROPERT <span class="text-primary ms-1">CRUISE</span>
                </a>
                <span class="badge bg-primary-subtle text-primary px-2 py-1 rounded-pill small fw-semibold" style="white-space: nowrap;">
                    <i class="fa-solid fa-location-dot me-1"></i> Lahore
                </span>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse align-items-center" id="navMenu">
                <ul class="navbar-nav mx-auto my-2 my-xl-0 align-items-xl-center gap-1 fw-semibold">
                    <li class="nav-item"><a class="nav-link active" href="/properties">Marketplace</a></li>
                    <li class="nav-item"><a class="nav-link" href="/societies">Lahore Societies</a></li>
                    <li class="nav-item"><a class="nav-link" href="/packages">B2B Packages</a></li>
                    <li class="nav-item"><a class="nav-link" href="/workspace">Agency CRM</a></li>
                    <li class="nav-item"><a class="nav-link" href="/admin">Platform Admin</a></li>
                </ul>
                <div class="d-flex align-items-center flex-wrap flex-xl-nowrap gap-2 mt-2 mt-xl-0">
                    <a href="/properties/create" class="btn btn-add-property-pro fw-bold rounded-pill nav-action-btn">
                        <i class="fa-solid fa-circle-plus"></i>
                        <span>Add Property</span>
                        <span class="free-tag">Free</span>
                    </a>
                    <a href="/login" class="btn btn-outline-secondary fw-semibold rounded-3 nav-action-btn">
                        <i class="fa-regular fa-user"></i> Portal Login
                    </a>
                    <a href="/register-agency" class="btn btn-primary fw-semibold rounded-3 nav-action-btn">
                        Join as Agency
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero-section text-center text-md-start">
        <div class="container">
            <div class="row align-items-center justify-content-between g-5">
                <div class="col-lg-6">
                    <span class="badge bg-white text-primary px-3 py-2 rounded-pill fw-bold mb-3 shadow-sm">
                        <i class="fa-solid fa-bolt me-1 text-warning"></i> Zameen-Style Marketplace + Zoho-Style Agency CRM
                    </span>
                    <h1 class="display-4 fw-extrabold text-white lh-sm mb-3">
                        Real Estate Marketplace & Agency Operating System
                    </h1>
                    <p class="lead text-light mb-4" style="opacity: 0.9;">
                        Connect buyers, sellers, and premier Lahore agencies. Search DHA, Bahria Town, Lake City, and Gulberg with full multi-tenant CRM automation.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="/properties/create" class="btn btn-success btn-lg px-4 rounded-pill fw-bold shadow">
                            <i class="fa-solid fa-plus-circle me-2"></i> + List Your Property Free
                        </a>
                        <a href="/properties" class="btn btn-outline-light btn-lg px-4 rounded-pill fw-semibold">
                            <i class="fa-solid fa-magnifying-glass me-2"></i> Explore Marketplace
                        </a>
                    </div>
                    <div class="d-flex flex-wrap gap-4 text-white small">
                        <div><i class="fa-solid fa-shield-halved text-success me-2 fs-5"></i> 100% Verified Listings</div>
                        <div><i class="fa-solid fa-building text-info me-2 fs-5"></i> Multi-Tenant Workspaces</div>
                        <div><i class="fa-brands fa-whatsapp text-success me-2 fs-5"></i> Instant Lead Delivery</div>
                    </div>
                </div>

                <!-- SEARCH CARD -->
                <div class="col-lg-6">
                    <div class="search-card text-start">
                        <form action="/properties" method="GET" id="heroSearchForm">
                            <input type="hidden" name="purpose" id="purposeInput" value="for_sale">

                            <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active" onclick="document.getElementById('purposeInput').value='for_sale';">Buy</button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" onclick="document.getElementById('purposeInput').value='for_rent';">Rent</button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" onclick="document.getElementById('purposeInput').value='for_sale'; document.getElementById('propTypeSelect').value='commercial_plot';">Commercial</button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link" onclick="document.getElementById('purposeInput').value='for_sale'; document.getElementById('propTypeSelect').value='residential_plot';">Plots</button>
                                </li>
                            </ul>

                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold text-muted">City & Society</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-location-dot text-muted"></i></span>
                                        <select class="form-select bg-light border-start-0" name="location_id" id="societySelect">
                                            <option value="">All Lahore Locations (DHA, Bahria, Gulberg...)</option>
                                            @foreach($societies as $soc)
                                                <option value="{{ $soc->id }}">{{ $soc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Property Type</label>
                                    <select class="form-select bg-light" name="property_type" id="propTypeSelect">
                                        <option value="">All Property Types</option>
                                        <option value="house">House / Villa</option>
                                        <option value="residential_plot">Residential Plot</option>
                                        <option value="commercial_plot">Commercial Plot</option>
                                        <option value="flat">Flat / Apartment</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Size in Marla / Kanal</label>
                                    <select class="form-select bg-light" name="size_marla">
                                        <option value="">Any Size</option>
                                        <option value="5">5 Marla (1,125 sq ft)</option>
                                        <option value="10">10 Marla (2,250 sq ft)</option>
                                        <option value="20">1 Kanal (4,500 sq ft)</option>
                                        <option value="40">2 Kanal (9,000 sq ft)</option>
                                    </select>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-6 shadow">
                                        <i class="fa-solid fa-magnifying-glass me-2"></i> Explore Lahore Properties
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- KEY STATS -->
    <section class="py-4 bg-white border-bottom shadow-sm">
        <div class="container">
            <div class="row text-center g-3">
                <div class="col-6 col-md-3">
                    <h3 class="fw-bold text-primary mb-0">{{ $societiesCount }}+</h3>
                    <div class="text-muted small">Lahore Societies & Phases</div>
                </div>
                <div class="col-6 col-md-3">
                    <h3 class="fw-bold text-success mb-0">100%</h3>
                    <div class="text-muted small">Verified Title Moderation</div>
                </div>
                <div class="col-6 col-md-3">
                    <h3 class="fw-bold text-primary mb-0">{{ $packagesCount }}</h3>
                    <div class="text-muted small">B2B SaaS Package Tiers</div>
                </div>
                <div class="col-6 col-md-3">
                    <h3 class="fw-bold text-warning mb-0">< 2 Hours</h3>
                    <div class="text-muted small">Lead Response SLA</div>
                </div>
            </div>
        </div>
    </section>

    <!-- LIVE GOOGLE SHEETS MULTIPLE TICKERS SLIDER -->
    <section class="py-5 home-ticker-section border-bottom border-secondary" id="live-ticker-slider">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h3 class="fw-extrabold text-white mb-0">Live Market Inventory Ticker</h3>
                    <div class="text-secondary small mt-1" id="homeTickerSyncTime">
                        Updated {{ $tickerFeed['last_synced_human'] ?? 'recently' }}
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-dark border border-secondary text-light px-3 py-2 rounded-pill" id="homeTickerRangeBadge">
                        0 of 0
                    </span>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-circle" style="width: 34px; height: 34px;" onclick="slideHomeTicker(-1)" title="Previous">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-circle" style="width: 34px; height: 34px;" onclick="slideHomeTicker(1)" title="Next">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                    <a href="/ticker" class="btn btn-info btn-sm rounded-pill px-3 fw-bold text-dark">
                        <i class="fa-solid fa-tv me-1"></i> Full Board
                    </a>
                </div>
            </div>

            <div class="ticker-slider-viewport" onmouseenter="window.homeTickerHover=true" onmouseleave="window.homeTickerHover=false">
                <div class="ticker-rows-stack">
                    <div class="ticker-slider-track" id="homeTickerTrackRow1"></div>
                    <div class="ticker-slider-track" id="homeTickerTrackRow2"></div>
                </div>
            </div>

            <div id="homeTickerEmpty" class="text-center py-4 text-secondary d-none">
                <i class="fa-solid fa-table-list fs-3 mb-2 text-info"></i>
                <div>No active ticker slides synced yet. <a href="/ticker" class="text-info">Open Live Ticker Board</a>.</div>
            </div>
        </div>
    </section>

    <!-- HOME TICKER DETAIL MODAL -->
    <div class="modal fade" id="homeTickerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border border-secondary rounded-4 text-white" style="background: #0f172a;">
                <div class="modal-header border-bottom border-secondary py-3 px-4">
                    <div>
                        <span id="htModalBadge" class="badge bg-info-subtle text-info rounded-pill px-3 py-1 mb-1">Listing</span>
                        <h5 id="htModalTitle" class="modal-title fw-extrabold text-white mb-0">Details</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3);">
                        <div>
                            <div class="small text-uppercase fw-bold text-secondary">Demand / Value</div>
                            <div id="htModalMetric" class="fs-4 fw-extrabold text-success">—</div>
                        </div>
                        <div id="htModalActions" class="d-flex gap-2 flex-wrap"></div>
                    </div>
                    <div id="htModalGrid" class="row g-2"></div>
                </div>
                <div class="modal-footer border-top border-secondary py-2 px-4">
                    <a href="/ticker" class="btn btn-outline-info btn-sm rounded-pill px-3">Open Full TV Board</a>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- FEATURED PROPERTIES -->
    <section class="py-5" id="explore">
        <div class="container py-3">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="text-primary fw-bold small text-uppercase tracking-wider">Premium Listings</span>
                    <h2 class="fw-bold text-dark mb-0">Featured Properties in Lahore</h2>
                </div>
                <a href="/properties" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold px-3">
                    View All Listings <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                @forelse($properties as $prop)
                    <div class="col-md-6 col-lg-4">
                        <div class="property-card h-100 d-flex flex-column">
                            <div class="position-relative">
                                <a href="/properties/{{ $prop->slug }}">
                                    <img src="{{ $prop->media->first()?->file_url ?? 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80' }}" class="property-img" alt="{{ $prop->title }}">
                                </a>
                                <span class="position-absolute top-0 start-0 m-3 badge-verified">
                                    <i class="fa-solid fa-circle-check me-1"></i> Verified
                                </span>
                                <span class="position-absolute top-0 end-0 m-3 badge bg-dark bg-opacity-75 text-white">
                                    {{ strtoupper($prop->purpose->value) }}
                                </span>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="fs-4 fw-extrabold text-primary mb-1">
                                    PKR {{ number_format($prop->price) }}
                                </div>
                                <h5 class="fw-bold text-dark line-clamp-2 mb-2">
                                    <a href="/properties/{{ $prop->slug }}" class="text-dark text-decoration-none">
                                        {{ $prop->title }}
                                    </a>
                                </h5>
                                <p class="text-muted small mb-3">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $prop->location?->full_path ?? 'Lahore, Pakistan' }}
                                </p>
                                
                                <div class="d-flex justify-content-between border-top border-bottom py-2 text-muted small my-auto">
                                    <span><i class="fa-solid fa-ruler-combined me-1"></i> {{ $prop->size }} {{ ucfirst($prop->size_unit->value) }}</span>
                                    @if($prop->bedrooms)
                                        <span><i class="fa-solid fa-bed me-1"></i> {{ $prop->bedrooms }} Beds</span>
                                    @endif
                                    @if($prop->bathrooms)
                                        <span><i class="fa-solid fa-bath me-1"></i> {{ $prop->bathrooms }} Baths</span>
                                    @endif
                                </div>

                                <div class="mt-3 pt-2 d-flex justify-content-between align-items-center">
                                    <span class="small text-muted fw-semibold">
                                        <i class="fa-solid fa-building text-primary me-1"></i> {{ $prop->company?->name ?? 'Apex Properties DHA' }}
                                    </span>
                                    <a href="/properties/{{ $prop->slug }}" class="btn btn-sm btn-primary rounded-3 px-3 fw-bold">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5">
                        <p class="text-muted">No properties found. Run <code>php artisan db:seed</code> to populate demo listings.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- B2B PACKAGES & SAAS -->
    <section class="py-5 bg-white border-top border-bottom" id="packages">
        <div class="container py-3">
            <div class="text-center max-w-xl mx-auto mb-5">
                <span class="text-primary fw-bold small text-uppercase">Agency Solutions</span>
                <h2 class="fw-bold text-dark">Subscription Packages for Agencies</h2>
                <p class="text-muted">Empower your real estate business with automated lead allocation, CRM Kanban pipeline, and financial operating tools.</p>
            </div>

            <div class="row g-4 justify-content-center">
                @foreach($packages as $pkg)
                    <div class="col-md-6 col-lg-3">
                        <div class="pricing-card h-100 d-flex flex-column {{ $pkg->tier->value === 'premium' ? 'featured' : '' }}">
                            @if($pkg->tier->value === 'premium')
                                <span class="position-absolute top-0 start-50 translate-middle badge bg-primary px-3 py-1 rounded-pill">
                                    MOST POPULAR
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
                                <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> <strong>{{ round($pkg->storage_mb / 1024, 1) }} GB</strong> Storage</li>
                                <li class="mb-2 {{ $pkg->has_advanced_crm ? '' : 'text-muted text-decoration-line-through' }}">
                                    <i class="fa-solid {{ $pkg->has_advanced_crm ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Advanced CRM & Pipeline
                                </li>
                                <li class="mb-2 {{ $pkg->has_whatsapp_integration ? '' : 'text-muted text-decoration-line-through' }}">
                                    <i class="fa-solid {{ $pkg->has_whatsapp_integration ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> WhatsApp Automation
                                </li>
                                <li class="mb-2 {{ $pkg->has_payroll_and_attendance ? '' : 'text-muted text-decoration-line-through' }}">
                                    <i class="fa-solid {{ $pkg->has_payroll_and_attendance ? 'fa-check text-success' : 'fa-xmark text-danger' }} me-2"></i> Commission & Payroll Engine
                                </li>
                            </ul>

                            <button class="btn {{ $pkg->tier->value === 'premium' ? 'btn-primary' : 'btn-outline-primary' }} w-100 rounded-3 fw-semibold">
                                Start 14-Day Free Trial
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY CRUISE</h5>
                    <p class="text-white-50 small mb-4">
                        A scalable multi-tenant real estate ecosystem for property discovery, agency operations, lead distribution, and business management.
                    </p>
                    <div class="text-white-50 small">
                        © 2026 Property Cruise. Initial Launch: Lahore, Pakistan.
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="fw-bold mb-3">Platform Links</h6>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2"><a href="/properties" class="text-white-50 text-decoration-none">Properties Search</a></li>
                        <li class="mb-2"><a href="/societies" class="text-white-50 text-decoration-none">Lahore Societies</a></li>
                        <li class="mb-2"><a href="/packages" class="text-white-50 text-decoration-none">SaaS Pricing</a></li>
                        <li class="mb-2"><a href="/register-agency" class="text-white-50 text-decoration-none">Register Agency</a></li>
                        <li class="mb-2"><a href="/workspace" class="text-white-50 text-decoration-none">CRM Workspace</a></li>
                        <li class="mb-2"><a href="/admin" class="text-white-50 text-decoration-none">Admin Center</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="fw-bold mb-3">Company & Legal</h6>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2"><a href="/about" class="text-white-50 text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="/contact" class="text-white-50 text-decoration-none">Contact Us</a></li>
                        <li class="mb-2"><a href="/faq" class="text-white-50 text-decoration-none">Help & FAQs</a></li>
                        <li class="mb-2"><a href="/terms" class="text-white-50 text-decoration-none">Terms of Service</a></li>
                        <li class="mb-2"><a href="/terms" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-bold mb-3">Demo Credentials</h6>
                    <div class="bg-white bg-opacity-10 p-3 rounded-3 small text-white-50">
                        <div><strong>Super Admin:</strong> <code>admin@propertcruise.com</code> / <code>Admin@12345</code></div>
                        <div class="mt-2"><strong>Agency Owner:</strong> <code>tariq@apexproperties.pk</code> / <code>Apex@12345</code></div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            let htFeed = @json($tickerFeed ?? ['slides' => []]);
            let htSlides = htFeed.slides || [];
            let htPlaying = Boolean(htFeed.auto_play ?? true);
            window.homeTickerHover = false;

            const BUFFER_CARDS = 10;
            const CARD_GAP = 16;
            const SPEED_ROW1 = 42; // px per second (right -> left)
            const SPEED_ROW2 = 34; // px per second (subtle parallax right -> left)

            let row1State = { el: null, items: [], nextPtr: 0, offset: 0 };
            let row2State = { el: null, items: [], nextPtr: 0, offset: 0 };
            let lastFrameTs = null;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function badgeStyle(status) {
                const s = (status || '').toLowerCase();
                if (s.includes('biana') || s.includes('sold')) return 'background: rgba(16,185,129,0.2); color: #34d399; border: 1px solid rgba(16,185,129,0.4);';
                if (s.includes('direct')) return 'background: rgba(56,189,248,0.2); color: #38bdf8; border: 1px solid rgba(56,189,248,0.4);';
                if (s.includes('not confirm') || s.includes('pending')) return 'background: rgba(245,158,11,0.2); color: #fbbf24; border: 1px solid rgba(245,158,11,0.4);';
                return 'background: rgba(148,163,184,0.2); color: #cbd5e1; border: 1px solid rgba(148,163,184,0.35);';
            }

            function formatTel(val) {
                let d = String(val || '').replace(/[^\d+]/g, '');
                if (/^3\d{9}$/.test(d)) d = '+92' + d;
                return d;
            }

            function buildCardHtml(s, idx) {
                const raw = s.raw_data || {};
                const fields = Object.entries(raw).filter(([k, v]) => {
                    const val = String(v ?? '').trim();
                    return val !== '' && val.toLowerCase() !== 'send whatsapp' && !['phase', 'block', 'plot no.', 'demand', 'status'].includes(k.toLowerCase());
                }).slice(0, 4);

                return `
                    <div class="home-ticker-card" onclick="openHomeTickerModal(${idx})">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <span class="badge rounded-pill px-2 py-1 fw-bold" style="font-size: 0.68rem; ${badgeStyle(s.badge_text)}">${esc(s.badge_text || 'Active')}</span>
                                <span class="text-secondary" style="font-size: 0.7rem;">Row #${s.row_number}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                                <h6 class="fw-bold text-white mb-0 text-truncate">${esc(s.title)}</h6>
                                ${s.primary_metric ? `<span class="fw-extrabold text-success text-nowrap" style="font-size: 0.95rem;">${esc(s.primary_metric)}</span>` : ''}
                            </div>
                            ${s.subtitle ? `<div class="small text-secondary mb-2 text-truncate" style="font-size: 0.76rem;">${esc(s.subtitle)}</div>` : ''}
                            <div class="row g-1 mt-1">
                                ${fields.map(([k, v]) => `
                                    <div class="col-6">
                                        <div class="ticker-mini-field text-truncate">
                                            <span class="text-secondary">${esc(k)}:</span>
                                            <span class="text-light fw-semibold ms-1">${esc(v)}</span>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top border-secondary pt-2 mt-2" style="font-size: 0.72rem;">
                            <span class="text-info fw-semibold"><i class="fa-regular fa-hand-pointer me-1"></i> View Details</span>
                            <span class="text-secondary">#${idx + 1}</span>
                        </div>
                    </div>
                `;
            }

            function initRow(state, elementId, pool) {
                state.el = document.getElementById(elementId);
                state.items = pool;
                state.offset = 0;
                state.el.innerHTML = '';

                if (!pool.length) return;
                const count = Math.min(BUFFER_CARDS, pool.length);
                let html = '';
                for (let i = 0; i < count; i++) {
                    const entry = pool[i % pool.length];
                    html += buildCardHtml(entry.s, entry.idx);
                }
                state.nextPtr = count % pool.length;
                state.el.innerHTML = html;
                state.el.style.transform = 'translate3d(0, 0, 0)';
            }

            function renderHomeTickerCards() {
                const emptyEl = document.getElementById('homeTickerEmpty');
                const rangeBadge = document.getElementById('homeTickerRangeBadge');

                if (!htSlides.length) {
                    document.getElementById('homeTickerTrackRow1').innerHTML = '';
                    document.getElementById('homeTickerTrackRow2').innerHTML = '';
                    emptyEl.classList.remove('d-none');
                    rangeBadge.textContent = '0 of 0';
                    return;
                }

                emptyEl.classList.add('d-none');
                const row1Pool = [];
                const row2Pool = [];
                htSlides.forEach((s, idx) => {
                    if (idx % 2 === 0) row1Pool.push({ s, idx });
                    else row2Pool.push({ s, idx });
                });

                initRow(row1State, 'homeTickerTrackRow1', row1Pool);
                initRow(row2State, 'homeTickerTrackRow2', row2Pool.length ? row2Pool : row1Pool);
                rangeBadge.textContent = `${htSlides.length.toLocaleString()} Live Properties`;
            }

            function advanceRow(state, deltaPx) {
                if (!state.el || !state.items.length || !state.el.firstElementChild) return;
                const firstCard = state.el.firstElementChild;
                const stepWidth = firstCard.getBoundingClientRect().width + CARD_GAP;
                state.offset += deltaPx;

                while (state.offset >= stepWidth) {
                    state.offset -= stepWidth;
                    state.el.removeChild(state.el.firstElementChild);
                    const nextEntry = state.items[state.nextPtr];
                    state.nextPtr = (state.nextPtr + 1) % state.items.length;
                    const temp = document.createElement('div');
                    temp.innerHTML = buildCardHtml(nextEntry.s, nextEntry.idx).trim();
                    state.el.appendChild(temp.firstElementChild);
                }

                while (state.offset < 0) {
                    const lastCard = state.el.lastElementChild;
                    if (!lastCard) break;
                    state.el.removeChild(lastCard);
                    state.el.insertBefore(lastCard, state.el.firstElementChild);
                    state.offset += stepWidth;
                }

                state.el.style.transform = `translate3d(-${state.offset.toFixed(2)}px, 0, 0)`;
            }

            function animateTickers(ts) {
                if (lastFrameTs !== null && htPlaying && !window.homeTickerHover && htSlides.length) {
                    const dt = Math.min(0.05, (ts - lastFrameTs) / 1000);
                    advanceRow(row1State, SPEED_ROW1 * dt);
                    advanceRow(row2State, SPEED_ROW2 * dt);
                }
                lastFrameTs = ts;
                requestAnimationFrame(animateTickers);
            }

            window.slideHomeTicker = function (delta) {
                if (!htSlides.length) return;
                const step = (window.innerWidth < 768 ? 301 : 356) * delta;
                advanceRow(row1State, step);
                advanceRow(row2State, step);
            };

            window.openHomeTickerModal = function (idx) {
                const s = htSlides[idx];
                if (!s) return;
                document.getElementById('htModalTitle').textContent = s.title || 'Listing Details';
                document.getElementById('htModalBadge').textContent = s.badge_text || `Row #${s.row_number}`;
                document.getElementById('htModalMetric').textContent = s.primary_metric || 'Active';

                const raw = s.raw_data || {};
                const entries = Object.entries(raw).filter(([, v]) => String(v ?? '').trim() !== '');
                document.getElementById('htModalGrid').innerHTML = entries.map(([k, v]) => {
                    const str = String(v).trim();
                    let rendered = esc(str);
                    if (/^https?:\/\//i.test(str)) rendered = `<a href="${esc(str)}" target="_blank" class="text-info">${esc(str)}</a>`;
                    else if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str)) rendered = `<a href="mailto:${esc(str)}" class="text-info">${esc(str)}</a>`;
                    return `
                        <div class="col-md-6">
                            <div class="p-2 px-3 rounded-3 border border-secondary" style="background: rgba(30,41,59,0.65);">
                                <div class="text-secondary text-uppercase fw-bold" style="font-size: 0.68rem;">${esc(k)}</div>
                                <div class="text-white fw-semibold small">${rendered}</div>
                            </div>
                        </div>
                    `;
                }).join('');

                const tel = formatTel(raw['Number'] || raw['Phone'] || raw['Mobile'] || '');
                const actionsEl = document.getElementById('htModalActions');
                if (tel && tel.length >= 7) {
                    actionsEl.innerHTML = `
                        <a href="tel:${esc(tel)}" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold"><i class="fa-solid fa-phone me-1"></i> ${esc(tel)}</a>
                        <a href="https://wa.me/${esc(tel.replace(/^\+/, ''))}" target="_blank" class="btn btn-success btn-sm rounded-pill px-3 fw-bold"><i class="fa-brands fa-whatsapp me-1"></i> WhatsApp</a>
                    `;
                } else {
                    actionsEl.innerHTML = '';
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('homeTickerModal')).show();
            };

            async function pollHomeTicker() {
                try {
                    const url = `/ticker/feed?hash=${encodeURIComponent(htFeed.sync_hash || '')}&updated_at=${encodeURIComponent(htFeed.last_synced_at || '')}`;
                    const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!resp.ok) return;
                    const json = await resp.json();
                    if (json.last_synced_human) {
                        document.getElementById('homeTickerSyncTime').textContent = 'Updated ' + json.last_synced_human;
                    }
                    if (json.changed && json.data) {
                        htFeed = json.data;
                        htSlides = htFeed.slides || [];
                        renderHomeTickerCards();
                    }
                } catch (e) {}
            }

            renderHomeTickerCards();
            requestAnimationFrame(animateTickers);
            setInterval(pollHomeTicker, Math.max(15000, (htFeed.sync_interval_seconds || 60) * 1000));
        })();
    </script>
</body>
</html>

