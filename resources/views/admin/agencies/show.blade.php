<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $agency->name }} ({{ $agency->agency_code ?? ('PC-00' . $agency->id) }}) — Super Admin Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .table-dark { background: #1e293b; color: #cbd5e1; }
        .table-dark th { border-color: #334155; color: #94a3b8; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .table-dark td { border-color: #27354a; }
        .badge-subtle-primary { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge-subtle-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .badge-subtle-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-subtle-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary py-3 sticky-top" style="background: #080d1a;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-extrabold fs-4 text-white" href="/admin">
                <i class="fa-solid fa-crown text-warning me-2"></i>PROPERTY CRUISE <span class="badge bg-danger ms-2 fs-7">SUPER ADMIN</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="/admin/agencies/{{ $agency->id }}/workspace-access" class="btn btn-outline-info btn-sm rounded-pill px-3 fw-bold">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Agency Workspace
                </a>
                <a href="/admin/agencies" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Agencies
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('agency_created_credentials'))
            <div class="alert border-0 text-white py-3 px-4 mb-4 rounded-3 shadow" style="background: linear-gradient(135deg, #1e3a8a, #065f46);" role="alert">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold fs-5 mb-1"><i class="fa-solid fa-key text-warning me-2"></i>Agency Separate Workspace Credentials Created</div>
                        <div class="small text-white-50 mb-2">The agency owner can log in at <code>/login</code> with these separate credentials to access their independent company copy.</div>
                        <div class="d-flex flex-wrap gap-4 mt-2">
                            <div><span class="text-white-50 small">Agency Code:</span> <strong class="text-info">{{ session('agency_created_credentials')['agency_code'] }}</strong></div>
                            <div><span class="text-white-50 small">Login Email (Username):</span> <strong class="text-warning">{{ session('agency_created_credentials')['username'] }}</strong></div>
                            <div><span class="text-white-50 small">Login Password:</span> <strong class="text-white bg-dark px-2 py-1 rounded font-monospace">{{ session('agency_created_credentials')['password'] }}</strong></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        <!-- AGENCY PROFILE HEADER -->
        <div class="admin-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white fs-3 shadow" style="width: 64px; height: 64px; background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                        {{ substr($agency->name, 0, 2) }}
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h3 class="fw-bold text-white mb-0">{{ $agency->name }}</h3>
                            <code class="text-info fw-bold fs-6">{{ $agency->agency_code ?? ('PC-00' . $agency->id) }}</code>
                            @if($agency->is_verified)
                                <span class="badge badge-subtle-primary"><i class="fa-solid fa-certificate me-1"></i> Verified Agency</span>
                            @endif
                            @if($agency->is_active && $agency->status === 'active')
                                <span class="badge badge-subtle-success">Active</span>
                            @else
                                <span class="badge badge-subtle-danger">Suspended</span>
                            @endif
                        </div>
                        <div class="text-secondary small mt-1">
                            <span><i class="fa-solid fa-globe me-1"></i> <code>{{ $agency->slug }}.propertcruise.test</code></span> •
                            <span class="ms-2"><i class="fa-solid fa-location-dot me-1"></i> {{ $agency->city ?? 'Lahore' }}</span> •
                            <span class="ms-2"><i class="fa-solid fa-calendar me-1"></i> Registered {{ $agency->created_at?->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <a href="/admin/agencies/{{ $agency->id }}/workspace-access" class="btn btn-primary px-3 fw-bold">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Agency Workspace
                    </a>
                    <a href="/admin/agencies/create?clone_source_id={{ $agency->id }}" class="btn btn-outline-warning px-3">
                        <i class="fa-solid fa-copy me-1"></i> Clone Agency
                    </a>
                    <a href="/admin/agencies/{{ $agency->id }}/edit" class="btn btn-outline-secondary px-3">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 SUMMARY COUNTERS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="admin-card text-center py-3">
                    <div class="text-secondary small fw-semibold">TOTAL PROPERTIES</div>
                    <div class="fs-2 fw-bold text-white mt-1">{{ $propertiesCount }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card text-center py-3">
                    <div class="text-secondary small fw-semibold">AGENCY STAFF</div>
                    <div class="fs-2 fw-bold text-info mt-1">{{ $agency->users->count() }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card text-center py-3">
                    <div class="text-secondary small fw-semibold">LEADS RECEIVED</div>
                    <div class="fs-2 fw-bold text-warning mt-1">{{ $leadsSummary['total'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card text-center py-3">
                    <div class="text-secondary small fw-semibold">DEALS CLOSED (WON)</div>
                    <div class="fs-2 fw-bold text-success mt-1">{{ $leadsSummary['closed_won'] }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- LEFT COLUMN: OWNER & SUBSCRIPTION -->
            <div class="col-lg-4">
                <!-- OWNER DETAILS -->
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-user-tie text-warning me-2"></i>Agency Owner & Credentials</h5>
                        @if($agency->owner)
                            <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                                <i class="fa-solid fa-key me-1"></i> Reset Password
                            </button>
                        @endif
                    </div>

                    @if($agency->owner)
                        <div class="mb-2">
                            <div class="text-secondary small">Full Name</div>
                            <div class="fw-bold text-white">{{ $agency->owner->name }}</div>
                        </div>
                        <div class="mb-2">
                            <div class="text-secondary small">Login Username (Email)</div>
                            <div class="text-warning fw-bold font-monospace">{{ $agency->owner->email }}</div>
                        </div>
                        <div class="mb-2">
                            <div class="text-secondary small">Phone Number</div>
                            <div class="text-white">{{ $agency->owner->phone ?? 'Not specified' }}</div>
                        </div>
                        <div class="mb-3">
                            <div class="text-secondary small">Designation / Role</div>
                            <span class="badge bg-warning text-dark">{{ $agency->owner->designation ?? 'Company Owner' }}</span>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                                <i class="fa-solid fa-shield-halved me-1"></i> Change / Reset Login Password
                            </button>
                            <a href="/admin/users/{{ $agency->owner->id }}" class="btn btn-outline-light btn-sm">
                                <i class="fa-solid fa-user me-1"></i> View User Account Profile
                            </a>
                        </div>
                    @else
                        <div class="text-secondary small mb-3">No owner explicitly assigned yet.</div>
                        <button type="button" class="btn btn-warning btn-sm w-100" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                            <i class="fa-solid fa-user-plus me-1"></i> Create Owner & Set Password
                        </button>
                    @endif
                </div>

                <!-- SUBSCRIPTION & PLAN -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-receipt text-primary me-2"></i>SaaS Subscription</h5>
                    <div class="mb-2">
                        <div class="text-secondary small">Current Plan</div>
                        <div class="fw-bold text-white fs-5">{{ $agency->activeSubscription?->package?->name ?? 'Premium Agency Plan' }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Monthly Price</div>
                        <div class="text-success fw-bold">PKR {{ number_format($agency->activeSubscription?->amount ?? 35000) }} / month</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-secondary small">Status</div>
                        <span class="badge bg-success-subtle text-success text-uppercase">{{ $agency->activeSubscription?->status?->value ?? 'ACTIVE' }}</span>
                    </div>
                </div>

                <!-- OPERATIONAL DETAILS -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-briefcase text-info me-2"></i>Business Information</h5>
                    <div class="mb-2">
                        <div class="text-secondary small">Legal Name</div>
                        <div class="text-white">{{ $agency->legal_business_name ?? $agency->name }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Registration / NTN</div>
                        <div class="text-white">{{ $agency->business_registration_number ?? 'Not provided' }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Office Address</div>
                        <div class="text-white">{{ $agency->address ?? 'Lahore, Pakistan' }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Phone & WhatsApp</div>
                        <div class="text-white">{{ $agency->phone }} / {{ $agency->whatsapp ?? $agency->phone }}</div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: STAFF & PIPELINE STAGES -->
            <div class="col-lg-8">
                <!-- AGENCY STAFF LIST -->
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-users text-primary me-2"></i>Agency Staff & Agents ({{ $agency->users->count() }})</h5>
                        <a href="/admin/users?company_id={{ $agency->id }}" class="btn btn-outline-light btn-sm">Manage Staff</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Designation</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($agency->users as $user)
                                    <tr>
                                        <td class="fw-bold text-white">{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->designation ?? 'Agent' }}</td>
                                        <td>
                                            @foreach($user->roles as $role)
                                                <span class="badge bg-secondary">{{ $role->name }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @if($user->is_active)
                                                <span class="badge badge-subtle-success">Active</span>
                                            @else
                                                <span class="badge badge-subtle-danger">Suspended</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-secondary">No staff members created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CRM PIPELINE STAGES (13 STAGES) -->
                <div class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-diagram-project text-warning me-2"></i>CRM Pipeline Stages ({{ $agency->pipelineStages->count() }})</h5>
                        <span class="badge bg-secondary">Configured Workflow</span>
                    </div>

                    <div class="row g-2">
                        @forelse($agency->pipelineStages->sortBy('order_index') as $stage)
                            <div class="col-md-4">
                                <div class="p-2 rounded-2 border border-secondary d-flex align-items-center gap-2" style="background: rgba(255,255,255,0.02);">
                                    <div class="rounded-circle" style="width: 12px; height: 12px; background: {{ $stage->color ?? '#3b82f6' }};"></div>
                                    <div class="small fw-semibold text-white">{{ $stage->name }}</div>
                                    @if($stage->is_won)
                                        <span class="badge bg-success ms-auto" style="font-size: 0.65rem;">WON</span>
                                    @elseif($stage->is_lost)
                                        <span class="badge bg-danger ms-auto" style="font-size: 0.65rem;">LOST</span>
                                    @elseif($stage->sla_hours)
                                        <span class="badge bg-dark border border-secondary text-secondary ms-auto" style="font-size: 0.65rem;">{{ $stage->sla_hours }}h SLA</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-secondary py-2">Standard 13 stages will be initialized automatically.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RESET PASSWORD MODAL -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-white border-secondary" style="background: #1e293b;">
                <form method="POST" action="/admin/agencies/{{ $agency->id }}/reset-password">
                    @csrf
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-key text-warning me-2"></i>Reset Agency Login Password</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-secondary small">
                            Update the credentials for <strong>{{ $agency->name }}</strong>. The owner will use their username <code>{{ $agency->owner?->email ?? $agency->email }}</code> and this new password to access their workspace.
                        </p>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-semibold">Login Username / Email</label>
                            <input type="text" class="form-control bg-dark border-secondary text-white-50" value="{{ $agency->owner?->email ?? $agency->email }}" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-semibold">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="newPasswordInput" name="password" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="Enter at least 6 characters" minlength="6" required>
                                <button type="button" class="btn btn-outline-info" onclick="generateSecurePassword()">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate
                                </button>
                            </div>
                            <div class="form-text text-secondary small">Click 'Generate' to create a strong temporary password.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning fw-bold text-dark">
                            <i class="fa-solid fa-check me-1"></i> Save & Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function generateSecurePassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
            let pass = '';
            for (let i = 0; i < 10; i++) {
                pass += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('newPasswordInput').value = pass;
        }
    </script>
</body>
</html>

