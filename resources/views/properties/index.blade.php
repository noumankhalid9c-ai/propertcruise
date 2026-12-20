<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties for Sale & Rent in Lahore — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .property-card { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; transition: all 0.25s; }
        .property-card:hover { transform: translateY(-4px); box-shadow: 0 15px 30px -10px rgba(0,0,0,0.1); }
        .property-img { height: 210px; object-fit: cover; width: 100%; }
        .filter-sidebar { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 24px; position: sticky; top: 90px; }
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
                <a href="/societies" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">Societies Directory</a>
                <a href="/workspace" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Agency CRM</a>
                <a href="/admin" class="btn btn-dark btn-sm fw-semibold rounded-pill px-3">Super Admin</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active">Properties in Lahore</li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- FILTER SIDEBAR -->
            <div class="col-lg-3">
                <div class="filter-sidebar">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-sliders text-primary me-2"></i>Filter Search</h5>
                    <form action="/properties" method="GET">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Purpose</label>
                            <select name="purpose" class="form-select form-select-sm">
                                <option value="">Any Purpose</option>
                                <option value="for_sale" {{ request('purpose') == 'for_sale' ? 'selected' : '' }}>For Sale</option>
                                <option value="for_rent" {{ request('purpose') == 'for_rent' ? 'selected' : '' }}>For Rent</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Lahore Society</label>
                            <select name="location_id" class="form-select form-select-sm">
                                <option value="">All Societies</option>
                                @foreach($societies as $soc)
                                    <option value="{{ $soc->id }}" {{ request('location_id') == $soc->id ? 'selected' : '' }}>{{ $soc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Property Type</label>
                            <select name="property_type" class="form-select form-select-sm">
                                <option value="">All Types</option>
                                <option value="house">House / Villa</option>
                                <option value="residential_plot">Residential Plot</option>
                                <option value="commercial_plot">Commercial Plot</option>
                                <option value="flat">Flat / Apartment</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Size in Marla</label>
                            <select name="size_marla" class="form-select form-select-sm">
                                <option value="">Any Size</option>
                                <option value="5" {{ request('size_marla') == '5' ? 'selected' : '' }}>5 Marla</option>
                                <option value="10" {{ request('size_marla') == '10' ? 'selected' : '' }}>10 Marla</option>
                                <option value="20" {{ request('size_marla') == '20' ? 'selected' : '' }}>1 Kanal (20 Marla)</option>
                                <option value="40" {{ request('size_marla') == '40' ? 'selected' : '' }}>2 Kanal (40 Marla)</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Max Price (PKR)</label>
                            <input type="number" name="max_price" class="form-control form-control-sm" placeholder="e.g. 100000000" value="{{ request('max_price') }}">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold py-2 rounded-3">
                            Apply Filters
                        </button>
                    </form>
                </div>
            </div>

            <!-- LISTINGS GRID -->
            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Showing {{ $properties->total() }} Properties in Lahore</h5>
                    <span class="text-muted small">Sorted by Featured</span>
                </div>

                <div class="row g-4">
                    @forelse($properties as $prop)
                        <div class="col-md-6 col-lg-6">
                            <div class="property-card h-100 d-flex flex-column">
                                <div class="position-relative">
                                    <img src="{{ $prop->media->first()?->file_url ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80' }}" class="property-img" alt="{{ $prop->title }}">
                                    <span class="position-absolute top-0 start-0 m-2 badge bg-success rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-check-circle me-1"></i> Verified
                                    </span>
                                    <span class="position-absolute top-0 end-0 m-2 badge bg-dark text-white">
                                        {{ strtoupper($prop->purpose->value) }}
                                    </span>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1">
                                    <div class="fs-4 fw-extrabold text-primary mb-1">
                                        PKR {{ number_format($prop->price) }}
                                    </div>
                                    <h5 class="fw-bold text-dark mb-2">
                                        <a href="/properties/{{ $prop->slug }}" class="text-dark text-decoration-none">
                                            {{ $prop->title }}
                                        </a>
                                    </h5>
                                    <p class="text-muted small mb-3">
                                        <i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $prop->location?->full_path ?? 'Lahore, Pakistan' }}
                                    </p>
                                    
                                    <div class="d-flex justify-content-between border-top border-bottom py-2 text-muted small my-auto">
                                        <span><i class="fa-solid fa-ruler-combined me-1"></i> {{ $prop->size }} {{ ucfirst($prop->size_unit->value) }}</span>
                                        @if($prop->bedrooms)
                                            <span><i class="fa-solid fa-bed me-1"></i> {{ $prop->bedrooms }} Beds</span>
                                        @endif
                                        @if($prop->bathrooms)
                                            <span><i class="fa-solid fa-bath me-1"></i> {{ $prop->bathrooms }} Baths</span>
                                        @endif
                                    </div>

                                    <div class="mt-3 pt-2 d-flex justify-content-between align-items-center">
                                        <span class="small text-muted fw-semibold">
                                            <i class="fa-solid fa-building text-primary me-1"></i> {{ $prop->company?->name ?? 'Apex Properties DHA' }}
                                        </span>
                                        <a href="/properties/{{ $prop->slug }}" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-bold">
                                            Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center py-5">
                            <p class="text-muted">No properties match your current filters.</p>
                        </div>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $properties->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>

