<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Your Property — Sell or Rent Free | Propert Cruise</title>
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
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .form-section-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            padding: 30px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: border-color 0.2s;
        }
        .form-section-card:hover {
            border-color: #cbd5e1;
        }
        .pill-select-input { display: none; }
        .pill-select-label {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 30px;
            border: 1.5px solid #cbd5e1;
            color: #475569;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #fff;
            margin: 4px;
        }
        .pill-select-input:checked + .pill-select-label {
            background-color: var(--primary);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
            transform: translateY(-1px);
        }
        .amenity-checkbox-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff;
        }
        .amenity-checkbox-card:hover {
            background: #f8fafc;
            border-color: var(--primary);
        }
        .amenity-checkbox-card input:checked ~ span {
            font-weight: 700;
            color: var(--primary);
        }
        .amenity-checkbox-card input:checked ~ i {
            color: var(--primary) !important;
        }
        .photo-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
            margin-top: 15px;
        }
        .photo-preview-item {
            position: relative;
            height: 110px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e2e8f0;
        }
        .photo-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .photo-preview-item .remove-btn {
            position: absolute;
            top: 4px;
            right: 4px;
            background: rgba(220, 38, 38, 0.9);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            font-size: 11px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-upload-zone {
            border: 2px dashed #94a3b8;
            border-radius: 16px;
            padding: 35px 20px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.2s;
        }
        .photo-upload-zone:hover {
            border-color: var(--primary);
            background: #f0f9ff;
        }
        .price-badge-converter {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERT <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Marketplace
                </a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
                <a href="/admin" class="btn btn-dark btn-sm fw-semibold rounded-pill px-3">Super Admin</a>
            </div>
        </div>
    </nav>

    <!-- HEADER HERO BANNER -->
    <div class="py-4 border-bottom shadow-sm" style="background: linear-gradient(135deg, #0f172a, #0369a1); color: #fff;">
        <div class="container py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge bg-success-subtle text-success px-3 py-1 rounded-pill fw-bold text-uppercase mb-2">
                        <i class="fa-solid fa-shield-check me-1"></i> Verified Marketplace Submission
                    </span>
                    <h2 class="fw-extrabold mb-1">List Your Property on Propert Cruise</h2>
                    <p class="text-white-50 mb-0 small">Reach thousands of genuine home buyers, verified investors, and premier estate agents across Pakistan.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-bold" onclick="previewListingModal()">
                        <i class="fa-regular fa-eye me-1"></i> Live Preview Mockup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN FORM CONTAINER -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">

                @if ($errors->any())
                    <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm">
                        <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Please resolve the following errors:</div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="propertySubmissionForm" action="/properties" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- 1. PURPOSE & CATEGORY -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-bullhorn text-primary me-2"></i>1. Purpose & Property Classification</h5>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-2">What is the Purpose of this Listing? <span class="text-danger">*</span></label>
                            <div>
                                <input type="radio" class="pill-select-input" name="purpose" id="purpose_sale" value="for_sale" {{ old('purpose', 'for_sale') === 'for_sale' ? 'checked' : '' }} required>
                                <label class="pill-select-label" for="purpose_sale"><i class="fa-solid fa-tag me-1"></i> For Sale</label>

                                <input type="radio" class="pill-select-input" name="purpose" id="purpose_rent" value="for_rent" {{ old('purpose') === 'for_rent' ? 'checked' : '' }}>
                                <label class="pill-select-label" for="purpose_rent"><i class="fa-solid fa-key me-1"></i> For Rent</label>

                                <input type="radio" class="pill-select-input" name="purpose" id="purpose_lease" value="lease" {{ old('purpose') === 'lease' ? 'checked' : '' }}>
                                <label class="pill-select-label" for="purpose_lease"><i class="fa-solid fa-file-contract me-1"></i> Commercial Lease</label>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Property Type <span class="text-danger">*</span></label>
                                <select name="property_type" id="propertyTypeSelect" class="form-select form-select-lg fw-semibold" required onchange="updateTitlePreview()">
                                    <optgroup label="Residential">
                                        <option value="house" {{ old('property_type', 'house') === 'house' ? 'selected' : '' }}>🏠 House / Villa</option>
                                        <option value="flat" {{ old('property_type') === 'flat' ? 'selected' : '' }}>🏢 Flat / Apartment</option>
                                        <option value="penthouse" {{ old('property_type') === 'penthouse' ? 'selected' : '' }}>🌇 Luxury Penthouse</option>
                                        <option value="farm_house" {{ old('property_type') === 'farm_house' ? 'selected' : '' }}>🏡 Farm House</option>
                                        <option value="upper_portion" {{ old('property_type') === 'upper_portion' ? 'selected' : '' }}>🔼 Upper Portion</option>
                                        <option value="lower_portion" {{ old('property_type') === 'lower_portion' ? 'selected' : '' }}>🔽 Lower Portion</option>
                                    </optgroup>
                                    <optgroup label="Plots & Land">
                                        <option value="residential_plot" {{ old('property_type') === 'residential_plot' ? 'selected' : '' }}>📐 Residential Plot</option>
                                        <option value="commercial_plot" {{ old('property_type') === 'commercial_plot' ? 'selected' : '' }}>🏢 Commercial Plot</option>
                                        <option value="agricultural_land" {{ old('property_type') === 'agricultural_land' ? 'selected' : '' }}>🌾 Agricultural Land</option>
                                    </optgroup>
                                    <optgroup label="Commercial">
                                        <option value="office" {{ old('property_type') === 'office' ? 'selected' : '' }}>💼 Commercial Office</option>
                                        <option value="shop" {{ old('property_type') === 'shop' ? 'selected' : '' }}>🛍️ Shop / Retail Showroom</option>
                                        <option value="building" {{ old('property_type') === 'building' ? 'selected' : '' }}>🏬 Complete Commercial Building</option>
                                        <option value="warehouse" {{ old('property_type') === 'warehouse' ? 'selected' : '' }}>🏭 Warehouse / Godown</option>
                                    </optgroup>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Listing Headline / Title <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="title" id="propertyTitleInput" class="form-control form-control-lg fw-semibold" placeholder="e.g. 1 Kanal Designer Modern House with Pool" value="{{ old('title') }}" required>
                                    <button type="button" class="btn btn-outline-primary" onclick="autoGenerateTitle()" title="Auto-generate title from size, type, and location">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Auto Title
                                    </button>
                                </div>
                                <div class="form-text small text-muted">Click 'Auto Title' to generate a high-performing title based on your inputs.</div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. LOCATION & SOCIETY -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-location-dot text-danger me-2"></i>2. Location & Society</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" id="cityInput" class="form-control" value="{{ old('city', 'Lahore') }}" placeholder="e.g. Lahore" required>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label small fw-bold text-muted">Housing Society / Sector / Project <span class="text-danger">*</span></label>
                                <select name="location_id" id="societySelect" class="form-select fw-semibold" required onchange="updateTitlePreview()">
                                    <option value="">-- Choose Society / Project --</option>
                                    @foreach($societies as $soc)
                                        <option value="{{ $soc->id }}" {{ old('location_id') == $soc->id ? 'selected' : '' }}>
                                            📍 {{ $soc->name }} ({{ $soc->city ?? 'Lahore' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Block / Phase / Sector</label>
                                <input type="text" name="address_details" id="blockInput" class="form-control" placeholder="e.g. Phase 6 Block J, Street 14, Plot 89" value="{{ old('address_details') }}" onchange="updateTitlePreview()">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Nearby Landmark / Location Highlights</label>
                                <input type="text" name="specifications[landmark]" class="form-control" placeholder="e.g. Walking distance from Commercial Market & Mosque" value="{{ old('specifications.landmark') }}">
                            </div>
                        </div>

                        <!-- MAP COORDINATES -->
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-muted"><i class="fa-solid fa-map-pin text-primary me-1"></i> Exact Map Coordinates (Optional for Buyer Navigation)</span>
                                <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none fw-bold" onclick="detectCurrentLocation()">
                                    <i class="fa-solid fa-crosshairs me-1"></i> Use My Current Location
                                </button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <input type="text" name="latitude" id="latInput" class="form-control form-control-sm" placeholder="Latitude (e.g. 31.4826)" value="{{ old('latitude', '31.4826') }}">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="longitude" id="lngInput" class="form-control form-control-sm" placeholder="Longitude (e.g. 74.4532)" value="{{ old('longitude', '74.4532') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. AREA SIZE & SMART PRICE -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-area text-success me-2"></i>3. Property Size & Price</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Area Size <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="any" min="0.1" name="size" id="sizeInput" class="form-control form-control-lg fw-bold" placeholder="e.g. 10 or 1" value="{{ old('size', 10) }}" required oninput="updateTitlePreview()">
                                    <select name="size_unit" id="sizeUnitSelect" class="form-select form-select-lg fw-bold" style="max-width: 140px;" onchange="updateTitlePreview()">
                                        <option value="marla" {{ old('size_unit', 'marla') === 'marla' ? 'selected' : '' }}>Marla</option>
                                        <option value="kanal" {{ old('size_unit') === 'kanal' ? 'selected' : '' }}>Kanal</option>
                                        <option value="sqft" {{ old('size_unit') === 'sqft' ? 'selected' : '' }}>Sq. Ft.</option>
                                        <option value="sqyd" {{ old('size_unit') === 'sqyd' ? 'selected' : '' }}>Sq. Yd.</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Asking Price (PKR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold bg-light">PKR</span>
                                    <input type="number" min="1" step="1000" name="price" id="priceInput" class="form-control form-control-lg fw-bold text-success font-monospace" placeholder="e.g. 35000000" value="{{ old('price', 35000000) }}" required oninput="calculatePriceWords()">
                                </div>
                                <div class="mt-2">
                                    <span id="priceWordsDisplay" class="price-badge-converter shadow-sm">
                                        <i class="fa-solid fa-coins text-warning"></i>
                                        <span>PKR 3.50 Crore (35 Million PKR)</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- INSTALLMENT AVAILABLE -->
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="installmentSwitch" name="specifications[installment_available]" value="1" onchange="toggleInstallmentFields()">
                            <label class="form-check-label fw-bold text-dark small" for="installmentSwitch">
                                <i class="fa-solid fa-calendar-check text-primary me-1"></i> Installment Plan / Flexible Payment Available
                            </label>
                        </div>
                        <div id="installmentContainer" class="row g-3 mt-1 d-none">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Down Payment / Advance</label>
                                <input type="number" name="specifications[down_payment]" class="form-control" placeholder="e.g. 5000000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Monthly Installment Amount</label>
                                <input type="number" name="specifications[monthly_installment]" class="form-control" placeholder="e.g. 150000">
                            </div>
                        </div>
                    </div>

                    <!-- 4. ROOMS, FLOORS & SPECIFICATIONS -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-bed text-warning me-2"></i>4. Rooms, Layout & Construction Specifications</h5>

                        <!-- BEDROOMS PILL -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Bedrooms</label>
                            <div>
                                @foreach([1, 2, 3, 4, 5, 6, 7, 8] as $beds)
                                    <input type="radio" class="pill-select-input" name="bedrooms" id="bed_{{ $beds }}" value="{{ $beds }}" {{ old('bedrooms', 4) == $beds ? 'checked' : '' }}>
                                    <label class="pill-select-label" for="bed_{{ $beds }}">{{ $beds }} {{ $beds === 1 ? 'Bed' : 'Beds' }}</label>
                                @endforeach
                            </div>
                        </div>

                        <!-- BATHROOMS PILL -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Bathrooms</label>
                            <div>
                                @foreach([1, 2, 3, 4, 5, 6, 7] as $baths)
                                    <input type="radio" class="pill-select-input" name="bathrooms" id="bath_{{ $baths }}" value="{{ $baths }}" {{ old('bathrooms', 5) == $baths ? 'checked' : '' }}>
                                    <label class="pill-select-label" for="bath_{{ $baths }}">{{ $baths }} {{ $baths === 1 ? 'Bath' : 'Baths' }}</label>
                                @endforeach
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted">Kitchens</label>
                                <select name="kitchens" class="form-select">
                                    <option value="1">1 Kitchen</option>
                                    <option value="2" selected>2 Kitchens (Dirty/Clean)</option>
                                    <option value="3">3 Kitchens</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted">Car Parking</label>
                                <select name="parking_spaces" class="form-select">
                                    <option value="1">1 Car</option>
                                    <option value="2" selected>2 Cars</option>
                                    <option value="3">3 Cars</option>
                                    <option value="4">4+ Cars</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted">Floors</label>
                                <select name="floors" class="form-select">
                                    <option value="Single Storey">Single Storey</option>
                                    <option value="Double Storey" selected>Double Storey</option>
                                    <option value="Triple Storey (Basement+Ground+1st)">Triple Storey / Basement</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted">Furnishing</label>
                                <select name="furnishing" class="form-select">
                                    <option value="unfurnished" selected>Unfurnished</option>
                                    <option value="semi_furnished">Semi-Furnished</option>
                                    <option value="furnished">Fully Furnished</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Construction Status</label>
                                <select name="construction_status" class="form-select">
                                    <option value="brand_new" selected>✨ Brand New (Never Occupied)</option>
                                    <option value="under_construction">🏗️ Under Construction</option>
                                    <option value="used">🏡 Used / Maintained</option>
                                    <option value="grey_structure">🧱 Grey Structure</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Facing / Orientation</label>
                                <input type="text" name="specifications[facing]" class="form-control" placeholder="e.g. East Open / Park Facing / North" value="{{ old('specifications.facing', 'East Facing') }}">
                            </div>
                        </div>

                        <!-- FEATURES & AMENITIES CHECKBOX GRID -->
                        <label class="form-label small fw-bold text-muted text-uppercase mb-2">Key Features & Amenities</label>
                        <div class="row g-2">
                            @php
                                $featuresList = [
                                    ['icon' => 'fa-fire text-danger', 'name' => 'Sui Gas Installed'],
                                    ['icon' => 'fa-bolt text-warning', 'name' => 'Underground Electricity'],
                                    ['icon' => 'fa-droplet text-info', 'name' => '24/7 Water Supply'],
                                    ['icon' => 'fa-sun text-warning', 'name' => 'Solar Energy System'],
                                    ['icon' => 'fa-shield-halved text-success', 'name' => 'Gated Society & 24/7 Security'],
                                    ['icon' => 'fa-video text-primary', 'name' => 'CCTV Surveillance'],
                                    ['icon' => 'fa-tree text-success', 'name' => 'Park Facing'],
                                    ['icon' => 'fa-road text-secondary', 'name' => 'Main Boulevard Location'],
                                    ['icon' => 'fa-arrows-split-up-and-left text-danger', 'name' => 'Corner Plot'],
                                    ['icon' => 'fa-person-swimming text-info', 'name' => 'Swimming Pool'],
                                    ['icon' => 'fa-elevator text-secondary', 'name' => 'Elevator / Lift Installed'],
                                    ['icon' => 'fa-seedling text-success', 'name' => 'Lawn / Rooftop Garden'],
                                    ['icon' => 'fa-user-nurse text-dark', 'name' => 'Servant Quarter with Bath'],
                                    ['icon' => 'fa-tv text-primary', 'name' => 'Home Cinema / Media Room'],
                                    ['icon' => 'fa-microchip text-primary', 'name' => 'Smart Home Automation'],
                                    ['icon' => 'fa-mosque text-success', 'name' => 'Near Mosque & Commercial Market'],
                                ];
                            @endphp

                            @foreach($featuresList as $feat)
                                <div class="col-md-3 col-6">
                                    <label class="amenity-checkbox-card">
                                        <input type="checkbox" name="features[]" value="{{ $feat['name'] }}" class="form-check-input" checked>
                                        <i class="fa-solid {{ $feat['icon'] }} fs-6"></i>
                                        <span class="small">{{ $feat['name'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 5. DETAILED DESCRIPTION -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-align-left text-info me-2"></i>5. Detailed Property Description</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Description & Selling Highlights <span class="text-danger">*</span></label>
                            <textarea name="description" id="descriptionInput" rows="5" class="form-control" placeholder="Describe the architectural design, imported fittings, wooden work, tile quality, layout, proximity to Ring Road/Airport, and why buyers will love this property..." required>{{ old('description', "Brand new modern designer house offering luxurious living. Features imported Spanish tiles, high-grade teak wood doors, Italian fittings in all washrooms, and designer false ceiling. Solid brick construction with dual kitchens and spacious bedrooms. Located in a prime block with underground utilities and 24/7 security.") }}</textarea>
                            <div class="form-text small text-muted">A clear, detailed description receives 3x more buyer inquiries.</div>
                        </div>
                    </div>

                    <!-- 6. MEDIA, PICTURES & VIDEO VIRTUAL TOUR -->
                    <div class="form-section-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-photo-film text-primary me-2"></i>6. Photos & Video Virtual Tour</h5>
                            <span class="badge bg-primary-subtle text-primary small">High Quality Boosts Views 5x</span>
                        </div>

                        <!-- PHOTO UPLOADER -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Upload Property Images (Upload multiple images)</label>
                            <div class="photo-upload-zone" onclick="document.getElementById('propertyPhotosInput').click()">
                                <i class="fa-solid fa-cloud-arrow-up text-primary fs-1 mb-2"></i>
                                <div class="fw-bold text-dark fs-6">Click or Drag & Drop Photos Here</div>
                                <div class="text-muted small">Supports JPG, PNG, WEBP (Up to 15 photos, max 10MB each)</div>
                                <input type="file" id="propertyPhotosInput" name="photos[]" multiple accept="image/*" class="d-none" onchange="handleFilePreview(this)">
                            </div>

                            <!-- LIVE PREVIEW THUMBNAILS -->
                            <div id="photosPreviewContainer" class="photo-preview-grid"></div>
                        </div>

                        <!-- OR EXTERNAL IMAGE URLS -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Or Add Image URLs (Web Hosted Images)</label>
                            <input type="url" name="photo_urls[]" class="form-control form-control-sm mb-2" placeholder="https://example.com/property-image-1.jpg" value="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80">
                            <input type="url" name="photo_urls[]" class="form-control form-control-sm" placeholder="https://example.com/property-image-2.jpg" value="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1600&q=80">
                        </div>

                        <!-- VIDEO VIRTUAL TOUR URL -->
                        <div class="p-3 bg-light rounded-3 border">
                            <label class="form-label small fw-bold text-dark"><i class="fa-brands fa-youtube text-danger me-1"></i> Video Virtual Tour / Walkthrough Link (YouTube or Vimeo)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-video text-primary"></i></span>
                                <input type="url" name="video_url" id="videoUrlInput" class="form-control" placeholder="e.g. https://www.youtube.com/watch?v=dQw4w9WgXcQ or https://vimeo.com/..." value="{{ old('video_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ') }}" oninput="previewVideoEmbed()">
                            </div>
                            <div class="form-text small text-muted">Paste your YouTube video link. Buyers love watching walk-through video tours!</div>

                            <!-- LIVE VIDEO EMBED PREVIEW -->
                            <div id="videoEmbedPreviewContainer" class="mt-3 ratio ratio-16x9 rounded-3 overflow-hidden border shadow-sm" style="display: none;">
                                <iframe id="videoEmbedFrame" src="" allowfullscreen></iframe>
                            </div>
                        </div>
                    </div>

                    <!-- 7. LISTER & CONTACT INFORMATION -->
                    <div class="form-section-card">
                        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-address-book text-success me-2"></i>7. Lister & Seller Contact Information</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">I am the: <span class="text-danger">*</span></label>
                                <select name="listed_by" class="form-select fw-semibold" required>
                                    <option value="owner" selected>Direct Property Owner</option>
                                    <option value="agent">Authorized Real Estate Agent</option>
                                    <option value="builder">Property Builder / Developer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Full Contact Name <span class="text-danger">*</span></label>
                                <input type="text" name="contact_name" id="contactNameInput" class="form-control fw-semibold" placeholder="e.g. Malik Ahmad Tariq" value="{{ old('contact_name', Auth::user()?->name ?? 'Mian Tariq') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Primary Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact_phone" id="contactPhoneInput" class="form-control fw-semibold font-monospace" placeholder="0300 1234567" value="{{ old('contact_phone', Auth::user()?->phone ?? '+92 300 8472910') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">WhatsApp Number (For Direct Buyer Inquiries)</label>
                                <input type="tel" name="contact_whatsapp" id="contactWhatsAppInput" class="form-control font-monospace" placeholder="0300 1234567" value="{{ old('contact_whatsapp', '+92 300 8472910') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Preferred Calling Hours</label>
                                <input type="text" name="specifications[calling_hours]" class="form-control" placeholder="e.g. 10:00 AM – 09:00 PM (Anytime)" value="10:00 AM – 09:00 PM">
                            </div>
                        </div>

                        <!-- MODERATION & VERIFICATION NOTICE -->
                        <div class="alert alert-info py-2 px-3 mb-0 rounded-3 d-flex align-items-center gap-2 small">
                            <i class="fa-solid fa-circle-info fs-5 text-primary"></i>
                            <div>
                                <strong>Anti-Fraud Verification:</strong> All submitted listings are reviewed by Propert Cruise moderation team within 2 hours. Your property will receive a <strong>Verified Listing Badge</strong> once approved.
                            </div>
                        </div>
                    </div>

                    <!-- 8. ACTION BUTTONS -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 border-top">
                        <button type="submit" name="is_draft" value="1" class="btn btn-outline-secondary btn-lg px-4 rounded-pill fw-semibold">
                            <i class="fa-regular fa-bookmark me-2"></i> Save as Incomplete Draft
                        </button>

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-lg px-4 rounded-pill fw-bold" onclick="previewListingModal()">
                                <i class="fa-regular fa-eye me-2"></i> Live Preview
                            </button>
                            <button type="submit" class="btn btn-success btn-lg px-5 rounded-pill fw-bold shadow">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Property for Verification
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- LIVE PREVIEW MODAL -->
    <div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-desktop text-primary me-2"></i>Listing Live Buyer Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <!-- PREVIEW CARD -->
                    <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
                        <div class="position-relative" style="height: 280px; background: #334155;">
                            <img id="modalPreviewImg" src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80" style="width: 100%; height: 100%; object-fit: cover;">
                            <span class="position-absolute top-0 start-0 m-3 badge bg-success px-3 py-2 rounded-pill shadow">
                                <i class="fa-solid fa-certificate me-1"></i> PENDING VERIFICATION
                            </span>
                            <span class="position-absolute bottom-0 end-0 m-3 badge bg-dark text-white px-3 py-2 rounded-pill shadow">
                                <i class="fa-solid fa-camera me-1"></i> <span id="modalPhotoCount">3</span> Photos
                            </span>
                        </div>
                        <div class="p-4 bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h4 id="modalPreviewTitle" class="fw-extrabold text-dark mb-1">10 Marla House</h4>
                                    <div class="text-muted small"><i class="fa-solid fa-location-dot text-danger me-1"></i> <span id="modalPreviewLocation">DHA Phase 6, Lahore</span></div>
                                </div>
                                <div class="text-end">
                                    <h3 id="modalPreviewPrice" class="fw-extrabold text-success mb-0">PKR 35,000,000</h3>
                                    <span id="modalPreviewPriceWords" class="badge bg-success-subtle text-success">3.50 Crore</span>
                                </div>
                            </div>
                            <hr>
                            <div class="row text-center g-2 mb-3">
                                <div class="col-3 border-end">
                                    <div class="text-muted small">Area Size</div>
                                    <div id="modalPreviewSize" class="fw-bold text-dark">10 Marla</div>
                                </div>
                                <div class="col-3 border-end">
                                    <div class="text-muted small">Bedrooms</div>
                                    <div id="modalPreviewBeds" class="fw-bold text-dark">4 Beds</div>
                                </div>
                                <div class="col-3 border-end">
                                    <div class="text-muted small">Bathrooms</div>
                                    <div id="modalPreviewBaths" class="fw-bold text-dark">5 Baths</div>
                                </div>
                                <div class="col-3">
                                    <div class="text-muted small">Type</div>
                                    <div id="modalPreviewType" class="fw-bold text-dark">House</div>
                                </div>
                            </div>
                            <div class="p-3 bg-light rounded-3 small text-muted" id="modalPreviewDesc">
                                Modern luxury house with designer fittings, dual kitchens and solid construction.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-white py-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close Preview</button>
                    <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="document.getElementById('propertySubmissionForm').submit()">
                        <i class="fa-solid fa-check me-1"></i> Looks Great, Submit Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. Dynamic Price Converter (PKR to Crores / Lacs)
        function calculatePriceWords() {
            const val = parseFloat(document.getElementById('priceInput').value) || 0;
            const display = document.getElementById('priceWordsDisplay');
            if (val >= 10000000) {
                const crore = (val / 10000000).toFixed(2);
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${crore} Crore (${(val/1000000).toFixed(1)} Million PKR)</span>`;
            } else if (val >= 100000) {
                const lac = (val / 100000).toFixed(2);
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${lac} Lac</span>`;
            } else {
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${val.toLocaleString()}</span>`;
            }
        }

        // 2. Auto-Generate High Performing Title
        function autoGenerateTitle() {
            const size = document.getElementById('sizeInput').value || '10';
            const unit = document.getElementById('sizeUnitSelect').value;
            const typeSelect = document.getElementById('propertyTypeSelect');
            const type = typeSelect.options[typeSelect.selectedIndex].text.replace(/^[^\w]+/, '');
            const socSelect = document.getElementById('societySelect');
            const soc = socSelect.selectedIndex > 0 ? socSelect.options[socSelect.selectedIndex].text.replace(/^[^\w]+/, '').trim() : 'DHA Lahore';
            const purpose = document.querySelector('input[name="purpose"]:checked')?.value === 'for_rent' ? 'For Rent' : 'For Sale';
            const block = document.getElementById('blockInput').value.trim();

            let title = `${size} ${unit.toUpperCase()} Brand New ${type} ${purpose} in ${soc}`;
            if (block) {
                title += ` (${block})`;
            }
            document.getElementById('propertyTitleInput').value = title;
        }

        function updateTitlePreview() {
            if (!document.getElementById('propertyTitleInput').value) {
                autoGenerateTitle();
            }
        }

        // 3. Handle Live Photo Upload Previews
        function handleFilePreview(input) {
            const container = document.getElementById('photosPreviewContainer');
            container.innerHTML = '';
            if (input.files) {
                Array.from(input.files).forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'photo-preview-item shadow-sm';
                        div.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="remove-btn" onclick="this.parentElement.remove()" title="Remove">×</button>
                        `;
                        container.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                });
            }
        }

        // 4. Video Virtual Tour Embed Preview
        function previewVideoEmbed() {
            const url = document.getElementById('videoUrlInput').value.trim();
            const container = document.getElementById('videoEmbedPreviewContainer');
            const frame = document.getElementById('videoEmbedFrame');

            let embedUrl = null;
            if (url.includes('youtube.com/watch?v=')) {
                const videoId = url.split('v=')[1]?.split('&')[0];
                embedUrl = `https://www.youtube.com/embed/${videoId}`;
            } else if (url.includes('youtu.be/')) {
                const videoId = url.split('youtu.be/')[1]?.split('?')[0];
                embedUrl = `https://www.youtube.com/embed/${videoId}`;
            } else if (url.includes('vimeo.com/')) {
                const videoId = url.split('vimeo.com/')[1]?.split('?')[0];
                embedUrl = `https://player.vimeo.com/video/${videoId}`;
            }

            if (embedUrl) {
                frame.src = embedUrl;
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
                frame.src = '';
            }
        }

        // 5. Toggle Installment Fields
        function toggleInstallmentFields() {
            const isChecked = document.getElementById('installmentSwitch').checked;
            const container = document.getElementById('installmentContainer');
            if (isChecked) {
                container.classList.remove('d-none');
            } else {
                container.classList.add('d-none');
            }
        }

        // 6. Geolocation detection
        function detectCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(position => {
                    document.getElementById('latInput').value = position.coords.latitude.toFixed(6);
                    document.getElementById('lngInput').value = position.coords.longitude.toFixed(6);
                    alert("📍 Current GPS coordinates detected successfully!");
                }, error => {
                    alert("Could not access GPS location. Please enter coordinates manually.");
                });
            } else {
                alert("Geolocation is not supported by your browser.");
            }
        }

        // 7. Preview Modal Population
        function previewListingModal() {
            document.getElementById('modalPreviewTitle').innerText = document.getElementById('propertyTitleInput').value || '10 Marla Luxury Modern House';
            const price = parseFloat(document.getElementById('priceInput').value) || 0;
            document.getElementById('modalPreviewPrice').innerText = `PKR ${price.toLocaleString()}`;

            let priceWords = '';
            if (price >= 10000000) priceWords = `${(price / 10000000).toFixed(2)} Crore`;
            else if (price >= 100000) priceWords = `${(price / 100000).toFixed(2)} Lac`;
            document.getElementById('modalPreviewPriceWords').innerText = priceWords;

            const size = document.getElementById('sizeInput').value;
            const unit = document.getElementById('sizeUnitSelect').value;
            document.getElementById('modalPreviewSize').innerText = `${size} ${unit.toUpperCase()}`;

            const beds = document.querySelector('input[name="bedrooms"]:checked')?.value || '4';
            document.getElementById('modalPreviewBeds').innerText = `${beds} Beds`;

            const baths = document.querySelector('input[name="bathrooms"]:checked')?.value || '5';
            document.getElementById('modalPreviewBaths').innerText = `${baths} Baths`;

            const type = document.getElementById('propertyTypeSelect').options[document.getElementById('propertyTypeSelect').selectedIndex].text;
            document.getElementById('modalPreviewType').innerText = type;

            const soc = document.getElementById('societySelect');
            const socText = soc.selectedIndex > 0 ? soc.options[soc.selectedIndex].text : 'Lahore, Pakistan';
            document.getElementById('modalPreviewLocation').innerText = socText;

            document.getElementById('modalPreviewDesc').innerText = document.getElementById('descriptionInput').value || 'No description entered.';

            const previewImages = document.querySelectorAll('#photosPreviewContainer img');
            if (previewImages.length > 0) {
                document.getElementById('modalPreviewImg').src = previewImages[0].src;
                document.getElementById('modalPhotoCount').innerText = previewImages.length;
            }

            const modal = new bootstrap.Modal(document.getElementById('previewModal'));
            modal.show();
        }

        // Initialize on load
        calculatePriceWords();
        previewVideoEmbed();
    </script>
</body>
</html>

