<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Your Property — Sell or Rent Free | Property Cruise</title>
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
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
        }
        .studio-navbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
        }
        .hero-studio {
            background: linear-gradient(135deg, #0b1120 0%, #0f172a 45%, #0369a1 100%);
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .hero-studio::after {
            content: '';
            position: absolute;
            right: -80px;
            top: -80px;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.22) 0%, transparent 70%);
            pointer-events: none;
        }

        /* Stepper Bar */
        .stepper-bar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 65px;
            z-index: 1015;
        }
        .step-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
            transition: all 0.18s ease;
        }
        .step-pill:hover, .step-pill.active {
            background: #eff6ff;
            color: var(--primary);
            border-color: #bae6fd;
        }
        .step-pill .step-num {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #334155;
            font-size: 0.7rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .step-pill.active .step-num {
            background: var(--primary);
            color: #fff;
        }

        /* Section Cards */
        .form-section-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            padding: 28px;
            margin-bottom: 22px;
            box-shadow: 0 4px 14px -4px rgba(15, 23, 42, 0.06);
            scroll-margin-top: 130px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-section-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 10px 24px -8px rgba(15, 23, 42, 0.09);
        }
        .section-header-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        /* Purpose Cards */
        .purpose-radio { display: none; }
        .purpose-card-label {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.2s ease;
            height: 100%;
        }
        .purpose-card-label:hover {
            border-color: #93c5fd;
            background: #f0f9ff;
        }
        .purpose-radio:checked + .purpose-card-label {
            background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%);
            border-color: var(--primary);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.14);
        }
        .purpose-radio:checked + .purpose-card-label .purpose-icon {
            background: var(--primary);
            color: #fff;
        }
        .purpose-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #e2e8f0;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        /* Pill Selectors (Beds / Baths) */
        .pill-select-input { display: none; }
        .pill-select-label {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 30px;
            border: 1.5px solid #cbd5e1;
            color: #475569;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #fff;
            margin: 3px;
        }
        .pill-select-label:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        .pill-select-input:checked + .pill-select-label {
            background-color: var(--primary);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
            transform: translateY(-1px);
        }

        /* Quick Chips */
        .quick-chip {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #475569;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .quick-chip:hover, .quick-chip.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }

        /* Amenity Cards */
        .amenity-checkbox-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 11px 12px;
            cursor: pointer;
            transition: all 0.18s;
            display: flex;
            align-items: center;
            gap: 9px;
            background: #fff;
            height: 100%;
        }
        .amenity-checkbox-card:hover {
            background: #f8fafc;
            border-color: var(--primary);
        }
        .amenity-checkbox-card:has(input:checked) {
            background: #f0f9ff;
            border-color: #7dd3fc;
        }
        .amenity-checkbox-card input:checked ~ span {
            font-weight: 700;
            color: var(--primary-dark);
        }

        /* Photo Uploader */
        .photo-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
            margin-top: 15px;
        }
        .photo-preview-item {
            position: relative;
            height: 115px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e2e8f0;
            background: #e2e8f0;
        }
        .photo-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .photo-preview-item .cover-tag {
            position: absolute;
            bottom: 6px;
            left: 6px;
            background: rgba(16, 185, 129, 0.92);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .photo-preview-item .remove-btn {
            position: absolute;
            top: 6px;
            right: 6px;
            background: rgba(220, 38, 38, 0.92);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-upload-zone {
            border: 2px dashed #94a3b8;
            border-radius: 16px;
            padding: 32px 20px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.2s;
        }
        .photo-upload-zone:hover, .photo-upload-zone.dragover {
            border-color: var(--primary);
            background: #e0f2fe;
        }

        /* Converters & Badges */
        .price-badge-converter {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            font-weight: 700;
            padding: 7px 13px;
            border-radius: 10px;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .area-converter-pill {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            font-weight: 600;
            padding: 7px 13px;
            border-radius: 10px;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Sticky Sidebar */
        .sticky-studio-sidebar {
            position: sticky;
            top: 132px;
        }
        .live-card-preview {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.12);
        }
        .btn-submit-pro {
            background: linear-gradient(135deg, #059669 0%, #10b981 55%, #0d9488 100%);
            color: #fff;
            border: none;
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35);
            transition: all 0.2s ease;
        }
        .btn-submit-pro:hover {
            background: linear-gradient(135deg, #047857 0%, #059669 60%, #0f766e 100%);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(16, 185, 129, 0.45);
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light border-bottom py-2.5 sticky-top studio-navbar shadow-sm">
        <div class="container-fluid px-3 px-lg-4" style="max-width: 1380px;">
            <a class="navbar-brand fw-extrabold fs-4 text-dark d-flex align-items-center" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary ms-1">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Marketplace
                </a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3 d-none d-sm-inline-flex">Agency CRM</a>
                <a href="/admin" class="btn btn-dark btn-sm fw-semibold rounded-pill px-3 d-none d-sm-inline-flex">Super Admin</a>
            </div>
        </div>
    </nav>

    <!-- HEADER HERO BANNER -->
    <div class="py-4 hero-studio border-bottom">
        <div class="container-fluid px-3 px-lg-4 py-1" style="max-width: 1380px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge bg-success-subtle text-success px-3 py-1 rounded-pill fw-bold text-uppercase mb-2" style="font-size: 0.72rem;">
                        <i class="fa-solid fa-shield-check me-1"></i> Verified Marketplace Listing Studio
                    </span>
                    <h2 class="fw-extrabold mb-1">List Your Property on Property Cruise</h2>
                    <p class="text-white-50 mb-0 small">Smart pricing &amp; area tools, live buyer card preview, photo gallery &amp; video virtual tour.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-bold" onclick="previewListingModal()">
                        <i class="fa-regular fa-eye me-1"></i> Full Buyer Preview
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- INTERACTIVE STEPPER -->
    <div class="stepper-bar py-2">
        <div class="container-fluid px-3 px-lg-4" style="max-width: 1380px;">
            <div class="d-flex align-items-center gap-2 overflow-auto pb-1">
                <a href="#sec-classification" class="step-pill active"><span class="step-num">1</span> Classification</a>
                <a href="#sec-location" class="step-pill"><span class="step-num">2</span> Location &amp; Map</a>
                <a href="#sec-price" class="step-pill"><span class="step-num">3</span> Size &amp; Price</a>
                <a href="#sec-specs" class="step-pill"><span class="step-num">4</span> Specs &amp; Amenities</a>
                <a href="#sec-description" class="step-pill"><span class="step-num">5</span> Description</a>
                <a href="#sec-media" class="step-pill"><span class="step-num">6</span> Photos &amp; Video</a>
                <a href="#sec-contact" class="step-pill"><span class="step-num">7</span> Contact &amp; Submit</a>
            </div>
        </div>
    </div>

    <!-- MAIN FORM + LIVE PREVIEW STUDIO -->
    <div class="container-fluid px-3 px-lg-4 py-4" style="max-width: 1380px;">
        @if ($errors->any())
            <div class="alert alert-danger p-3 mb-4 rounded-4 shadow-sm">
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
            <div class="row g-4 align-items-start">
                <!-- LEFT COLUMN: GUIDED FORM -->
                <div class="col-lg-8">

                    <!-- 1. PURPOSE & CATEGORY -->
                    <div id="sec-classification" class="form-section-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="section-header-badge bg-primary-subtle text-primary">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">1. Purpose &amp; Property Classification</h5>
                                <div class="text-muted small">Choose whether you are selling, renting, or leasing commercially</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-2">Listing Purpose <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <input type="radio" class="purpose-radio" name="purpose" id="purpose_sale" value="for_sale" {{ old('purpose', 'for_sale') === 'for_sale' ? 'checked' : '' }} required onchange="syncLiveStudio()">
                                    <label class="purpose-card-label" for="purpose_sale">
                                        <div class="purpose-icon"><i class="fa-solid fa-tag"></i></div>
                                        <div>
                                            <div class="fw-bold text-dark small">For Sale</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Direct sale listing</div>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <input type="radio" class="purpose-radio" name="purpose" id="purpose_rent" value="for_rent" {{ old('purpose') === 'for_rent' ? 'checked' : '' }} onchange="syncLiveStudio()">
                                    <label class="purpose-card-label" for="purpose_rent">
                                        <div class="purpose-icon"><i class="fa-solid fa-key"></i></div>
                                        <div>
                                            <div class="fw-bold text-dark small">For Rent</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Monthly rental</div>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <input type="radio" class="purpose-radio" name="purpose" id="purpose_lease" value="lease" {{ old('purpose') === 'lease' ? 'checked' : '' }} onchange="syncLiveStudio()">
                                    <label class="purpose-card-label" for="purpose_lease">
                                        <div class="purpose-icon"><i class="fa-solid fa-file-contract"></i></div>
                                        <div>
                                            <div class="fw-bold text-dark small">Commercial Lease</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Office / Retail lease</div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-muted">Property Type <span class="text-danger">*</span></label>
                                <select name="property_type" id="propertyTypeSelect" class="form-select form-select-lg fw-semibold" required onchange="updateTitlePreview(); syncLiveStudio();">
                                    <optgroup label="Residential">
                                        <option value="house" {{ old('property_type', 'house') === 'house' ? 'selected' : '' }}>🏠 House / Villa</option>
                                        <option value="flat" {{ old('property_type') === 'flat' ? 'selected' : '' }}>🏢 Flat / Apartment</option>
                                        <option value="penthouse" {{ old('property_type') === 'penthouse' ? 'selected' : '' }}>🌇 Luxury Penthouse</option>
                                        <option value="farm_house" {{ old('property_type') === 'farm_house' ? 'selected' : '' }}>🏡 Farm House</option>
                                        <option value="upper_portion" {{ old('property_type') === 'upper_portion' ? 'selected' : '' }}>🔼 Upper Portion</option>
                                        <option value="lower_portion" {{ old('property_type') === 'lower_portion' ? 'selected' : '' }}>🔽 Lower Portion</option>
                                    </optgroup>
                                    <optgroup label="Plots &amp; Land">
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

                            <div class="col-md-7">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-bold text-muted mb-0">Listing Headline / Title <span class="text-danger">*</span></label>
                                    <span id="titleCharCount" class="text-muted" style="font-size: 0.72rem;">0 / 90 chars</span>
                                </div>
                                <div class="input-group">
                                    <input type="text" name="title" id="propertyTitleInput" class="form-control form-control-lg fw-semibold" placeholder="e.g. 1 Kanal Designer Modern House with Pool" value="{{ old('title') }}" required oninput="syncLiveStudio()">
                                    <button type="button" class="btn btn-outline-primary fw-semibold" onclick="autoGenerateTitle()" title="Auto-generate title from size, type, and location">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Auto Title
                                    </button>
                                </div>
                                <div class="form-text small text-muted">Click <strong>Auto Title</strong> to generate a high-performing headline from your inputs.</div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. LOCATION & SOCIETY -->
                    <div id="sec-location" class="form-section-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="section-header-badge bg-danger-subtle text-danger">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">2. Location &amp; Society</h5>
                                <div class="text-muted small">Pinpoint the city, housing society, block, and GPS coordinates</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" id="cityInput" class="form-control fw-semibold" value="{{ old('city', 'Lahore') }}" placeholder="e.g. Lahore" required oninput="syncLiveStudio()">
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    @foreach(['Lahore', 'Islamabad', 'Karachi', 'Rawalpindi'] as $cityPreset)
                                        <button type="button" class="quick-chip" onclick="setCity('{{ $cityPreset }}')">{{ $cityPreset }}</button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label small fw-bold text-muted">Housing Society / Sector / Project <span class="text-danger">*</span></label>
                                <select name="location_id" id="societySelect" class="form-select fw-semibold" required onchange="updateTitlePreview(); syncLiveStudio();">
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
                                <input type="text" name="address_details" id="blockInput" class="form-control" placeholder="e.g. Phase 6 Block J, Street 14, Plot 89" value="{{ old('address_details') }}" oninput="syncLiveStudio()">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Nearby Landmark / Location Highlights</label>
                                <input type="text" name="specifications[landmark]" class="form-control" placeholder="e.g. Walking distance from Commercial Market &amp; Mosque" value="{{ old('specifications.landmark') }}">
                            </div>
                        </div>

                        <!-- MAP COORDINATES & LIVE MAP -->
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small fw-bold text-dark"><i class="fa-solid fa-map-pin text-primary me-1"></i> Exact Map Coordinates &amp; Live Pin</span>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" onclick="detectCurrentLocation()">
                                        <i class="fa-solid fa-crosshairs me-1"></i> Use My Current Location
                                    </button>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <input type="text" name="latitude" id="latInput" class="form-control form-control-sm font-monospace" placeholder="Latitude (e.g. 31.4826)" value="{{ old('latitude', '31.4826') }}" onchange="updateMapEmbed()">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="longitude" id="lngInput" class="form-control form-control-sm font-monospace" placeholder="Longitude (e.g. 74.4532)" value="{{ old('longitude', '74.4532') }}" onchange="updateMapEmbed()">
                                </div>
                            </div>
                            <div class="rounded-3 overflow-hidden border bg-white" style="height: 170px;">
                                <iframe id="osmMapFrame" width="100%" height="170" style="border:0;" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=74.4332%2C31.4626%2C74.4732%2C31.5026&layer=mapnik&marker=31.4826%2C74.4532"></iframe>
                            </div>
                        </div>
                    </div>

                    <!-- 3. AREA SIZE & SMART PRICE -->
                    <div id="sec-price" class="form-section-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="section-header-badge bg-success-subtle text-success">
                                <i class="fa-solid fa-chart-area"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">3. Property Size &amp; Price</h5>
                                <div class="text-muted small">Automatic Marla / Kanal / Sq.Ft. conversion &amp; price breakdown</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Area Size <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="any" min="0.1" name="size" id="sizeInput" class="form-control form-control-lg fw-bold" placeholder="e.g. 10 or 1" value="{{ old('size', 10) }}" required oninput="updateAreaConversions(); updateTitlePreview(); syncLiveStudio();">
                                    <select name="size_unit" id="sizeUnitSelect" class="form-select form-select-lg fw-bold" style="max-width: 135px;" onchange="updateAreaConversions(); updateTitlePreview(); syncLiveStudio();">
                                        <option value="marla" {{ old('size_unit', 'marla') === 'marla' ? 'selected' : '' }}>Marla</option>
                                        <option value="kanal" {{ old('size_unit') === 'kanal' ? 'selected' : '' }}>Kanal</option>
                                        <option value="sqft" {{ old('size_unit') === 'sqft' ? 'selected' : '' }}>Sq. Ft.</option>
                                        <option value="sqyd" {{ old('size_unit') === 'sqyd' ? 'selected' : '' }}>Sq. Yd.</option>
                                    </select>
                                </div>
                                <div class="mt-2">
                                    <div id="areaConversionDisplay" class="area-converter-pill">
                                        <i class="fa-solid fa-ruler-combined"></i>
                                        <span>0.50 Kanal • 2,250 Sq.Ft. • 250 Sq.Yd.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Asking Price (PKR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold bg-light">PKR</span>
                                    <input type="number" min="1" step="1000" name="price" id="priceInput" class="form-control form-control-lg fw-bold text-success font-monospace" placeholder="e.g. 35000000" value="{{ old('price', 35000000) }}" required oninput="calculatePriceWords(); syncLiveStudio();">
                                </div>
                                <div class="mt-2 d-flex flex-wrap gap-2 align-items-center">
                                    <span id="priceWordsDisplay" class="price-badge-converter shadow-sm">
                                        <i class="fa-solid fa-coins text-warning"></i>
                                        <span>PKR 3.50 Crore (35.0 Million)</span>
                                    </span>
                                    <span id="pricePerMarlaDisplay" class="badge bg-light text-dark border py-2 px-2" style="font-size: 0.76rem;">
                                        35.00 Lac / Marla
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- INSTALLMENT AVAILABLE -->
                        <div class="p-3 rounded-4 border bg-light">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="installmentSwitch" name="specifications[installment_available]" value="1" onchange="toggleInstallmentFields()">
                                <label class="form-check-label fw-bold text-dark small" for="installmentSwitch">
                                    <i class="fa-solid fa-calendar-check text-primary me-1"></i> Installment Plan / Flexible Payment Available
                                </label>
                            </div>
                            <div id="installmentContainer" class="row g-3 mt-1 d-none">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Down Payment / Advance (PKR)</label>
                                    <input type="number" name="specifications[down_payment]" class="form-control" placeholder="e.g. 5000000">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Monthly Installment Amount (PKR)</label>
                                    <input type="number" name="specifications[monthly_installment]" class="form-control" placeholder="e.g. 150000">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. ROOMS, FLOORS & SPECIFICATIONS -->
                    <div id="sec-specs" class="form-section-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="section-header-badge bg-warning-subtle text-warning">
                                <i class="fa-solid fa-bed"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">4. Rooms, Layout &amp; Construction Specifications</h5>
                                <div class="text-muted small">Help buyers filter by exact room count, layout, and amenities</div>
                            </div>
                        </div>

                        <!-- BEDROOMS PILL -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Bedrooms</label>
                            <div>
                                @foreach([1, 2, 3, 4, 5, 6, 7, 8] as $beds)
                                    <input type="radio" class="pill-select-input" name="bedrooms" id="bed_{{ $beds }}" value="{{ $beds }}" {{ old('bedrooms', 4) == $beds ? 'checked' : '' }} onchange="syncLiveStudio()">
                                    <label class="pill-select-label" for="bed_{{ $beds }}">{{ $beds }} {{ $beds === 1 ? 'Bed' : 'Beds' }}</label>
                                @endforeach
                            </div>
                        </div>

                        <!-- BATHROOMS PILL -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Bathrooms</label>
                            <div>
                                @foreach([1, 2, 3, 4, 5, 6, 7] as $baths)
                                    <input type="radio" class="pill-select-input" name="bathrooms" id="bath_{{ $baths }}" value="{{ $baths }}" {{ old('bathrooms', 5) == $baths ? 'checked' : '' }} onchange="syncLiveStudio()">
                                    <label class="pill-select-label" for="bath_{{ $baths }}">{{ $baths }} {{ $baths === 1 ? 'Bath' : 'Baths' }}</label>
                                @endforeach
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-bold text-muted">Kitchens</label>
                                <select name="kitchens" class="form-select">
                                    <option value="1">1 Kitchen</option>
                                    <option value="2" selected>2 Kitchens (Dirty/Clean)</option>
                                    <option value="3">3 Kitchens</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-bold text-muted">Car Parking</label>
                                <select name="parking_spaces" class="form-select">
                                    <option value="1">1 Car</option>
                                    <option value="2" selected>2 Cars</option>
                                    <option value="3">3 Cars</option>
                                    <option value="4">4+ Cars</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-bold text-muted">Floors</label>
                                <select name="floors" class="form-select">
                                    <option value="Single Storey">Single Storey</option>
                                    <option value="Double Storey" selected>Double Storey</option>
                                    <option value="Triple Storey (Basement+Ground+1st)">Triple Storey / Basement</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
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
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-0">Key Features &amp; Amenities</label>
                            <div class="d-flex gap-1">
                                <button type="button" class="quick-chip" onclick="toggleAllAmenities(true)">Select All</button>
                                <button type="button" class="quick-chip" onclick="toggleAllAmenities(false)">Clear All</button>
                            </div>
                        </div>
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
                                        <input type="checkbox" name="features[]" value="{{ $feat['name'] }}" class="form-check-input amenity-input" checked onchange="syncLiveStudio()">
                                        <i class="fa-solid {{ $feat['icon'] }} fs-6"></i>
                                        <span class="small">{{ $feat['name'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 5. DETAILED DESCRIPTION -->
                    <div id="sec-description" class="form-section-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="section-header-badge bg-info-subtle text-info">
                                    <i class="fa-solid fa-align-left"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0">5. Detailed Property Description</h5>
                                    <div class="text-muted small">Highlight architecture, fittings, and neighborhood advantages</div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="quick-chip" onclick="applyDescTemplate('luxury')"><i class="fa-solid fa-sparkles me-1"></i> Luxury Home</button>
                                <button type="button" class="quick-chip" onclick="applyDescTemplate('plot')"><i class="fa-solid fa-vector-square me-1"></i> Investment Plot</button>
                                <button type="button" class="quick-chip" onclick="applyDescTemplate('commercial')"><i class="fa-solid fa-building me-1"></i> Commercial</button>
                            </div>
                        </div>

                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold text-muted mb-0">Description &amp; Selling Highlights <span class="text-danger">*</span></label>
                                <span id="descStats" class="text-muted" style="font-size: 0.75rem;">0 words</span>
                            </div>
                            <textarea name="description" id="descriptionInput" rows="5" class="form-control" placeholder="Describe the architectural design, imported fittings, wooden work, tile quality, layout, proximity to Ring Road/Airport, and why buyers will love this property..." required oninput="syncLiveStudio()">{{ old('description', "Brand new modern designer house offering luxurious living. Features imported Spanish tiles, high-grade teak wood doors, Italian fittings in all washrooms, and designer false ceiling. Solid brick construction with dual kitchens and spacious bedrooms. Located in a prime block with underground utilities and 24/7 security.") }}</textarea>
                            <div class="form-text small text-muted">A clear, detailed description receives up to 3x more qualified buyer inquiries.</div>
                        </div>
                    </div>

                    <!-- 6. MEDIA, PICTURES & VIDEO VIRTUAL TOUR -->
                    <div id="sec-media" class="form-section-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="section-header-badge bg-primary-subtle text-primary">
                                    <i class="fa-solid fa-photo-film"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0">6. Photos &amp; Video Virtual Tour</h5>
                                    <div class="text-muted small">Upload crisp photos and link a YouTube/Vimeo walkthrough</div>
                                </div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill small fw-semibold">High Quality Boosts Views 5x</span>
                        </div>

                        <!-- PHOTO UPLOADER -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Upload Property Images (Drag &amp; Drop supported)</label>
                            <div id="photoDropZone" class="photo-upload-zone" onclick="document.getElementById('propertyPhotosInput').click()">
                                <i class="fa-solid fa-cloud-arrow-up text-primary fs-1 mb-2"></i>
                                <div class="fw-bold text-dark fs-6">Click or Drag &amp; Drop Photos Here</div>
                                <div class="text-muted small">Supports JPG, PNG, WEBP (Up to 15 photos, max 10MB each)</div>
                                <input type="file" id="propertyPhotosInput" name="photos[]" multiple accept="image/*" class="d-none" onchange="handleFilePreview(this)">
                            </div>

                            <!-- LIVE PREVIEW THUMBNAILS -->
                            <div id="photosPreviewContainer" class="photo-preview-grid"></div>
                        </div>

                        <!-- OR EXTERNAL IMAGE URLS -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-bold text-muted mb-0">Or Add Hosted Image URLs</label>
                                <button type="button" class="quick-chip" onclick="addPhotoUrlInput()"><i class="fa-solid fa-plus me-1"></i> Add URL</button>
                            </div>
                            <div id="photoUrlsContainer">
                                <input type="url" name="photo_urls[]" class="form-control form-control-sm mb-2 photo-url-input" placeholder="https://example.com/property-image-1.jpg" value="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80" oninput="syncLiveStudio()">
                                <input type="url" name="photo_urls[]" class="form-control form-control-sm mb-2 photo-url-input" placeholder="https://example.com/property-image-2.jpg" value="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1600&q=80" oninput="syncLiveStudio()">
                            </div>
                        </div>

                        <!-- VIDEO VIRTUAL TOUR URL -->
                        <div class="p-3 bg-light rounded-4 border">
                            <label class="form-label small fw-bold text-dark"><i class="fa-brands fa-youtube text-danger me-1"></i> Video Virtual Tour / Walkthrough Link (YouTube or Vimeo)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-video text-primary"></i></span>
                                <input type="url" name="video_url" id="videoUrlInput" class="form-control" placeholder="e.g. https://www.youtube.com/watch?v=... or https://vimeo.com/..." value="{{ old('video_url') }}" oninput="previewVideoEmbed(); syncLiveStudio();">
                            </div>
                            <div class="form-text small text-muted">Paste any YouTube or Vimeo walkthrough URL to embed an interactive video tour for buyers.</div>

                            <!-- LIVE VIDEO EMBED PREVIEW -->
                            <div id="videoEmbedPreviewContainer" class="mt-3 ratio ratio-16x9 rounded-3 overflow-hidden border shadow-sm" style="display: none;">
                                <iframe id="videoEmbedFrame" src="" allowfullscreen></iframe>
                            </div>
                            <div id="videoEmptyPlaceholder" class="mt-3 p-3 rounded-3 border bg-white text-center text-muted small">
                                <i class="fa-solid fa-film text-primary me-1"></i> Paste a YouTube or Vimeo link above to preview your virtual tour live.
                            </div>
                        </div>
                    </div>

                    <!-- 7. LISTER & CONTACT INFORMATION -->
                    <div id="sec-contact" class="form-section-card">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="section-header-badge bg-success-subtle text-success">
                                <i class="fa-solid fa-address-book"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">7. Lister &amp; Seller Contact Information</h5>
                                <div class="text-muted small">Direct buyer calls and WhatsApp inquiries will route here</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">I am the: <span class="text-danger">*</span></label>
                                <select name="listed_by" class="form-select fw-semibold" required onchange="syncLiveStudio()">
                                    <option value="owner" selected>Direct Property Owner</option>
                                    <option value="agent">Authorized Real Estate Agent</option>
                                    <option value="builder">Property Builder / Developer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Full Contact Name <span class="text-danger">*</span></label>
                                <input type="text" name="contact_name" id="contactNameInput" class="form-control fw-semibold" placeholder="e.g. Malik Ahmad Tariq" value="{{ old('contact_name', Auth::user()?->name ?? 'Mian Tariq') }}" required oninput="syncLiveStudio()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Primary Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" name="contact_phone" id="contactPhoneInput" class="form-control fw-semibold font-monospace" placeholder="0300 1234567" value="{{ old('contact_phone', Auth::user()?->phone ?? '+92 300 8472910') }}" required oninput="syncSamePhone(); syncLiveStudio();">
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-bold text-muted mb-0">WhatsApp Number</label>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="sameAsPhoneCheck" checked onchange="syncSamePhone()">
                                        <label class="form-check-label small text-primary fw-semibold" for="sameAsPhoneCheck">Same as phone</label>
                                    </div>
                                </div>
                                <input type="tel" name="contact_whatsapp" id="contactWhatsAppInput" class="form-control font-monospace" placeholder="0300 1234567" value="{{ old('contact_whatsapp', '+92 300 8472910') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Preferred Calling Hours</label>
                                <input type="text" name="specifications[calling_hours]" id="callingHoursInput" class="form-control" placeholder="e.g. 10:00 AM – 09:00 PM" value="10:00 AM – 09:00 PM">
                            </div>
                        </div>

                        <div class="alert alert-info py-2 px-3 mb-0 rounded-3 d-flex align-items-center gap-2 small">
                            <i class="fa-solid fa-circle-info fs-5 text-primary"></i>
                            <div>
                                <strong>Anti-Fraud Verification:</strong> All submitted listings are reviewed by Property Cruise moderation team within 2 hours. Your property will receive a <strong>Verified Listing Badge</strong> once approved.
                            </div>
                        </div>
                    </div>

                    <!-- MOBILE / BOTTOM ACTION BAR -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 border-top">
                        <button type="submit" name="is_draft" value="1" class="btn btn-outline-secondary btn-lg px-4 rounded-pill fw-semibold">
                            <i class="fa-regular fa-bookmark me-2"></i> Save as Incomplete Draft
                        </button>

                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" class="btn btn-outline-primary btn-lg px-4 rounded-pill fw-bold" onclick="previewListingModal()">
                                <i class="fa-regular fa-eye me-2"></i> Live Preview
                            </button>
                            <button type="submit" class="btn btn-submit-pro btn-lg px-5 rounded-pill fw-bold">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Property for Verification
                            </button>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: STICKY LIVE STUDIO SIDEBAR -->
                <div class="col-lg-4">
                    <div class="sticky-studio-sidebar">
                        <!-- LISTING QUALITY SCORE -->
                        <div class="bg-white rounded-4 border p-4 mb-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.04em;">Listing Quality Score</span>
                                <span id="qualityScoreBadge" class="badge bg-success-subtle text-success fw-extrabold fs-6">85%</span>
                            </div>
                            <div class="progress rounded-pill mb-3" style="height: 8px;">
                                <div id="qualityProgressBar" class="progress-bar bg-success rounded-pill" role="progressbar" style="width: 85%;"></div>
                            </div>
                            <div id="qualityTipsList" class="small text-muted d-flex flex-column gap-1">
                                <div><i class="fa-solid fa-circle-check text-success me-1"></i> Strong location &amp; pricing details</div>
                            </div>
                        </div>

                        <!-- REAL-TIME BUYER CARD PREVIEW -->
                        <div class="live-card-preview mb-3">
                            <div class="px-3 py-2 bg-dark text-white d-flex justify-content-between align-items-center">
                                <span class="small fw-bold"><i class="fa-solid fa-bolt text-warning me-1"></i> Live Marketplace Preview</span>
                                <span class="badge bg-primary-subtle text-primary" id="sidePurposeBadge">For Sale</span>
                            </div>
                            <div class="position-relative" style="height: 175px; background: #1e293b;">
                                <img id="sidePreviewImg" src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80" alt="Live Preview" style="width: 100%; height: 100%; object-fit: cover;">
                                <span class="position-absolute top-0 start-0 m-2 badge bg-success rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                    <i class="fa-solid fa-shield-check me-1"></i> Verified Seller
                                </span>
                                <span id="sideVideoTag" class="position-absolute top-0 end-0 m-2 badge bg-danger rounded-pill px-2 py-1 d-none" style="font-size: 0.68rem;">
                                    <i class="fa-solid fa-play me-1"></i> Video Tour
                                </span>
                            </div>
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-baseline mb-1">
                                    <div id="sidePreviewPrice" class="fw-extrabold text-success fs-5">PKR 3.50 Crore</div>
                                    <div id="sidePreviewSize" class="badge bg-light text-dark border">10 MARLA</div>
                                </div>
                                <div id="sidePreviewTitle" class="fw-bold text-dark mb-1 text-truncate">10 MARLA Brand New House in DHA Phase 6</div>
                                <div class="small text-muted mb-3">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i>
                                    <span id="sidePreviewLocation">Lahore</span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2 small text-muted fw-semibold">
                                    <span><i class="fa-solid fa-bed text-primary me-1"></i> <span id="sidePreviewBeds">4</span> Beds</span>
                                    <span><i class="fa-solid fa-bath text-primary me-1"></i> <span id="sidePreviewBaths">5</span> Baths</span>
                                    <span id="sidePreviewType">House</span>
                                </div>
                            </div>
                        </div>

                        <!-- QUICK SIDEBAR ACTIONS -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-submit-pro py-3 rounded-4 fw-bold">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Property Now
                            </button>
                            <button type="submit" name="is_draft" value="1" class="btn btn-outline-secondary py-2 rounded-4 fw-semibold bg-white">
                                <i class="fa-regular fa-bookmark me-1"></i> Save Draft
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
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
                    <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
                        <div class="position-relative" style="height: 280px; background: #334155;">
                            <img id="modalPreviewImg" src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80" style="width: 100%; height: 100%; object-fit: cover;">
                            <span class="position-absolute top-0 start-0 m-3 badge bg-success px-3 py-2 rounded-pill shadow">
                                <i class="fa-solid fa-certificate me-1"></i> PENDING VERIFICATION
                            </span>
                            <span class="position-absolute bottom-0 end-0 m-3 badge bg-dark text-white px-3 py-2 rounded-pill shadow">
                                <i class="fa-solid fa-camera me-1"></i> <span id="modalPhotoCount">2</span> Photos
                            </span>
                        </div>
                        <div class="p-4 bg-white">
                            <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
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
                    <button type="button" class="btn btn-submit-pro rounded-pill px-4 fw-bold" onclick="document.getElementById('propertySubmissionForm').submit()">
                        <i class="fa-solid fa-check me-1"></i> Looks Great, Submit Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function formatShortPrice(val) {
            if (val >= 10000000) return `PKR ${(val / 10000000).toFixed(2)} Crore`;
            if (val >= 100000) return `PKR ${(val / 100000).toFixed(2)} Lac`;
            return `PKR ${val.toLocaleString()}`;
        }

        function toMarlaEquivalent(size, unit) {
            const s = parseFloat(size) || 0;
            if (unit === 'marla') return s;
            if (unit === 'kanal') return s * 20;
            if (unit === 'sqft') return s / 225;
            if (unit === 'sqyd') return s / 25;
            return s;
        }

        // 1. Dynamic Price Converter & Price per Marla
        function calculatePriceWords() {
            const val = parseFloat(document.getElementById('priceInput').value) || 0;
            const display = document.getElementById('priceWordsDisplay');
            if (val >= 10000000) {
                const crore = (val / 10000000).toFixed(2);
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${crore} Crore (${(val / 1000000).toFixed(1)}M)</span>`;
            } else if (val >= 100000) {
                const lac = (val / 100000).toFixed(2);
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${lac} Lac</span>`;
            } else {
                display.innerHTML = `<i class="fa-solid fa-coins text-warning"></i> <span>PKR ${val.toLocaleString()}</span>`;
            }

            const size = document.getElementById('sizeInput').value;
            const unit = document.getElementById('sizeUnitSelect').value;
            const marlas = toMarlaEquivalent(size, unit);
            const perMarlaEl = document.getElementById('pricePerMarlaDisplay');
            if (marlas > 0 && val > 0) {
                const perMarla = val / marlas;
                perMarlaEl.textContent = `${formatShortPrice(perMarla).replace('PKR ', '')} / Marla`;
            } else {
                perMarlaEl.textContent = '— / Marla';
            }
        }

        // 2. Live Area Unit Converter
        function updateAreaConversions() {
            const size = parseFloat(document.getElementById('sizeInput').value) || 0;
            const unit = document.getElementById('sizeUnitSelect').value;
            const marlas = toMarlaEquivalent(size, unit);
            const kanal = marlas / 20;
            const sqft = marlas * 225;
            const sqyd = marlas * 25;

            document.getElementById('areaConversionDisplay').innerHTML =
                `<i class="fa-solid fa-ruler-combined"></i> ` +
                `<span>${marlas.toFixed(2)} Marla • ${kanal.toFixed(2)} Kanal • ${Math.round(sqft).toLocaleString()} Sq.Ft. • ${Math.round(sqyd).toLocaleString()} Sq.Yd.</span>`;
            calculatePriceWords();
        }

        // 3. Auto-Generate High Performing Title
        function autoGenerateTitle() {
            const size = document.getElementById('sizeInput').value || '10';
            const unit = document.getElementById('sizeUnitSelect').value;
            const typeSelect = document.getElementById('propertyTypeSelect');
            const type = typeSelect.options[typeSelect.selectedIndex].text.replace(/^[^\w]+/, '').trim();
            const socSelect = document.getElementById('societySelect');
            const soc = socSelect.selectedIndex > 0 ? socSelect.options[socSelect.selectedIndex].text.replace(/^[^\w]+/, '').trim() : 'DHA Lahore';
            const purposeVal = document.querySelector('input[name="purpose"]:checked')?.value;
            const purpose = purposeVal === 'for_rent' ? 'For Rent' : (purposeVal === 'lease' ? 'For Lease' : 'For Sale');
            const block = document.getElementById('blockInput').value.trim();

            let title = `${size} ${unit.toUpperCase()} Brand New ${type} ${purpose} in ${soc}`;
            if (block) title += ` (${block})`;
            document.getElementById('propertyTitleInput').value = title;
            syncLiveStudio();
        }

        function updateTitlePreview() {
            if (!document.getElementById('propertyTitleInput').value) {
                autoGenerateTitle();
            }
        }

        // 4. City Quick Select & Map Embed
        function setCity(city) {
            document.getElementById('cityInput').value = city;
            syncLiveStudio();
        }

        function updateMapEmbed() {
            const lat = parseFloat(document.getElementById('latInput').value) || 31.4826;
            const lng = parseFloat(document.getElementById('lngInput').value) || 74.4532;
            const delta = 0.02;
            const bbox = `${(lng - delta).toFixed(4)}%2C${(lat - delta).toFixed(4)}%2C${(lng + delta).toFixed(4)}%2C${(lat + delta).toFixed(4)}`;
            document.getElementById('osmMapFrame').src = `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${lat.toFixed(4)}%2C${lng.toFixed(4)}`;
        }

        function detectCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(position => {
                    document.getElementById('latInput').value = position.coords.latitude.toFixed(6);
                    document.getElementById('lngInput').value = position.coords.longitude.toFixed(6);
                    updateMapEmbed();
                }, () => {
                    alert("Could not access GPS location. Please enter coordinates manually.");
                });
            }
        }

        // 5. Amenities Select All / Clear & Description Templates
        function toggleAllAmenities(checked) {
            document.querySelectorAll('.amenity-input').forEach(cb => cb.checked = checked);
            syncLiveStudio();
        }

        function applyDescTemplate(type) {
            const area = document.getElementById('sizeInput').value + ' ' + document.getElementById('sizeUnitSelect').value.toUpperCase();
            const templates = {
                luxury: `Brand new ${area} architectural designer residence crafted with imported Spanish porcelain tiles, solid teak woodwork, Italian sanitary fittings, and smart lighting. Features spacious bedrooms with attached baths, dual dirty/clean kitchens, servant quarter, and landscaped lawn in a secure gated block.`,
                plot: `Prime ${area} level plot situated in an ideal, fully developed block with underground electricity, Sui gas, and carpeting complete. Walking distance to commercial area, mosque, and park. Ready for immediate possession and construction with strong investment appreciation potential.`,
                commercial: `High-visibility ${area} commercial property positioned on main boulevard with heavy footfall and dedicated parking. Ideal for corporate offices, banks, clinics, or flagship retail showrooms. Equipped with backup power provision and modern elevation.`
            };
            document.getElementById('descriptionInput').value = templates[type] || '';
            syncLiveStudio();
        }

        // 6. Photo Drag-and-Drop & Dynamic URL Rows
        const dropZone = document.getElementById('photoDropZone');
        const photoInput = document.getElementById('propertyPhotosInput');

        ['dragenter', 'dragover'].forEach(evt => {
            dropZone.addEventListener(evt, e => {
                e.preventDefault();
                dropZone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(evt => {
            dropZone.addEventListener(evt, e => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
            });
        });
        dropZone.addEventListener('drop', e => {
            if (e.dataTransfer.files.length) {
                photoInput.files = e.dataTransfer.files;
                handleFilePreview(photoInput);
            }
        });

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
                            ${index === 0 ? '<span class="cover-tag">Cover</span>' : ''}
                            <button type="button" class="remove-btn" onclick="this.parentElement.remove(); syncLiveStudio();" title="Remove">×</button>
                        `;
                        container.appendChild(div);
                        if (index === 0) {
                            document.getElementById('sidePreviewImg').src = e.target.result;
                        }
                        syncLiveStudio();
                    };
                    reader.readAsDataURL(file);
                });
            }
        }

        function addPhotoUrlInput() {
            const container = document.getElementById('photoUrlsContainer');
            const input = document.createElement('input');
            input.type = 'url';
            input.name = 'photo_urls[]';
            input.className = 'form-control form-control-sm mb-2 photo-url-input';
            input.placeholder = 'https://example.com/property-image.jpg';
            input.oninput = syncLiveStudio;
            container.appendChild(input);
        }

        // 7. Video Virtual Tour Embed Preview
        function previewVideoEmbed() {
            const url = document.getElementById('videoUrlInput').value.trim();
            const container = document.getElementById('videoEmbedPreviewContainer');
            const placeholder = document.getElementById('videoEmptyPlaceholder');
            const frame = document.getElementById('videoEmbedFrame');

            let embedUrl = null;
            if (url.includes('youtube.com/watch?v=')) {
                const videoId = url.split('v=')[1]?.split('&')[0];
                if (videoId) embedUrl = `https://www.youtube.com/embed/${videoId}`;
            } else if (url.includes('youtu.be/')) {
                const videoId = url.split('youtu.be/')[1]?.split('?')[0];
                if (videoId) embedUrl = `https://www.youtube.com/embed/${videoId}`;
            } else if (url.includes('vimeo.com/')) {
                const videoId = url.split('vimeo.com/')[1]?.split('?')[0];
                if (videoId) embedUrl = `https://player.vimeo.com/video/${videoId}`;
            }

            if (embedUrl) {
                frame.src = embedUrl;
                container.style.display = 'block';
                placeholder.style.display = 'none';
            } else {
                container.style.display = 'none';
                placeholder.style.display = 'block';
                frame.src = '';
            }
        }

        function toggleInstallmentFields() {
            const isChecked = document.getElementById('installmentSwitch').checked;
            document.getElementById('installmentContainer').classList.toggle('d-none', !isChecked);
        }

        function syncSamePhone() {
            if (document.getElementById('sameAsPhoneCheck').checked) {
                document.getElementById('contactWhatsAppInput').value = document.getElementById('contactPhoneInput').value;
            }
        }

        // 8. Live Sidebar Preview + Quality Score Sync
        function syncLiveStudio() {
            const title = document.getElementById('propertyTitleInput').value.trim();
            document.getElementById('titleCharCount').textContent = `${title.length} / 90 chars`;
            document.getElementById('sidePreviewTitle').textContent = title || '10 MARLA Brand New House';

            const purposeVal = document.querySelector('input[name="purpose"]:checked')?.value;
            const purposeMap = { for_sale: 'For Sale', for_rent: 'For Rent', lease: 'Commercial Lease' };
            document.getElementById('sidePurposeBadge').textContent = purposeMap[purposeVal] || 'For Sale';

            const price = parseFloat(document.getElementById('priceInput').value) || 0;
            document.getElementById('sidePreviewPrice').textContent = formatShortPrice(price);

            const size = document.getElementById('sizeInput').value || '10';
            const unit = document.getElementById('sizeUnitSelect').value;
            document.getElementById('sidePreviewSize').textContent = `${size} ${unit.toUpperCase()}`;

            const beds = document.querySelector('input[name="bedrooms"]:checked')?.value || '4';
            const baths = document.querySelector('input[name="bathrooms"]:checked')?.value || '5';
            document.getElementById('sidePreviewBeds').textContent = beds;
            document.getElementById('sidePreviewBaths').textContent = baths;

            const typeSelect = document.getElementById('propertyTypeSelect');
            document.getElementById('sidePreviewType').textContent = typeSelect.options[typeSelect.selectedIndex].text.replace(/^[^\w]+/, '').trim();

            const socSelect = document.getElementById('societySelect');
            const city = document.getElementById('cityInput').value.trim() || 'Lahore';
            const socName = socSelect.selectedIndex > 0 ? socSelect.options[socSelect.selectedIndex].text.replace(/^[^\w]+/, '').trim() : '';
            document.getElementById('sidePreviewLocation').textContent = socName ? `${socName}` : city;

            const desc = document.getElementById('descriptionInput').value.trim();
            const wordCount = desc ? desc.split(/\s+/).length : 0;
            document.getElementById('descStats').textContent = `${wordCount} words • ${desc.length} chars`;

            const videoUrl = document.getElementById('videoUrlInput').value.trim();
            document.getElementById('sideVideoTag').classList.toggle('d-none', !videoUrl);

            // Quality Score Calculation
            let score = 20;
            const tips = [];
            if (title.length >= 15) score += 15; else tips.push('Add a descriptive headline (+15%)');
            if (socSelect.selectedIndex > 0) score += 15; else tips.push('Select housing society (+15%)');
            if (price > 0) score += 10;
            if (wordCount >= 20) score += 15; else tips.push('Write 20+ words in description (+15%)');
            const uploadedCount = document.querySelectorAll('#photosPreviewContainer img').length;
            const urlCount = Array.from(document.querySelectorAll('.photo-url-input')).filter(i => i.value.trim()).length;
            if (uploadedCount + urlCount >= 2) score += 15; else tips.push('Add at least 2 photos (+15%)');
            if (videoUrl) score += 10; else tips.push('Add a Video Virtual Tour (+10%)');

            score = Math.min(100, score);
            document.getElementById('qualityScoreBadge').textContent = `${score}%`;
            document.getElementById('qualityProgressBar').style.width = `${score}%`;

            const tipsEl = document.getElementById('qualityTipsList');
            if (tips.length === 0) {
                tipsEl.innerHTML = `<div class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i> Listing is 100% ready for top placement!</div>`;
            } else {
                tipsEl.innerHTML = tips.map(t => `<div><i class="fa-regular fa-circle text-primary me-1"></i> ${t}</div>`).join('');
            }
        }

        // 9. Preview Modal Population
        function previewListingModal() {
            document.getElementById('modalPreviewTitle').innerText = document.getElementById('propertyTitleInput').value || '10 Marla Luxury Modern House';
            const price = parseFloat(document.getElementById('priceInput').value) || 0;
            document.getElementById('modalPreviewPrice').innerText = `PKR ${price.toLocaleString()}`;
            document.getElementById('modalPreviewPriceWords').innerText = formatShortPrice(price).replace('PKR ', '');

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
        updateAreaConversions();
        previewVideoEmbed();
        syncLiveStudio();
    </script>
</body>
</html>
