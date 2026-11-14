<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $property->title }} — Propert Cruise Lahore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .hero-gallery { height: 440px; border-radius: 20px; overflow: hidden; }
        .hero-gallery img { width: 100%; height: 100%; object-fit: cover; }
        .contact-box { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 28px; position: sticky; top: 90px; }
        .amenity-pill { background: #f1f5f9; border-radius: 10px; padding: 8px 14px; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERT <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">All Properties</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/properties" class="text-decoration-none">Properties</a></li>
                <li class="breadcrumb-item active">{{ $property->title }}</li>
            </ol>
        </nav>

        <!-- TITLE & PRICE HEADER -->
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
            <div>
                @if($property->isPropertyVerified())
                    <span class="badge bg-success px-3 py-1 rounded-pill mb-2">
                        <i class="fa-solid fa-certificate me-1"></i> VERIFIED PROPERTY
                    </span>
                @endif
                <span class="badge bg-secondary px-3 py-1 rounded-pill mb-2">
                    CODE: {{ $property->unique_code }}
                </span>
                <h1 class="fw-extrabold text-dark mb-1">{{ $property->title }}</h1>
                <p class="text-muted">
                    <i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $property->location?->full_path ?? 'Lahore, Pakistan' }}
                </p>
            </div>
            <div class="text-md-end">
                <div class="fs-2 fw-extrabold text-primary">
                    PKR {{ number_format($property->price) }}
                </div>
                <span class="badge bg-primary text-uppercase">{{ $property->purpose->value }}</span>
            </div>
        </div>

        <!-- GALLERY -->
        <div class="hero-gallery mb-5 shadow-sm">
            <img src="{{ $property->media->first()?->file_url ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80' }}" alt="{{ $property->title }}">
        </div>

        <div class="row g-5">
            <div class="col-lg-8">
                <!-- OVERVIEW TILES -->
                <div class="bg-white p-4 rounded-4 border mb-4 shadow-sm">
                    <h5 class="fw-bold mb-3">Property Overview</h5>
                    <div class="row text-center g-3">
                        <div class="col-3 border-end">
                            <div class="text-muted small">Area Size</div>
                            <div class="fw-bold fs-5 text-dark">{{ $property->size }} {{ ucfirst($property->size_unit->value) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">({{ number_format($property->size_in_sqft) }} sq ft)</div>
                        </div>
                        <div class="col-3 border-end">
                            <div class="text-muted small">Bedrooms</div>
                            <div class="fw-bold fs-5 text-dark">{{ $property->bedrooms ?? 'N/A' }}</div>
                        </div>
                        <div class="col-3 border-end">
                            <div class="text-muted small">Bathrooms</div>
                            <div class="fw-bold fs-5 text-dark">{{ $property->bathrooms ?? 'N/A' }}</div>
                        </div>
                        <div class="col-3">
                            <div class="text-muted small">Type</div>
                            <div class="fw-bold fs-5 text-dark">{{ ucfirst(str_replace('_', ' ', $property->property_type)) }}</div>
                        </div>
                    </div>
                </div>

                <!-- DESCRIPTION -->
                <div class="bg-white p-4 rounded-4 border mb-4 shadow-sm">
                    <h5 class="fw-bold mb-3">Description</h5>
                    <p class="text-muted lh-lg mb-0" style="white-space: pre-line;">
                        {{ $property->description ?? 'No detailed description provided.' }}
                    </p>
                </div>

                <!-- AMENITIES & FEATURES -->
                <div class="bg-white p-4 rounded-4 border mb-4 shadow-sm">
                    <h5 class="fw-bold mb-3">Amenities & Features</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @if(!empty($property->features))
                            @foreach($property->features as $feat)
                                <div class="amenity-pill"><i class="fa-solid fa-check text-success me-2"></i> {{ $feat }}</div>
                            @endforeach
                        @endif
                        <div class="amenity-pill"><i class="fa-solid fa-bolt text-warning me-2"></i> Electricity Supply</div>
                        <div class="amenity-pill"><i class="fa-solid fa-fire text-danger me-2"></i> Sui Gas Available</div>
                        <div class="amenity-pill"><i class="fa-solid fa-shield text-primary me-2"></i> 24/7 Security Staff</div>
                        <div class="amenity-pill"><i class="fa-solid fa-droplet text-info me-2"></i> Clean Water Supply</div>
                    </div>
                </div>
            </div>

            <!-- CONTACT AGENT SIDEBAR -->
            <div class="col-lg-4">
                <div class="contact-box shadow-sm">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 55px; height: 55px; font-size: 1.4rem;">
                            <i class="fa-solid fa-user-tie"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">{{ $property->assignedAgent?->name ?? 'Malik Tariq' }}</h6>
                            <span class="text-muted small">{{ $property->company?->name ?? 'Apex Properties DHA' }}</span>
                            @if($property->isAgencyVerified())
                                <div class="text-success small fw-semibold"><i class="fa-solid fa-certificate me-1"></i> Verified Agency</div>
                            @else
                                <div class="text-secondary small"><i class="fa-solid fa-building me-1"></i> Real Estate Agency</div>
                            @endif
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        <a href="https://wa.me/923218889900?text=I am interested in {{ urlencode($property->title) }} (Code: {{ $property->unique_code }})" target="_blank" class="btn btn-success fw-bold py-2 rounded-3">
                            <i class="fa-brands fa-whatsapp me-2"></i> WhatsApp Agent
                        </a>
                        <button class="btn btn-outline-dark fw-bold py-2 rounded-3" onclick="alert('Direct Agency Contact: {{ $property->company?->phone ?? '+92 321 8889900' }}')">
                            <i class="fa-solid fa-phone me-2"></i> Call Agency
                        </button>
                    </div>

                    <hr>

                    <h6 class="fw-bold mb-3">Send Inquiry Form</h6>
                    <form onsubmit="event.preventDefault(); alert('Your inquiry has been submitted! An agent from Apex Properties DHA will contact you within 2 hours.');">
                        <div class="mb-2">
                            <input type="text" class="form-control form-control-sm" placeholder="Your Full Name" required>
                        </div>
                        <div class="mb-2">
                            <input type="tel" class="form-control form-control-sm" placeholder="Phone Number (WhatsApp)" required>
                        </div>
                        <div class="mb-2">
                            <input type="email" class="form-control form-control-sm" placeholder="Email Address">
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control form-control-sm" rows="3" placeholder="I am interested in this property. Please share details."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold rounded-3 mb-3">
                            Submit Inquiry
                        </button>
                    </form>

                    <!-- Report Listing Button -->
                    <div class="text-center pt-2 border-top">
                        <button type="button" class="btn btn-link text-danger text-decoration-none small" data-bs-toggle="modal" data-bs-target="#reportModal">
                            <i class="fa-solid fa-flag me-1"></i> Report Suspicious Listing
                        </button>
                    </div>

                    <!-- Report Modal -->
                    <div class="modal fade" id="reportModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered text-start">
                            <form method="POST" action="/properties/{{ $property->id }}/report" class="modal-content">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Report Listing</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="text-muted small mb-3">If you notice inaccurate details, misleading pricing, or suspicious behavior, please let us know.</p>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Reason for Report *</label>
                                        <select name="reason" class="form-select form-select-sm" required>
                                            <option value="">Select reason...</option>
                                            <option value="sold_already">Already Sold or Rented</option>
                                            <option value="wrong_price">Incorrect Price / Fake Pricing</option>
                                            <option value="wrong_location">Wrong Location / Fake Address</option>
                                            <option value="fake_listing">Misleading Information or Fake Photos</option>
                                            <option value="suspicious_fraud">Fraudulent / Scammer Activity</option>
                                            <option value="duplicate">Duplicate Listing</option>
                                            <option value="other">Other Violation</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Your Details (Optional)</label>
                                        <input type="text" name="reporter_name" class="form-control form-control-sm mb-2" placeholder="Your Name">
                                        <input type="email" name="reporter_email" class="form-control form-control-sm mb-2" placeholder="Your Email">
                                        <input type="tel" name="reporter_phone" class="form-control form-control-sm" placeholder="Your Phone">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Additional Details</label>
                                        <textarea name="details" class="form-control form-control-sm" rows="3" placeholder="Provide any additional explanation or evidence..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger btn-sm">Submit Report</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

