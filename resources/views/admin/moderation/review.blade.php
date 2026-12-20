<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderation Review: {{ $property->unique_code }} — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; margin-bottom: 24px; }
        .badge-verified { background: #059669; color: #fff; font-size: 0.8rem; padding: 4px 10px; border-radius: 9999px; }
        .badge-unverified { background: #64748b; color: #fff; font-size: 0.8rem; padding: 4px 10px; border-radius: 9999px; }
        .duplicate-box { background: rgba(220, 38, 38, 0.15); border: 1px solid #dc2626; border-radius: 12px; padding: 18px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #0b1120;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-6">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/moderation" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-arrow-left me-1"></i> Back to Queue</a>
                <a href="/properties/{{ $property->slug }}" target="_blank" class="btn btn-outline-info btn-sm rounded-pill px-3"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Preview on Marketplace</a>
                <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- Title Banner -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary fs-6 font-monospace">{{ $property->unique_code }}</span>
                    @php
                        $modStatus = $property->moderation_status?->value ?? 'pending';
                        $statusBadgeClass = match($modStatus) {
                            'approved', 'published' => 'bg-success',
                            'pending', 'pending_approval' => 'bg-warning text-dark',
                            'rejected' => 'bg-danger',
                            'draft' => 'bg-secondary',
                            'expired' => 'bg-dark border border-secondary text-secondary',
                            'archived' => 'bg-dark text-muted',
                            default => 'bg-info',
                        };
                    @endphp
                    <span class="badge {{ $statusBadgeClass }} fs-6">{{ strtoupper(str_replace('_', ' ', $modStatus)) }}</span>
                    @if($property->isPropertyVerified())
                        <span class="badge-verified"><i class="fa-solid fa-certificate me-1"></i>Verified Property</span>
                    @endif
                </div>
                <h2 class="fw-bold mb-1">{{ $property->title }}</h2>
                <div class="text-secondary">
                    <i class="fa-solid fa-location-dot me-1 text-danger"></i>
                    {{ $property->location?->full_path ?? 'Lahore, Pakistan' }}
                    @if($property->address_details)
                        &bull; <span class="text-light">{{ $property->address_details }}</span>
                    @endif
                </div>
            </div>

            <!-- Header Quick Action Controls -->
            <div class="d-flex gap-2">
                <form method="POST" action="/admin/moderation/{{ $property->id }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-success rounded-pill px-4"><i class="fa-solid fa-check me-1"></i> Approve Listing</button>
                </form>
                <button type="button" class="btn btn-danger rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#rejectModal">
                    <i class="fa-solid fa-ban me-1"></i> Reject...
                </button>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Column: Details, Gallery, Duplicate Warning -->
            <div class="col-lg-8">
                <!-- Duplicate Warning Banner if Flagged -->
                @if($property->duplicate_of_property_id && !$property->is_duplicate_dismissed)
                    <div class="duplicate-box mb-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="text-danger fw-bold mb-0">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>Automated Duplicate Listing Alert ({{ $property->duplicate_similarity_score }}% Match)
                            </h5>
                            <span class="badge bg-danger">Flagged by Anti-Fraud Engine</span>
                        </div>
                        <p class="text-light small mb-3">
                            This listing appears highly similar or identical to existing listing
                            <strong>{{ $property->duplicateOf?->unique_code ?? '#' . $property->duplicate_of_property_id }}</strong>.
                        </p>

                        @if($property->duplicateOf)
                            <div class="bg-dark p-3 rounded mb-3 border border-secondary">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-3">
                                        @php
                                            $dupThumb = $property->duplicateOf->primaryImage->first()?->file_url ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=200';
                                        @endphp
                                        <img src="{{ $dupThumb }}" alt="Existing Match" class="img-fluid rounded" style="max-height: 100px; width: 100%; object-fit: cover;">
                                    </div>
                                    <div class="col-md-9">
                                        <div class="fw-bold text-white">{{ $property->duplicateOf->title }}</div>
                                        <div class="text-secondary small font-monospace">{{ $property->duplicateOf->unique_code }} &bull; Listed: {{ $property->duplicateOf->created_at->format('M d, Y') }}</div>
                                        <div class="d-flex gap-3 text-light small mt-1">
                                            <span><strong>Price:</strong> {{ number_format($property->duplicateOf->price) }} PKR</span>
                                            <span><strong>Size:</strong> {{ $property->duplicateOf->size }} {{ $property->duplicateOf->size_unit?->value ?? 'Marla' }}</span>
                                            <span><strong>Society:</strong> {{ $property->duplicateOf->location?->name ?? 'Lahore' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="d-flex gap-2">
                            <form method="POST" action="/admin/moderation/{{ $property->id }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="action" value="mark_duplicate">
                                <input type="hidden" name="original_property_id" value="{{ $property->duplicate_of_property_id }}">
                                <input type="hidden" name="notes" value="Confirmed duplicate of {{ $property->duplicateOf?->unique_code }}. Listing rejected.">
                                <button type="submit" class="btn btn-danger btn-sm rounded-pill">
                                    <i class="fa-solid fa-copy me-1"></i> Confirm Duplicate & Reject
                                </button>
                            </form>

                            <form method="POST" action="/admin/moderation/{{ $property->id }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="action" value="dismiss_duplicate">
                                <input type="hidden" name="notes" value="Moderator verified genuine independent listing. False positive dismissed.">
                                <button type="submit" class="btn btn-outline-light btn-sm rounded-pill">
                                    <i class="fa-solid fa-check me-1"></i> Dismiss False Positive
                                </button>
                            </form>
                        </div>
                    </div>
                @elseif($property->is_duplicate_dismissed)
                    <div class="alert alert-secondary mb-4 py-2 small">
                        <i class="fa-solid fa-circle-info me-1"></i> Previous duplicate warning was dismissed as false positive by moderation team.
                    </div>
                @endif

                <!-- Photo Gallery Card -->
                <div class="admin-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-images text-primary me-2"></i>Property Media Gallery ({{ $property->media->count() }})</h5>
                        <span class="text-secondary small">Click any thumbnail to inspect</span>
                    </div>

                    <div class="row g-2 mb-3">
                        @forelse($property->media as $media)
                            <div class="col-4 col-md-3">
                                <a href="{{ $media->file_url }}" target="_blank" class="d-block position-relative rounded overflow-hidden" style="height: 120px; background: #334155;">
                                    <img src="{{ $media->file_url }}" alt="Media" style="width: 100%; height: 100%; object-fit: cover;">
                                    @if($media->is_primary)
                                        <span class="badge bg-primary position-absolute bottom-0 start-0 m-1 small">Primary</span>
                                    @endif
                                </a>
                            </div>
                        @empty
                            <div class="col-12 text-center py-4 text-secondary">
                                <i class="fa-solid fa-image fs-1 mb-2 opacity-50"></i>
                                <p class="small mb-0">No media photos uploaded yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Core Details Card -->
                <div class="admin-card">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info text-info me-2"></i>Property Specifications & Pricing</h5>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-6">
                            <div class="text-secondary small">PRICE</div>
                            <div class="fs-4 fw-bold text-success">{{ number_format($property->price) }} {{ $property->currency }}</div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-secondary small">SIZE & UNIT</div>
                            <div class="fs-4 fw-bold text-white">{{ $property->size }} {{ $property->size_unit?->value ?? 'Marla' }}</div>
                            <div class="text-secondary small font-monospace">{{ number_format($property->size_in_sqft) }} Sq Ft</div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-secondary small">PROPERTY TYPE</div>
                            <div class="fs-5 fw-bold text-white">{{ ucfirst(str_replace('_', ' ', $property->property_type)) }}</div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-secondary small">PURPOSE</div>
                            <div class="fs-5 fw-bold text-white">{{ ucfirst(str_replace('_', ' ', $property->purpose?->value ?? 'For Sale')) }}</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4 text-light">
                        <div class="col-md-3 col-6">
                            <span class="text-secondary small d-block">Bedrooms</span>
                            <strong>{{ $property->bedrooms ?? 'N/A' }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-secondary small d-block">Bathrooms</span>
                            <strong>{{ $property->bathrooms ?? 'N/A' }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-secondary small d-block">Furnishing</span>
                            <strong>{{ ucfirst($property->furnishing ?? 'N/A') }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-secondary small d-block">Construction Status</span>
                            <strong>{{ ucfirst(str_replace('_', ' ', $property->construction_status ?? 'Ready')) }}</strong>
                        </div>
                    </div>

                    <h6 class="fw-bold text-secondary mb-2">Description</h6>
                    <div class="p-3 rounded bg-dark border border-secondary text-light mb-4" style="line-height: 1.6;">
                        {{ $property->description ?: 'No detailed description provided by the submitter.' }}
                    </div>

                    @if(!empty($property->features))
                        <h6 class="fw-bold text-secondary mb-2">Features & Amenities</h6>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            @foreach($property->features as $feat)
                                <span class="badge bg-secondary py-2 px-3"><i class="fa-solid fa-check text-success me-1"></i> {{ $feat }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Moderation History & Audit Trail -->
                <div class="admin-card">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-timeline text-primary me-2"></i>Moderation History & Audit Trail</h5>

                    <div class="timeline">
                        @forelse($property->moderationReviews as $review)
                            <div class="border-start border-2 border-secondary ps-3 mb-3 position-relative">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold text-info">{{ strtoupper(str_replace('_', ' ', $review->action)) }}</span>
                                    <span class="text-secondary small">{{ $review->created_at->format('M d, Y h:i A') }}</span>
                                </div>
                                <div class="text-secondary small">By: {{ $review->reviewer?->name ?? 'System Automated' }}</div>
                                @if($review->rejection_reason)
                                    <div class="text-danger small mt-1"><strong>Reason:</strong> {{ ucfirst(str_replace('_', ' ', $review->rejection_reason)) }}</div>
                                @endif
                                @if($review->notes)
                                    <div class="text-light small mt-1 bg-dark p-2 rounded border border-secondary">{{ $review->notes }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="text-secondary small mb-0">No past moderation reviews logged yet.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Report History if reported -->
                @if($property->reports->count() > 0)
                    <div class="admin-card border-danger">
                        <h5 class="fw-bold text-danger mb-3"><i class="fa-solid fa-flag me-2"></i>User Reports ({{ $property->reports->count() }})</h5>
                        <div class="table-responsive">
                            <table class="table table-dark table-sm align-middle mb-0">
                                <thead>
                                    <tr class="text-secondary">
                                        <th>DATE</th>
                                        <th>REASON</th>
                                        <th>REPORTER</th>
                                        <th>DETAILS</th>
                                        <th>STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($property->reports as $rep)
                                        <tr>
                                            <td class="small">{{ $rep->created_at->format('M d, Y') }}</td>
                                            <td><span class="badge bg-danger">{{ ucfirst(str_replace('_', ' ', $rep->reason)) }}</span></td>
                                            <td class="small">{{ $rep->reporter_name ?? $rep->reporter?->name ?? 'Anonymous' }}</td>
                                            <td class="small text-light">{{ $rep->details }}</td>
                                            <td><span class="badge bg-secondary">{{ $rep->status }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Column: Verification Badges & Moderation Action Center -->
            <div class="col-lg-4">
                <!-- Submitter & Agency Verification Profile -->
                <div class="admin-card">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-user-shield text-info me-2"></i>Submitter & Agency Profile</h5>

                    <!-- Owner Details -->
                    <div class="mb-4">
                        <div class="text-secondary small fw-bold mb-1">OWNER / SUBMITTER</div>
                        <div class="fs-6 fw-bold text-white">{{ $property->creator?->name ?? 'Direct Submission' }}</div>
                        <div class="text-secondary small">{{ $property->creator?->email ?? 'N/A' }}</div>
                        <div class="text-secondary small">{{ $property->creator?->phone ?? 'N/A' }}</div>

                        <div class="mt-2 d-flex flex-wrap gap-1">
                            @if($property->isEmailVerified())
                                <span class="badge-verified"><i class="fa-solid fa-envelope me-1"></i>Verified Email</span>
                            @else
                                <span class="badge-unverified"><i class="fa-solid fa-envelope me-1"></i>Unverified Email</span>
                            @endif

                            @if($property->isPhoneVerified())
                                <span class="badge-verified"><i class="fa-solid fa-phone me-1"></i>Verified Phone</span>
                            @else
                                <span class="badge-unverified"><i class="fa-solid fa-phone me-1"></i>Unverified Phone</span>
                            @endif
                        </div>
                    </div>

                    <!-- Agency Details -->
                    <div class="mb-3 pt-3 border-top border-secondary">
                        <div class="text-secondary small fw-bold mb-1">ASSOCIATED REAL ESTATE AGENCY</div>
                        @if($property->company)
                            <div class="fs-6 fw-bold text-white">{{ $property->company->name }}</div>
                            <div class="text-secondary small">{{ $property->company->city }} &bull; {{ $property->company->phone }}</div>

                            <div class="mt-2">
                                @if($property->isAgencyVerified())
                                    <span class="badge-verified"><i class="fa-solid fa-building-circle-check me-1"></i>Verified Agency Badge</span>
                                @else
                                    <span class="badge-unverified"><i class="fa-solid fa-building me-1"></i>Standard / Unverified Agency</span>
                                @endif
                            </div>
                        @else
                            <div class="text-secondary small">Independent / Direct Homeowner Listing (No Agency)</div>
                        @endif
                    </div>
                </div>

                <!-- Verified Property Badge Toggle Card -->
                <div class="admin-card">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-certificate text-warning me-2"></i>Verified Property Badge</h5>
                    <p class="text-secondary small mb-3">
                        Grant official "Verified Property" badge after physical site inspection or verification of official title deeds (Fard, Registry, Allotment letter).
                    </p>

                    @if($property->isPropertyVerified())
                        <div class="alert alert-success py-2 mb-3 small">
                            <i class="fa-solid fa-check-circle me-1"></i> Listing currently holds the Verified Property Badge!
                            <div class="text-muted mt-1">Verified on {{ $property->verified_at?->format('M d, Y') }} by {{ $property->verifiedBy?->name ?? 'Admin' }}.</div>
                        </div>
                        <form method="POST" action="/admin/moderation/{{ $property->id }}">
                            @csrf
                            <input type="hidden" name="action" value="unverify">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill">
                                <i class="fa-solid fa-circle-minus me-1"></i> Revoke Verified Property Badge
                            </button>
                        </form>
                    @else
                        <form method="POST" action="/admin/moderation/{{ $property->id }}">
                            @csrf
                            <input type="hidden" name="action" value="verify">
                            <div class="mb-2">
                                <input type="text" name="notes" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Verification notes (e.g. Allotment letter checked)...">
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm w-100 rounded-pill text-dark fw-bold">
                                <i class="fa-solid fa-certificate me-1"></i> Grant Verified Property Badge
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Action Controls Panel -->
                <div class="admin-card">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-sliders text-primary me-2"></i>Moderation Action Controls</h5>

                    <!-- Publish Button -->
                    <form method="POST" action="/admin/moderation/{{ $property->id }}" class="mb-2">
                        @csrf
                        <input type="hidden" name="action" value="publish">
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-dark border-secondary text-secondary">Duration</span>
                            <select name="duration_days" class="form-select bg-dark border-secondary text-white">
                                <option value="30">30 Days</option>
                                <option value="60" selected>60 Days</option>
                                <option value="90">90 Days</option>
                                <option value="180">180 Days</option>
                            </select>
                            <button type="submit" class="btn btn-success">
                                <i class="fa-solid fa-globe me-1"></i> Publish Live
                            </button>
                        </div>
                    </form>

                    <!-- Request Changes Form -->
                    <form method="POST" action="/admin/moderation/{{ $property->id }}" class="mb-2">
                        @csrf
                        <input type="hidden" name="action" value="request_changes">
                        <div class="mb-2">
                            <input type="text" name="notes" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Changes requested (e.g. upload clearer deed photo)..." required>
                        </div>
                        <button type="submit" class="btn btn-outline-warning btn-sm w-100 rounded-pill">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Request Changes (Back to Draft)
                        </button>
                    </form>

                    <!-- Extend Expiry Form -->
                    <form method="POST" action="/admin/moderation/{{ $property->id }}" class="mb-2">
                        @csrf
                        <input type="hidden" name="action" value="extend_expiry">
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-dark border-secondary text-secondary">+Days</span>
                            <input type="number" name="additional_days" class="form-control bg-dark border-secondary text-white" value="30" min="1" max="180">
                            <button type="submit" class="btn btn-outline-info">
                                <i class="fa-solid fa-calendar-plus me-1"></i> Extend Expiry
                            </button>
                        </div>
                    </form>

                    <!-- Archive Form -->
                    <form method="POST" action="/admin/moderation/{{ $property->id }}" class="mb-2">
                        @csrf
                        <input type="hidden" name="action" value="archive">
                        <button type="submit" class="btn btn-outline-secondary btn-sm w-100 rounded-pill" onclick="return confirm('Archive this property listing?')">
                            <i class="fa-solid fa-box-archive me-1"></i> Archive Property
                        </button>
                    </form>

                    <!-- Reject Button triggers Modal -->
                    <button type="button" class="btn btn-danger btn-sm w-100 rounded-pill mt-2" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fa-solid fa-ban me-1"></i> Reject Property Listing...
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered text-start">
            <form method="POST" action="/admin/moderation/{{ $property->id }}" class="modal-content bg-slate-900 text-white" style="background: #1e293b; border: 1px solid #475569;">
                @csrf
                <input type="hidden" name="action" value="reject">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Reject Property Listing</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary small mb-3">A mandatory rejection reason is required to notify the owner and guide resubmission.</p>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Reason for Rejection *</label>
                        <select name="rejection_reason" class="form-select bg-dark border-secondary text-white" required>
                            <option value="">Select reason...</option>
                            <option value="misleading_price">Invalid or Misleading Price</option>
                            <option value="low_quality_images">Low Quality / Watermarked Images</option>
                            <option value="duplicate">Duplicate Listing</option>
                            <option value="incomplete_details">Incomplete Property Details</option>
                            <option value="unverified_ownership">Unverified Ownership / No Authority</option>
                            <option value="prohibited_content">Prohibited or Offensive Content</option>
                            <option value="policy_violation">Platform Terms Violation</option>
                            <option value="other">Other Reason</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Notes / Instructions to Submitter</label>
                        <textarea name="notes" class="form-control bg-dark border-secondary text-white" rows="4" placeholder="Detail the specific corrections required..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill"><i class="fa-solid fa-ban me-1"></i> Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

