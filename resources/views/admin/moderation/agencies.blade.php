<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agency Verification Review Center — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .badge-verified { background: #059669; color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px; }
        .badge-pending { background: #d97706; color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px; }
        .badge-rejected { background: #dc2626; color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px; }
        .badge-suspended { background: #475569; color: #fff; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px; }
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
                <a href="/admin/moderation" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-shield-halved me-1"></i> Properties</a>
                <a href="/admin/agencies/verification" class="btn btn-primary btn-sm rounded-pill px-3 active"><i class="fa-solid fa-building-circle-check me-1"></i> Agencies</a>
                <a href="/admin/moderation/reports" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-triangle-exclamation me-1"></i> Reports</a>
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

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1"><i class="fa-solid fa-building-circle-check text-primary me-2"></i>Agency Verification Review Center</h2>
                <p class="text-secondary mb-0">Review real estate agency business registration, tax NTN, representative details, and grant official "Verified Agency" badges.</p>
            </div>
        </div>

        <!-- Filter bar -->
        <div class="admin-card mb-4">
            <form method="GET" action="/admin/agencies/verification" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search agency name, registration number, email..." value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <select name="verification_status" class="form-select bg-dark border-secondary text-white">
                        <option value="all" {{ request('verification_status') === 'all' ? 'selected' : '' }}>All Verification Statuses</option>
                        <option value="pending_verification" {{ request('verification_status') === 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                        <option value="verified" {{ request('verification_status') === 'verified' ? 'selected' : '' }}>Verified Agencies</option>
                        <option value="rejected" {{ request('verification_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="suspended" {{ request('verification_status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="not_submitted" {{ request('verification_status') === 'not_submitted' ? 'selected' : '' }}>Not Submitted</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="fa-solid fa-filter me-1"></i> Filter Agencies</button>
                    <a href="/admin/agencies/verification" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <!-- Agency List Table -->
        <div class="admin-card">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead class="text-secondary small">
                        <tr>
                            <th>AGENCY NAME</th>
                            <th>REGISTRATION & NTN</th>
                            <th>REPRESENTATIVE</th>
                            <th>VERIFICATION STATUS</th>
                            <th>PROPERTIES</th>
                            <th>VERIFIED BY</th>
                            <th class="text-end">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($agencies as $agency)
                            <tr>
                                <td>
                                    <div class="fw-bold text-white fs-6">{{ $agency->name }}</div>
                                    <div class="text-secondary small">{{ $agency->email }} &bull; {{ $agency->city }}</div>
                                    @if($agency->website)
                                        <a href="{{ $agency->website }}" target="_blank" class="small text-info text-decoration-none">
                                            <i class="fa-solid fa-globe me-1"></i>{{ Str::limit($agency->website, 28) }}
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-white">{{ $agency->registered_business_name ?: '—' }}</div>
                                    <div class="text-secondary small font-monospace">{{ $agency->business_registration_number ?: 'No Registration No.' }}</div>
                                </td>
                                <td>
                                    <div class="text-white">{{ $agency->representative_name ?: '—' }}</div>
                                    <div class="text-secondary small">{{ $agency->phone ?: 'No Phone' }}</div>
                                </td>
                                <td>
                                    @php
                                        $vStatus = $agency->verification_status ?: ($agency->is_verified ? 'verified' : 'not_submitted');
                                    @endphp
                                    @if($agency->isAgencyVerified() || $vStatus === 'verified')
                                        <span class="badge-verified"><i class="fa-solid fa-circle-check me-1"></i>VERIFIED AGENCY</span>
                                    @elseif($vStatus === 'pending_verification')
                                        <span class="badge-pending"><i class="fa-solid fa-clock me-1"></i>PENDING REVIEW</span>
                                    @elseif($vStatus === 'rejected')
                                        <span class="badge-rejected"><i class="fa-solid fa-circle-xmark me-1"></i>REJECTED</span>
                                    @elseif($vStatus === 'suspended')
                                        <span class="badge-suspended"><i class="fa-solid fa-ban me-1"></i>SUSPENDED</span>
                                    @else
                                        <span class="badge bg-secondary">NOT SUBMITTED</span>
                                    @endif

                                    @if($agency->verification_notes)
                                        <div class="text-secondary small mt-1" style="max-width: 200px;">{{ Str::limit($agency->verification_notes, 40) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-secondary fs-6">{{ $agency->properties_count }}</span>
                                </td>
                                <td>
                                    @if($agency->verifiedBy)
                                        <div class="text-white small">{{ $agency->verifiedBy->name }}</div>
                                        <div class="text-secondary small">{{ $agency->verified_at?->format('M d, Y') }}</div>
                                    @else
                                        <span class="text-secondary small">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <!-- Verify Form -->
                                        @if(!$agency->isAgencyVerified())
                                            <form method="POST" action="/admin/agencies/verification/{{ $agency->id }}/verify" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm rounded-pill" title="Verify Agency">
                                                    <i class="fa-solid fa-check me-1"></i> Verify
                                                </button>
                                            </form>
                                        @endif

                                        <!-- Reject Trigger Modal -->
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#rejectAgencyModal{{ $agency->id }}" title="Reject Agency">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>

                                        <!-- Suspend Form -->
                                        @if($agency->isAgencyVerified())
                                            <form method="POST" action="/admin/agencies/verification/{{ $agency->id }}/suspend" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="reason" value="Suspended by super admin for quality audit.">
                                                <button type="submit" class="btn btn-outline-warning btn-sm rounded-pill" title="Suspend Agency Badge">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    <!-- Reject Agency Modal -->
                                    <div class="modal fade" id="rejectAgencyModal{{ $agency->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <form method="POST" action="/admin/agencies/verification/{{ $agency->id }}/reject" class="modal-content bg-slate-900 text-white" style="background: #1e293b; border: 1px solid #475569;">
                                                @csrf
                                                <div class="modal-header border-secondary">
                                                    <h5 class="modal-title text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Reject Agency Verification</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-secondary small mb-3">Rejecting verification for <strong>{{ $agency->name }}</strong>. Please provide a clear explanation so the agency can rectify their submission.</p>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small">Rejection Reason *</label>
                                                        <textarea name="reason" class="form-control bg-dark border-secondary text-white" rows="3" placeholder="e.g. Invalid business registration document, NTN does not match agency title..." required></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-secondary">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill">Reject Agency</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-secondary">
                                    <i class="fa-solid fa-building fs-1 mb-3 d-block opacity-25"></i>
                                    <h5>No agencies found</h5>
                                    <p class="small mb-0">No real estate agencies match the selected filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $agencies->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

