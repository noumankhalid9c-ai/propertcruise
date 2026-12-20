<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Global Lead Manually — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 28px; }
        .duplicate-box { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; border-radius: 12px; padding: 16px; display: none; }
        .assignment-box { background: rgba(59, 130, 246, 0.05); border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 12px; padding: 20px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/leads" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Leads
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-white mb-1"><i class="fa-solid fa-user-plus text-warning me-2"></i>Manual Lead Intake</h3>
                <div class="text-secondary small">Directly enter customer inquiries from phone calls, social media ads, campaigns, or referrals</div>
            </div>
            <a href="/admin/leads" class="btn btn-outline-secondary btn-sm">Cancel</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger border-0 bg-danger text-white py-3 mb-4 rounded-3">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i> Errors encountered:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- DUPLICATE WARNING ALERT (AJAX DRIVEN) -->
        <div id="duplicateAlert" class="duplicate-box mb-4">
            <div class="d-flex align-items-start gap-2">
                <i class="fa-solid fa-triangle-exclamation text-danger fs-4 mt-1"></i>
                <div class="w-100">
                    <div class="fw-bold text-danger">Potential Duplicate Lead Detected</div>
                    <div class="small text-white-50" id="duplicateDetails">
                        One or more existing leads match this phone number or email address.
                    </div>
                    <div class="mt-2" id="duplicateList"></div>
                </div>
            </div>
        </div>

        <form method="POST" action="/admin/leads" class="admin-card">
            @csrf

            <!-- 1. CUSTOMER IDENTITY -->
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-address-card text-primary me-2"></i>Customer Information</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Customer Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="customer_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Ch. Mohammad Aslam" value="{{ old('customer_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Primary Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" id="phoneInput" name="phone" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 1234567" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">WhatsApp Number</label>
                    <input type="text" name="whatsapp" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 1234567 (If different)" value="{{ old('whatsapp') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Email Address</label>
                    <input type="email" id="emailInput" name="email" class="form-control bg-dark border-secondary text-white" placeholder="client@example.com" value="{{ old('email') }}">
                </div>
            </div>

            <!-- 2. PROPERTY REQUIREMENT -->
            <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-house-chimney text-info me-2"></i>Property Requirement & Budget</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small text-secondary fw-semibold">Inquiry Purpose <span class="text-danger">*</span></label>
                    <select name="purpose" class="form-select bg-dark border-secondary text-white" required>
                        <option value="for_sale" {{ old('purpose') === 'for_sale' ? 'selected' : '' }}>Buy / Purchase</option>
                        <option value="for_rent" {{ old('purpose') === 'for_rent' ? 'selected' : '' }}>Rent / Lease</option>
                        <option value="investment" {{ old('purpose') === 'investment' ? 'selected' : '' }}>High-Yield Investment</option>
                        <option value="wanted" {{ old('purpose') === 'wanted' ? 'selected' : '' }}>Client Wanted / Urgent</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-secondary fw-semibold">Target City <span class="text-danger">*</span></label>
                    <input type="text" name="preferred_city" class="form-control bg-dark border-secondary text-white" value="{{ old('preferred_city', 'Lahore') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-secondary fw-semibold">Preferred Housing Society</label>
                    <input type="text" name="preferred_society" class="form-control bg-dark border-secondary text-white" placeholder="e.g. DHA Phase 6, Bahria Town..." value="{{ old('preferred_society') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-secondary fw-semibold">Property Category</label>
                    <select name="preferred_property_type" class="form-select bg-dark border-secondary text-white">
                        <option value="Residential Plot" {{ old('preferred_property_type') === 'Residential Plot' ? 'selected' : '' }}>Residential Plot</option>
                        <option value="Commercial Plot" {{ old('preferred_property_type') === 'Commercial Plot' ? 'selected' : '' }}>Commercial Plot</option>
                        <option value="House / Villa" {{ old('preferred_property_type') === 'House / Villa' ? 'selected' : '' }}>House / Villa</option>
                        <option value="Apartment / Flat" {{ old('preferred_property_type') === 'Apartment / Flat' ? 'selected' : '' }}>Apartment / Flat</option>
                        <option value="Commercial Building" {{ old('preferred_property_type') === 'Commercial Building' ? 'selected' : '' }}>Commercial Building</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Plot / Unit Size</label>
                    <input type="text" name="preferred_size" class="form-control bg-dark border-secondary text-white" placeholder="e.g. 1 Kanal, 10 Marla, 5 Marla" value="{{ old('preferred_size') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Approx. Budget (PKR)</label>
                    <input type="number" step="10000" name="budget" class="form-control bg-dark border-secondary text-white" placeholder="e.g. 35000000" value="{{ old('budget') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-secondary fw-semibold">Priority Level <span class="text-danger">*</span></label>
                    <select name="priority" class="form-select bg-dark border-secondary text-white" required>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent (Immediate Buyer)</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High Priority</option>
                        <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-secondary fw-semibold">Acquisition Source <span class="text-danger">*</span></label>
                    <select name="source" class="form-select bg-dark border-secondary text-white" required>
                        <option value="super_admin_manual" {{ old('source') === 'super_admin_manual' ? 'selected' : '' }}>Direct Super Admin Intake</option>
                        <option value="phone_inquiry" {{ old('source') === 'phone_inquiry' ? 'selected' : '' }}>Phone / Helpline Call</option>
                        <option value="facebook_ads" {{ old('source') === 'facebook_ads' ? 'selected' : '' }}>Facebook / Instagram Campaign</option>
                        <option value="google_ads" {{ old('source') === 'google_ads' ? 'selected' : '' }}>Google Search Ads</option>
                        <option value="referral" {{ old('source') === 'referral' ? 'selected' : '' }}>Partner / VIP Referral</option>
                        <option value="walk_in" {{ old('source') === 'walk_in' ? 'selected' : '' }}>Walk-in Client</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label small text-secondary fw-semibold">Special Client Requirements & Notes</label>
                    <textarea name="notes" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="Specific client requirements, preferred facing, corner plot, timeline for purchase...">{{ old('notes') }}</textarea>
                </div>
            </div>

            <!-- 3. AGENCY DISTRIBUTION / ASSIGNMENT (TWO-LEVEL SELECTION) -->
            <div class="assignment-box mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-primary mb-0"><i class="fa-solid fa-share-nodes me-2"></i>Agency Lead Assignment (Level 1 Distribution)</h5>
                    <span class="badge bg-primary">Instant Routing</span>
                </div>
                <p class="small text-secondary mb-3">
                    Assign this lead immediately to a licensed agency workspace, or leave blank to place it in the Unassigned Global Pool.
                </p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small text-secondary fw-semibold">Assign to Licensed Agency</label>
                        <select name="company_id" id="agencySelect" class="form-select bg-dark border-secondary text-white">
                            <option value="">-- Leave in Unassigned Global Pool --</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>
                                    {{ $company->name }} ({{ $company->agency_code ?? ('PC-00' . $company->id) }}) — {{ $company->city }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-secondary fw-semibold">Assign Directly to Agency Agent (Level 2)</label>
                        <select name="assigned_user_id" id="agentSelect" class="form-select bg-dark border-secondary text-white">
                            <option value="">-- Route to Agency Owner / Pool --</option>
                            @foreach($companies as $company)
                                @foreach($company->users as $user)
                                    <option value="{{ $user->id }}" data-company-id="{{ $company->id }}" class="agent-option" style="display: none;" {{ old('assigned_user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->designation ?? 'Agent' }})
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top border-secondary">
                <a href="/admin/leads" class="btn btn-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-warning px-5 fw-bold text-dark">
                    <i class="fa-solid fa-circle-check me-2"></i> Record & Distribute Lead
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dynamic Agency -> Agent filter
        const agencySelect = document.getElementById('agencySelect');
        const agentSelect = document.getElementById('agentSelect');
        const agentOptions = document.querySelectorAll('.agent-option');

        function filterAgents() {
            const selectedCompanyId = agencySelect.value;
            agentOptions.forEach(opt => {
                if (opt.getAttribute('data-company-id') === selectedCompanyId) {
                    opt.style.display = 'block';
                } else {
                    opt.style.display = 'none';
                }
            });
            if (!selectedCompanyId) {
                agentSelect.value = '';
            }
        }

        agencySelect.addEventListener('change', filterAgents);
        filterAgents();

        // Real-Time Duplicate Check
        const phoneInput = document.getElementById('phoneInput');
        const emailInput = document.getElementById('emailInput');
        const duplicateAlert = document.getElementById('duplicateAlert');
        const duplicateList = document.getElementById('duplicateList');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function checkDuplicates() {
            const phone = phoneInput.value.trim();
            const email = emailInput.value.trim();

            if (phone.length < 7 && email.length < 5) {
                duplicateAlert.style.display = 'none';
                return;
            }

            fetch('/admin/leads/check-duplicates', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ phone, email })
            })
            .then(res => res.json())
            .then(data => {
                if (data.has_duplicates) {
                    duplicateAlert.style.display = 'block';
                    duplicateList.innerHTML = '';
                    data.duplicates.forEach(d => {
                        duplicateList.innerHTML += `
                            <div class="p-2 mb-1 rounded bg-dark border border-danger-subtle small text-white d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><code>${d.lead_code}</code></strong> — ${d.customer_name} (${d.phone})
                                    <span class="text-secondary ms-2">• Agency: ${d.agency}</span>
                                </div>
                                <a href="/admin/leads/${d.id}" target="_blank" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.75rem;">
                                    View Existing Lead <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                </a>
                            </div>
                        `;
                    });
                } else {
                    duplicateAlert.style.display = 'none';
                }
            })
            .catch(err => console.error(err));
        }

        phoneInput.addEventListener('blur', checkDuplicates);
        emailInput.addEventListener('blur', checkDuplicates);
    </script>
</body>
</html>

