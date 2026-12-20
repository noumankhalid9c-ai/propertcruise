<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provision or Clone Agency Workspace — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 28px; }
        .cloning-box { background: rgba(59, 130, 246, 0.05); border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 12px; padding: 20px; }
        .assurance-box { background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 12px; padding: 18px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/agencies" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Agencies
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5" style="max-width: 960px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-building-circle-arrow-right text-primary me-2"></i>Provision New Real Estate Agency</h3>
                <div class="text-secondary small">Create an independent B2B workspace or clone an existing agency's configuration</div>
            </div>
            <a href="/admin/agencies" class="btn btn-outline-secondary btn-sm">Cancel</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger border-0 bg-danger text-white py-3 mb-4 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i> Please fix the following errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="/admin/agencies" class="admin-card">
            @csrf

            <!-- 1. WORKSPACE CLONING ACCELERATOR -->
            <div class="cloning-box mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-primary mb-0"><i class="fa-solid fa-clone me-2"></i>Workspace Cloning Accelerator</h5>
                    <span class="badge bg-primary">Optional</span>
                </div>
                <p class="small text-secondary mb-3">
                    Speed up agency onboarding by replicating another agency's proven pipeline stages, custom roles, and operational configurations.
                </p>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label small text-secondary fw-semibold">Clone Configuration From Template Agency</label>
                        <select name="clone_from_agency_id" class="form-select bg-dark border-secondary text-white" id="cloneAgencySelect">
                            <option value="">-- Do Not Clone (Set Up Fresh Workspace) --</option>
                            @foreach($existingAgencies as $existing)
                                <option value="{{ $existing->id }}" {{ (request('clone_source_id') == $existing->id || old('clone_from_agency_id') == $existing->id) ? 'selected' : '' }}>
                                    {{ $existing->name }} ({{ $existing->agency_code ?? ('PC-00' . $existing->id) }}) — {{ $existing->city }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label small text-secondary fw-semibold">Select Structural Elements to Clone</label>
                        <div class="d-flex flex-wrap gap-4 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="copy_pipeline_stages" id="copyPipeline" value="1" {{ old('copy_pipeline_stages', '1') ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="copyPipeline">
                                    CRM Pipeline Stages (13 Stages & SLAs)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="copy_custom_roles" id="copyRoles" value="1" {{ old('copy_custom_roles', '1') ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="copyRoles">
                                    Custom Roles & Permission Templates
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="copy_commission_rules" id="copyCommissions" value="1" {{ old('copy_commission_rules', '1') ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="copyCommissions">
                                    Configurable Commission Rules
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="copy_workspace_settings" id="copySettings" value="1" {{ old('copy_workspace_settings', '1') ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="copySettings">
                                    Workspace Settings & Preferences
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STRICT ASSURANCE BOX -->
                <div class="assurance-box mt-3">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-shield-halved text-success fs-5 mt-1"></i>
                        <div>
                            <div class="fw-bold text-success small text-uppercase">Strict Tenant Isolation & Confidentiality Guarantee</div>
                            <div class="small text-secondary" style="font-size: 0.8rem;">
                                Cloning copies <strong>strictly operational schemas</strong>. Customer records, leads, deals, private property listings, payroll records, financials, and staff accounts from the source agency are <strong>strictly excluded and never copied</strong>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. AGENCY BUSINESS PROFILE -->
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-building text-info me-2"></i>Agency Details</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Agency Public Trading Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Apex Luxury Properties DHA" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Legal Registered Business Name</label>
                    <input type="text" name="legal_business_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Apex Real Estate Pvt Ltd" value="{{ old('legal_business_name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Business Registration / NTN</label>
                    <input type="text" name="business_registration_number" class="form-control bg-dark border-secondary text-white" placeholder="e.g. NTN-9847123-4" value="{{ old('business_registration_number') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Primary City <span class="text-danger">*</span></label>
                    <input type="text" name="city" class="form-control bg-dark border-secondary text-white" value="{{ old('city', 'Lahore') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Office Address</label>
                    <input type="text" name="address" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Phase 5 Commercial, DHA Lahore" value="{{ old('address') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Official Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control bg-dark border-secondary text-white" placeholder="info@agency.com" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 1234567" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">WhatsApp Number</label>
                    <input type="text" name="whatsapp" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 1234567" value="{{ old('whatsapp') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Website URL</label>
                    <input type="url" name="website" class="form-control bg-dark border-secondary text-white" placeholder="https://agency.com" value="{{ old('website') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">SaaS Subscription Package <span class="text-danger">*</span></label>
                    <select name="package_id" class="form-select bg-dark border-secondary text-white" required>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ (old('package_id', 2) == $pkg->id) ? 'selected' : '' }}>
                                {{ $pkg->name }} — PKR {{ number_format($pkg->monthly_price) }}/mo ({{ $pkg->tier->value }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label small text-secondary fw-semibold">Agency Description</label>
                    <textarea name="description" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="Brief description of the agency and its areas of specialization...">{{ old('description') }}</textarea>
                </div>
            </div>

            <!-- 3. AGENCY OWNER & ADMINISTRATOR (SEPARATE CREDENTIALS) -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-user-tie text-warning me-2"></i>Agency Separate Login Credentials</h5>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle small">Dedicated Workspace Access</span>
            </div>
            <div class="alert bg-dark border-secondary text-secondary small py-2 px-3 mb-3">
                <i class="fa-solid fa-info-circle text-info me-1"></i>
                <strong>Independent Access:</strong> The agency owner and team will use this <strong>Login Email (Username)</strong> and <strong>Password</strong> to sign in at <code>/login</code> and open their dedicated company copy. They will operate entirely in their own workspace without cross-agency access.
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Owner Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="owner_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Mian Tariq Mahmood" value="{{ old('owner_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Login Username (Official Email) <span class="text-danger">*</span></label>
                    <input type="email" name="owner_email" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="owner@agency.com" value="{{ old('owner_email') }}" required>
                    <div class="form-text text-secondary small">This email will be the agency's primary login username.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Owner Mobile / Phone</label>
                    <input type="text" name="owner_phone" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 7654321" value="{{ old('owner_phone') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Initial Workspace Password</label>
                    <div class="input-group">
                        <input type="text" id="ownerPasswordInput" name="owner_password" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="Default: password" value="{{ old('owner_password') }}">
                        <button type="button" class="btn btn-outline-info" onclick="generateOwnerPassword()">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate
                        </button>
                    </div>
                    <div class="form-text text-secondary small">Leave blank to use default 'password' or click Generate to create a custom password.</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top border-secondary">
                <a href="/admin/agencies" class="btn btn-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-5 fw-bold">
                    <i class="fa-solid fa-circle-check me-2"></i> Provision Agency Workspace
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function generateOwnerPassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
            let pass = '';
            for (let i = 0; i < 10; i++) {
                pass += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('ownerPasswordInput').value = pass;
        }
    </script>
</body>
</html>

