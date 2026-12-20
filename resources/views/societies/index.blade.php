<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lahore Housing Societies & Locations Directory — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .society-card { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 24px; transition: all 0.25s; }
        .society-card:hover { transform: translateY(-4px); box-shadow: 0 15px 25px -5px rgba(0,0,0,0.08); }
        .phase-badge { background: #f1f5f9; border-radius: 8px; padding: 6px 12px; font-size: 0.82rem; font-weight: 600; margin: 4px; display: inline-block; color: #334155; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">Browse Properties</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="text-center max-w-xl mx-auto mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-1 rounded-pill fw-bold mb-2">DYNAMIC HIERARCHICAL DATABASE</span>
            <h1 class="fw-extrabold text-dark">Lahore Housing Societies & Locations Directory</h1>
            <p class="text-muted">Explore verified boundaries, phases, sectors, and blocks across Lahore real estate.</p>
        </div>

        <div class="row g-4">
            @foreach($societies as $soc)
                <div class="col-md-6 col-lg-6">
                    <div class="society-card h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h4 class="fw-bold text-dark mb-1">
                                    <i class="fa-solid fa-tree-city text-primary me-2"></i>{{ $soc->name }}
                                </h4>
                                <span class="badge bg-success-subtle text-success small">Verified Location Boundary</span>
                            </div>
                            <a href="/properties?location_id={{ $soc->id }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                View Listings
                            </a>
                        </div>

                        <p class="text-muted small mb-3">
                            Contains {{ $soc->children->count() }} Sub-Phases / Sectors in Lahore, Punjab.
                        </p>

                        <div class="mt-auto pt-3 border-top">
                            <h6 class="fw-bold small text-muted text-uppercase mb-2">Phases / Sectors:</h6>
                            <div>
                                @foreach($soc->children as $child)
                                    <span class="phase-badge">
                                        {{ $child->name }}
                                        @if($child->children->count() > 0)
                                            <span class="text-muted" style="font-size: 0.75rem;">({{ $child->children->count() }} blocks)</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>

