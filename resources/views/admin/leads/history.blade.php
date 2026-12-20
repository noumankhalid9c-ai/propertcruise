<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Lead Assignment Audit History — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="/admin/leads/distribution" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Distribution
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>Global Lead Assignment Audit Trail</h3>
                <div class="text-secondary small">Comprehensive immutable history of every lead routing, transfer, agent delegation, and unassignment</div>
            </div>
            <a href="/admin/reports/export-leads" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-download me-1"></i> Export CSV
            </a>
        </div>

        <div class="admin-card mb-4">
            <form method="GET" action="/admin/leads/history" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="lead_code" class="form-control bg-dark border-secondary text-white" placeholder="Search by Lead Code (PC-LD-XXXXX)..." value="{{ request('lead_code') }}">
                </div>
                <div class="col-md-4">
                    <select name="company_id" class="form-select bg-dark border-secondary text-white">
                        <option value="">All Agencies</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                                {{ $company->name }} ({{ $company->agency_code ?? ('PC-00' . $company->id) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="/admin/leads/history" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>

        <div class="admin-card">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Lead Code & Client</th>
                            <th>Routing Source (From)</th>
                            <th>Routing Target (To)</th>
                            <th>Assigned Staff Agent</th>
                            <th>Authorized By</th>
                            <th>Type</th>
                            <th>Operational Reason / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($histories as $h)
                            <tr>
                                <td>{{ $h->created_at->format('Y-m-d H:i') }}</td>
                                <td>
                                    <a href="/admin/leads/{{ $h->lead_id }}" class="fw-bold text-info text-decoration-none">
                                        <code>{{ $h->lead?->lead_code }}</code>
                                    </a>
                                    <div class="small text-secondary">{{ $h->lead?->customer_name }}</div>
                                </td>
                                <td>{{ $h->fromCompany?->name ?? 'Global Pool (Platform)' }}</td>
                                <td class="fw-bold text-primary">{{ $h->toCompany?->name ?? 'Global Pool (Platform)' }}</td>
                                <td>{{ $h->toUser?->name ?? 'Agency Pool' }}</td>
                                <td>{{ $h->assignedBy?->name ?? 'Super Admin' }}</td>
                                <td><span class="badge bg-secondary text-uppercase">{{ $h->assignment_type }}</span></td>
                                <td class="small text-light">{{ $h->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-secondary">No history records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $histories->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

