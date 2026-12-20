<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listing Reports Queue — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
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
                <a href="/admin/agencies/verification" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-building-circle-check me-1"></i> Agencies</a>
                <a href="/admin/moderation/reports" class="btn btn-danger btn-sm rounded-pill px-3 active"><i class="fa-solid fa-triangle-exclamation me-1"></i> Reports Queue</a>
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

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Reported Property Listings</h2>
                <p class="text-secondary mb-0">Community fraud alerts, price disputes, and quality violation reports submitted by public marketplace users.</p>
            </div>
            <div>
                <a href="/admin/moderation" class="btn btn-outline-light btn-sm rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Moderation</a>
            </div>
        </div>

        <div class="admin-card">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead class="text-secondary small">
                        <tr>
                            <th>REPORTED PROPERTY</th>
                            <th>REASON</th>
                            <th>DETAILS & EVIDENCE</th>
                            <th>REPORTER CONTACT</th>
                            <th>REPORTED AT</th>
                            <th>STATUS</th>
                            <th class="text-end">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                            <tr>
                                <td>
                                    @if($report->property)
                                        <a href="/admin/moderation/{{ $report->property->id }}" class="fw-bold text-white text-decoration-none">
                                            {{ Str::limit($report->property->title, 32) }}
                                        </a>
                                        <div class="text-secondary small font-monospace">{{ $report->property->unique_code }}</div>
                                    @else
                                        <span class="text-muted">Deleted Property #{{ $report->property_id }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-danger fs-6">{{ ucfirst(str_replace('_', ' ', $report->reason)) }}</span>
                                </td>
                                <td>
                                    <div class="text-light small" style="max-width: 280px;">{{ $report->details ?: 'No detailed message provided.' }}</div>
                                </td>
                                <td>
                                    <div class="text-white small">{{ $report->reporter_name ?? $report->reporter?->name ?? 'Anonymous' }}</div>
                                    <div class="text-secondary small">{{ $report->reporter_email ?? $report->reporter?->email ?? 'No Email' }}</div>
                                    <div class="text-secondary small">{{ $report->reporter_phone ?? 'No Phone' }}</div>
                                </td>
                                <td>
                                    <div class="text-white small">{{ $report->created_at->diffForHumans() }}</div>
                                    <div class="text-secondary small">{{ $report->created_at->format('M d, Y') }}</div>
                                </td>
                                <td>
                                    @php
                                        $rClass = match($report->status) {
                                            'pending' => 'bg-warning text-dark',
                                            'reviewed' => 'bg-info',
                                            'action_taken' => 'bg-danger',
                                            'dismissed' => 'bg-secondary',
                                            default => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $rClass }}">{{ strtoupper(str_replace('_', ' ', $report->status)) }}</span>
                                    @if($report->resolvedBy)
                                        <div class="text-secondary small mt-1">By {{ $report->resolvedBy->name }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        @if($report->status === 'pending')
                                            <!-- Dismiss Report Form -->
                                            <form method="POST" action="/admin/moderation/reports/{{ $report->id }}/resolve" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="dismissed">
                                                <input type="hidden" name="admin_notes" value="Dismissed as unverified / false report.">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill" title="Dismiss Report">
                                                    <i class="fa-solid fa-check me-1"></i> Dismiss
                                                </button>
                                            </form>

                                            <!-- Action Taken Form -->
                                            <form method="POST" action="/admin/moderation/reports/{{ $report->id }}/resolve" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="action_taken">
                                                <input type="hidden" name="admin_notes" value="Action taken against listing.">
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill" title="Mark Action Taken">
                                                    <i class="fa-solid fa-gavel me-1"></i> Action Taken
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-secondary">
                                    <i class="fa-solid fa-circle-check fs-1 mb-3 d-block opacity-25 text-success"></i>
                                    <h5>No listing reports found</h5>
                                    <p class="small mb-0">The marketplace report queue is completely clean!</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $reports->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

