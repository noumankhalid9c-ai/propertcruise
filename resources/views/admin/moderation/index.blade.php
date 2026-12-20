<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Verification & Moderation Center — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 20px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .badge-verified { background: #059669; color: #fff; font-size: 0.75rem; padding: 4px 8px; border-radius: 9999px; }
        .badge-unverified { background: #64748b; color: #fff; font-size: 0.75rem; padding: 4px 8px; border-radius: 9999px; }
        .badge-duplicate { background: #dc2626; color: #fff; font-size: 0.75rem; padding: 4px 8px; border-radius: 9999px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #0b1120;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-6">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-gauge me-1"></i> Dashboard</a>
                <a href="/admin/moderation" class="btn btn-primary btn-sm rounded-pill px-3 active"><i class="fa-solid fa-shield-halved me-1"></i> Moderation Queue</a>
                <a href="/admin/agencies/verification" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-building-circle-check me-1"></i> Agencies</a>
                <a href="/admin/moderation/reports" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-triangle-exclamation me-1"></i> Reports</a>
                <a href="/admin/users" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-users me-1"></i> Users</a>
                <a href="/" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Public Portal</a>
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

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1"><i class="fa-solid fa-shield-halved text-primary me-2"></i>Property Verification & Moderation Center</h2>
                <p class="text-secondary mb-0">Review, verify, and moderate property listings submitted across Pakistan and Lahore real estate agencies.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/admin/moderation" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="fa-solid fa-rotate me-1"></i> Refresh</a>
                <a href="/admin/moderation/reports" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fa-solid fa-flag me-1"></i> Reported Listings ({{ $stats['reported'] }})</a>
            </div>
        </div>

        <!-- 8 Summary Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-primary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">TOTAL SUBMITTED</div>
                            <div class="fs-3 fw-bolder">{{ number_format($stats['total_submitted']) }}</div>
                        </div>
                        <i class="fa-solid fa-folder-open text-primary fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">PENDING APPROVAL</div>
                            <div class="fs-3 fw-bolder text-warning">{{ number_format($stats['pending_approval']) }}</div>
                        </div>
                        <i class="fa-solid fa-clock text-warning fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-info">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">APPROVED</div>
                            <div class="fs-3 fw-bolder text-info">{{ number_format($stats['approved']) }}</div>
                        </div>
                        <i class="fa-solid fa-circle-check text-info fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">PUBLISHED (LIVE)</div>
                            <div class="fs-3 fw-bolder text-success">{{ number_format($stats['published']) }}</div>
                        </div>
                        <i class="fa-solid fa-globe text-success fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-danger">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">REJECTED</div>
                            <div class="fs-3 fw-bolder text-danger">{{ number_format($stats['rejected']) }}</div>
                        </div>
                        <i class="fa-solid fa-circle-xmark text-danger fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-secondary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">EXPIRED</div>
                            <div class="fs-3 fw-bolder text-secondary">{{ number_format($stats['expired']) }}</div>
                        </div>
                        <i class="fa-solid fa-calendar-xmark text-secondary fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-danger">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">REPORTED LISTINGS</div>
                            <div class="fs-3 fw-bolder text-danger">{{ number_format($stats['reported']) }}</div>
                        </div>
                        <i class="fa-solid fa-triangle-exclamation text-danger fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-card border-start border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-bold">SUSPECTED DUPLICATES</div>
                            <div class="fs-3 fw-bolder text-warning">{{ number_format($stats['potential_duplicates']) }}</div>
                        </div>
                        <i class="fa-solid fa-clone text-warning fs-2 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="admin-card mb-4">
            <form method="GET" action="/admin/moderation" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search code, title, phone, agency..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select bg-dark border-secondary text-white">
                        <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' || !request()->has('status') ? 'selected' : '' }}>Pending Approval</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="location_id" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Societies</option>
                        @foreach($societies as $soc)
                            <option value="{{ $soc->id }}" {{ request('location_id') == $soc->id ? 'selected' : '' }}>{{ $soc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="company_id" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Agencies</option>
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}" {{ request('company_id') == $comp->id ? 'selected' : '' }}>{{ $comp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="duplicates_only" value="1" id="dupCheck" {{ request('duplicates_only') ? 'checked' : '' }}>
                        <label class="form-check-label text-warning small" for="dupCheck">
                            <i class="fa-solid fa-clone me-1"></i>Duplicates Only
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="reported_only" value="1" id="repCheck" {{ request('reported_only') ? 'checked' : '' }}>
                        <label class="form-check-label text-danger small" for="repCheck">
                            <i class="fa-solid fa-flag me-1"></i>Reported Only
                        </label>
                    </div>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="/admin/moderation" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-xmark"></i></a>
                </div>
            </form>
        </div>

        <!-- Moderation Queue Table -->
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Moderation Queue ({{ $properties->total() }})</h5>
                <span class="text-secondary small">Showing {{ $properties->firstItem() ?? 0 }}-{{ $properties->lastItem() ?? 0 }} of {{ $properties->total() }}</span>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead class="text-secondary small">
                        <tr>
                            <th>PROPERTY</th>
                            <th>AGENCY / SUBMITTER</th>
                            <th>LOCATION</th>
                            <th>PRICE & SIZE</th>
                            <th>SUBMISSION</th>
                            <th>STATUS & BADGES</th>
                            <th>FRAUD / DUPLICATE</th>
                            <th class="text-end">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($properties as $property)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div style="width: 52px; height: 52px; border-radius: 8px; overflow: hidden; background: #334155; flex-shrink: 0;">
                                            @php
                                                $thumb = $property->primaryImage->first()?->file_url ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=150';
                                            @endphp
                                            <img src="{{ $thumb }}" alt="{{ $property->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                                        </div>
                                        <div>
                                            <a href="/admin/moderation/{{ $property->id }}" class="fw-bold text-white text-decoration-none">
                                                {{ Str::limit($property->title, 36) }}
                                            </a>
                                            <div class="text-secondary small font-monospace">{{ $property->unique_code }} &bull; {{ ucfirst(str_replace('_', ' ', $property->property_type)) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($property->company)
                                        <div class="fw-semibold text-white">{{ $property->company->name }}</div>
                                        @if($property->company->isAgencyVerified())
                                            <span class="badge-verified"><i class="fa-solid fa-check-circle me-1"></i>Verified Agency</span>
                                        @else
                                            <span class="badge-unverified">Unverified Agency</span>
                                        @endif
                                    @else
                                        <div class="fw-semibold text-white">{{ $property->creator?->name ?? 'Individual Owner' }}</div>
                                        <div class="text-secondary small">{{ $property->creator?->phone ?? 'No Phone' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-white">{{ $property->location?->name ?? 'Lahore' }}</div>
                                    <div class="text-secondary small">{{ $property->location?->parent?->name ?? 'Punjab' }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-success">{{ number_format($property->price) }} {{ $property->currency }}</div>
                                    <div class="text-secondary small">{{ $property->size }} {{ $property->size_unit?->value ?? 'Marla' }} ({{ number_format($property->size_in_sqft) }} sq ft)</div>
                                </td>
                                <td>
                                    <div class="text-white small">{{ $property->submitted_at ? $property->submitted_at->diffForHumans() : $property->created_at->diffForHumans() }}</div>
                                    <div class="text-secondary small">{{ $property->created_at->format('M d, Y') }}</div>
                                </td>
                                <td>
                                    @php
                                        $modStatus = $property->moderation_status?->value ?? 'pending';
                                        $statusClass = match($modStatus) {
                                            'approved', 'published' => 'bg-success',
                                            'pending', 'pending_approval' => 'bg-warning text-dark',
                                            'rejected' => 'bg-danger',
                                            'draft' => 'bg-secondary',
                                            'expired' => 'bg-dark border border-secondary text-secondary',
                                            'archived' => 'bg-dark text-muted',
                                            default => 'bg-info',
                                        };
                                    @endphp
                                    <span class="badge {{ $statusClass }} mb-1">{{ strtoupper(str_replace('_', ' ', $modStatus)) }}</span>
                                    <div class="d-flex gap-1 flex-wrap">
                                        @if($property->isPropertyVerified())
                                            <span class="badge bg-success" title="Title deeds & physical visit verified"><i class="fa-solid fa-certificate me-1"></i>Verified Prop</span>
                                        @endif
                                        @if($property->isPhoneVerified())
                                            <span class="badge bg-info text-dark" title="Owner contact phone verified via OTP"><i class="fa-solid fa-phone me-1"></i>Phone</span>
                                        @endif
                                        @if($property->isEmailVerified())
                                            <span class="badge bg-secondary" title="Email address verified"><i class="fa-solid fa-envelope me-1"></i>Email</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($property->duplicate_of_property_id && !$property->is_duplicate_dismissed)
                                        <span class="badge-duplicate mb-1 d-inline-block">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $property->duplicate_similarity_score }}% Duplicate
                                        </span>
                                        <div class="text-secondary small font-monospace">Matches {{ $property->duplicateOf?->unique_code ?? '#' . $property->duplicate_of_property_id }}</div>
                                    @elseif($property->is_duplicate_dismissed)
                                        <span class="badge bg-secondary small">Duplicate Dismissed</span>
                                    @else
                                        <span class="text-muted small"><i class="fa-solid fa-check text-success me-1"></i>Clean</span>
                                    @endif

                                    @if($property->reports_count > 0)
                                        <div class="mt-1">
                                            <span class="badge bg-danger">{{ $property->reports_count }} Reports</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <a href="/admin/moderation/{{ $property->id }}" class="btn btn-outline-info btn-sm rounded-pill" title="Review listing details">
                                            <i class="fa-solid fa-magnifying-glass me-1"></i> Review
                                        </a>

                                        @if($property->isPending() || $property->isDraft())
                                            <!-- Quick Approve Form -->
                                            <form method="POST" action="/admin/moderation/{{ $property->id }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm rounded-pill" title="Approve listing">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>

                                            <!-- Quick Reject Button triggers Modal -->
                                            <button type="button" class="btn btn-danger btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $property->id }}" title="Reject listing">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>

                                            <!-- Reject Modal -->
                                            <div class="modal fade" id="rejectModal{{ $property->id }}" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered text-start">
                                                    <form method="POST" action="/admin/moderation/{{ $property->id }}" class="modal-content bg-slate-900 text-white" style="background: #1e293b; border: 1px solid #475569;">
                                                        @csrf
                                                        <input type="hidden" name="action" value="reject">
                                                        <div class="modal-header border-secondary">
                                                            <h5 class="modal-title text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Reject Property Listing</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="text-secondary small mb-3">Rejecting <strong>{{ $property->unique_code }}</strong> ({{ $property->title }}). A rejection reason is mandatory to guide the owner.</p>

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
                                                                <label class="form-label fw-bold small">Feedback / Notes to Submitter</label>
                                                                <textarea name="notes" class="form-control bg-dark border-secondary text-white" rows="3" placeholder="Explain what needs to be changed so the owner can resubmit..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-secondary">
                                                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger btn-sm rounded-pill"><i class="fa-solid fa-ban me-1"></i> Confirm Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-secondary">
                                    <i class="fa-solid fa-inbox fs-1 mb-3 d-block opacity-25"></i>
                                    <h5>No property listings found</h5>
                                    <p class="small mb-0">No properties match your current search or moderation filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $properties->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

