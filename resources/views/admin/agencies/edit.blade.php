<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Agency {{ $agency->name }} — Super Admin Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 28px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/agencies/{{ $agency->id }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Agency
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5" style="max-width: 860px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Agency Information</h3>
                <div class="text-secondary small">Editing {{ $agency->name }} (<code>{{ $agency->agency_code ?? ('PC-00' . $agency->id) }}</code>)</div>
            </div>
            <a href="/admin/agencies/{{ $agency->id }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger border-0 bg-danger text-white py-3 mb-4 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i> Please fix errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="/admin/agencies/{{ $agency->id }}" class="admin-card">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Agency Public Trading Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control bg-dark border-secondary text-white" value="{{ old('name', $agency->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Legal Registered Business Name</label>
                    <input type="text" name="legal_business_name" class="form-control bg-dark border-secondary text-white" value="{{ old('legal_business_name', $agency->legal_business_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Business Registration / NTN</label>
                    <input type="text" name="business_registration_number" class="form-control bg-dark border-secondary text-white" value="{{ old('business_registration_number', $agency->business_registration_number) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Primary City <span class="text-danger">*</span></label>
                    <input type="text" name="city" class="form-control bg-dark border-secondary text-white" value="{{ old('city', $agency->city) }}" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label small text-secondary fw-semibold">Office Address</label>
                    <input type="text" name="address" class="form-control bg-dark border-secondary text-white" value="{{ old('address', $agency->address) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Official Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control bg-dark border-secondary text-white" value="{{ old('email', $agency->email) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control bg-dark border-secondary text-white" value="{{ old('phone', $agency->phone) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">WhatsApp Number</label>
                    <input type="text" name="whatsapp" class="form-control bg-dark border-secondary text-white" value="{{ old('whatsapp', $agency->whatsapp) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Website URL</label>
                    <input type="url" name="website" class="form-control bg-dark border-secondary text-white" value="{{ old('website', $agency->website) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Operational Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select bg-dark border-secondary text-white" required>
                        <option value="active" {{ old('status', $agency->status) === 'active' ? 'selected' : '' }}>Active (Workspace Open)</option>
                        <option value="suspended" {{ old('status', $agency->status) === 'suspended' ? 'selected' : '' }}>Suspended (Access Restricted)</option>
                        <option value="deactivated" {{ old('status', $agency->status) === 'deactivated' ? 'selected' : '' }}>Deactivated</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label small text-secondary fw-semibold">Agency Description</label>
                    <textarea name="description" class="form-control bg-dark border-secondary text-white" rows="3">{{ old('description', $agency->description) }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-4 border-top border-secondary mt-4">
                <a href="/admin/agencies/{{ $agency->id }}" class="btn btn-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-5 fw-bold">Save Changes</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

