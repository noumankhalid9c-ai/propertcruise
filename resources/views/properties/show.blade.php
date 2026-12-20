<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $property->title }} — Property Cruise Lahore</title>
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
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties/create" class="btn btn-success btn-sm fw-bold rounded-pill px-3 shadow-sm">
                    <i class="fa-solid fa-circle-plus me-1"></i> + Add Property
                </a>
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">All Properties</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3 shadow-sm" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(!$property->isApproved() && !$property->isPublished())
            <div class="alert border-0 text-dark py-3 px-4 mb-4 rounded-3 shadow-sm" style="background: #fef08a; border-left: 5px solid #eab308 !important;">
                <div class="d-flex align-items-center gap-3">
                    <i class="fa-solid fa-clock-rotate-left text-warning fs-3"></i>
                    <div>
                        <div class="fw-bold fs-6">MODERATION IN PROGRESS (Status: {{ strtoupper($property->moderation_status->value) }})</div>
                        <div class="small text-muted">This property is currently under review by our moderation team. It is not yet publicly visible to other buyers on the marketplace.</div>
                    </div>
                </div>
            </div>
        @endif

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
        <div class="hero-gallery mb-3 shadow-sm position-relative">
            <img id="mainGalleryImg" src="{{ $property->media->where('media_type', 'image')->first()?->file_url ?? $property->media->first()?->file_url ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80' }}" alt="{{ $property->title }}">
            @if($property->media->where('media_type', 'image')->count() > 1)
                <span class="position-absolute bottom-0 end-0 m-3 badge bg-dark text-white px-3 py-2 rounded-pill shadow">
                    <i class="fa-solid fa-camera me-1"></i> {{ $property->media->where('media_type', 'image')->count() }} Photos Available
                </span>
            @endif
        </div>

        @if($property->media->where('media_type', 'image')->count() > 1)
            <!-- GALLERY THUMBNAILS -->
            <div class="d-flex gap-2 overflow-x-auto pb-3 mb-5">
                @foreach($property->media->where('media_type', 'image') as $img)
                    <div class="rounded-3 border overflow-hidden shadow-sm" style="width: 100px; height: 70px; min-width: 100px; cursor: pointer;" onclick="document.getElementById('mainGalleryImg').src = '{{ $img->file_url }}'">
                        <img src="{{ $img->file_url }}" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                @endforeach
            </div>
        @else
            <div class="mb-4"></div>
        @endif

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

                <!-- VIDEO VIRTUAL TOUR & WALKTHROUGH -->
                @php
                    $videoUrl = $property->specifications['video_url'] ?? null;
                    if (!$videoUrl && $property->media->where('media_type', 'video')->count() > 0) {
                        $videoUrl = $property->media->where('media_type', 'video')->first()->file_url;
                    }

                    $embedUrl = null;
                    if ($videoUrl) {
                        if (str_contains($videoUrl, 'youtube.com/watch?v=')) {
                            $vId = explode('&', explode('watch?v=', $videoUrl)[1] ?? '')[0];
                            $embedUrl = "https://www.youtube.com/embed/{$vId}";
                        } elseif (str_contains($videoUrl, 'youtu.be/')) {
                            $vId = explode('?', explode('youtu.be/', $videoUrl)[1] ?? '')[0];
                            $embedUrl = "https://www.youtube.com/embed/{$vId}";
                        } elseif (str_contains($videoUrl, 'vimeo.com/')) {
                            $vId = explode('?', explode('vimeo.com/', $videoUrl)[1] ?? '')[0];
                            $embedUrl = "https://player.vimeo.com/video/{$vId}";
                        }
                    }
                @endphp

                @if($embedUrl)
                    <div class="bg-white p-4 rounded-4 border mb-4 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0 text-dark"><i class="fa-brands fa-youtube text-danger me-2"></i>Video Virtual Tour & Walkthrough</h5>
                            <span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-play me-1"></i> HD Video Tour</span>
                        </div>
                        <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm border">
                            <iframe src="{{ $embedUrl }}" title="Property Video Tour" allowfullscreen></iframe>
                        </div>
                    </div>
                @endif
            </div>

            <!-- CONTACT AGENT SIDEBAR -->
            <div class="col-lg-4">
                <div class="contact-box shadow-sm">
                    @php
                        $contactName = $property->specifications['contact_name'] ?? $property->assignedAgent?->name ?? $property->company?->representative_name ?? 'Property Owner';
                        $contactPhone = $property->specifications['contact_phone'] ?? $property->company?->phone ?? '+92 321 8889900';
                        $contactWhatsapp = $property->specifications['contact_whatsapp'] ?? $contactPhone;
                        $listedBy = $property->specifications['listed_by'] ?? ($property->company_id ? 'agency' : 'owner');
                    @endphp

                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 55px; height: 55px; font-size: 1.4rem;">
                            <i class="fa-solid {{ $listedBy === 'owner' ? 'fa-user-check' : 'fa-user-tie' }}"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">{{ $contactName }}</h6>
                            <span class="text-muted small">
                                @if($listedBy === 'owner')
                                    <span class="badge bg-success-subtle text-success">Direct Property Owner</span>
                                @elseif($property->company)
                                    {{ $property->company->name }}
                                @else
                                    <span class="badge bg-info-subtle text-info">Verified Lister</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        @php
                            $waNumber = preg_replace('/[^0-9]/', '', $contactWhatsapp);
                            if (str_starts_with($waNumber, '0')) {
                                $waNumber = '92' . substr($waNumber, 1);
                            }
                        @endphp
                        <a href="https://wa.me/{{ $waNumber }}?text=Hello, I am interested in your property on Property Cruise: {{ urlencode($property->title) }} (Code: {{ $property->unique_code }})" target="_blank" class="btn btn-success fw-bold py-2 rounded-3 shadow-sm">
                            <i class="fa-brands fa-whatsapp me-2"></i> Chat on WhatsApp
                        </a>
                        <button class="btn btn-outline-dark fw-bold py-2 rounded-3" onclick="alert('Contact Phone: {{ $contactPhone }}')">
                            <i class="fa-solid fa-phone me-2"></i> Call: {{ $contactPhone }}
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

