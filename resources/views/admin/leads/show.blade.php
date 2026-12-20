<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead {{ $lead->lead_code }} — Property Cruise Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b1120; color: #f8fafc; }
        .admin-card { background: #1e293b; border-radius: 16px; border: 1px solid #334155; padding: 24px; }
        .timeline-item { position: relative; padding-left: 28px; border-left: 2px solid #334155; margin-bottom: 20px; }
        .timeline-point { position: absolute; left: -7px; top: 0; width: 12px; height: 12px; border-radius: 50%; background: #38bdf8; }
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
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/leads" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Leads
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-4" style="max-width: 1280px;">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 bg-success text-white py-3 mb-4 rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- LEAD HEADER -->
        <div class="admin-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white fs-4 shadow" style="width: 58px; height: 58px; background: linear-gradient(135deg, #d97706, #b45309);">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h3 class="fw-bold text-white mb-0">{{ $lead->customer_name }}</h3>
                            <code class="text-warning fw-bold fs-5">{{ $lead->lead_code }}</code>
                            <span class="badge bg-dark border border-secondary text-capitalize">{{ str_replace('_', ' ', $lead->status?->value ?? (string)$lead->status) }}</span>
                            <span class="badge badge-subtle-primary text-uppercase">{{ $lead->priority }}</span>
                        </div>
                        <div class="text-secondary small mt-1">
                            <span><i class="fa-solid fa-phone me-1"></i> {{ $lead->phone }}</span> •
                            @if($lead->whatsapp)
                                <span class="text-success ms-2"><i class="fa-brands fa-whatsapp me-1"></i> {{ $lead->whatsapp }}</span> •
                            @endif
                            <span class="ms-2"><i class="fa-solid fa-calendar me-1"></i> Received {{ $lead->created_at?->format('M d, Y H:i') }}</span> •
                            <span class="ms-2"><i class="fa-solid fa-bullhorn me-1"></i> Source: {{ $lead->source }}</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-warning fw-bold text-dark px-3" data-bs-toggle="modal" data-bs-target="#transferModal">
                        <i class="fa-solid fa-share me-1"></i> Reassign / Transfer Agency
                    </button>
                    @if($lead->company_id)
                        <form method="POST" action="/admin/leads/{{ $lead->id }}/unassign" class="d-inline" onsubmit="return confirm('Unassign lead back to the unassigned global pool?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger px-3">
                                <i class="fa-solid fa-arrow-rotate-left me-1"></i> Unassign Lead
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- LEFT COLUMN: REQUIREMENT & ASSIGNMENT -->
            <div class="col-lg-5">
                <!-- CURRENT AGENCY ASSIGNMENT -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-building text-primary me-2"></i>Current Assignment Details</h5>
                    <div class="mb-3">
                        <div class="text-secondary small">Assigned Agency</div>
                        @if($lead->company)
                            <div class="fw-bold text-primary fs-5">
                                <a href="/admin/agencies/{{ $lead->company->id }}" class="text-primary text-decoration-none">
                                    {{ $lead->company->name }}
                                </a>
                            </div>
                            <div class="small text-secondary">
                                <code>{{ $lead->company->agency_code ?? ('PC-00' . $lead->company->id) }}</code> • {{ $lead->company->city }}
                            </div>
                        @else
                            <div class="badge badge-subtle-warning fs-6"><i class="fa-solid fa-inbox me-1"></i> Unassigned Global Pool</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <div class="text-secondary small">Assigned Internal Agent (Level 2)</div>
                        <div class="text-white fw-semibold">{{ $lead->assignedAgent?->name ?? 'None / Unassigned to specific agent' }}</div>
                        @if($lead->assignedAgent)
                            <div class="small text-secondary">{{ $lead->assignedAgent->email }} • {{ $lead->assignedAgent->phone }}</div>
                        @endif
                    </div>

                    <div class="mb-2">
                        <div class="text-secondary small">Assigned By</div>
                        <div class="text-white">{{ $lead->assignedBy?->name ?? 'Platform Super Admin' }}</div>
                    </div>

                    <div class="mb-2">
                        <div class="text-secondary small">Assignment Date</div>
                        <div class="text-white">{{ $lead->assigned_at ? $lead->assigned_at->format('M d, Y H:i') : 'Pending' }}</div>
                    </div>
                </div>

                <!-- PROPERTY REQUIREMENTS -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-house text-info me-2"></i>Client Requirements & Budget</h5>
                    <div class="mb-2">
                        <div class="text-secondary small">Inquiry Purpose</div>
                        <div class="fw-bold text-white text-capitalize">{{ str_replace('_', ' ', $lead->purpose ?? 'For Sale') }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Preferred Society / Location</div>
                        <div class="fw-bold text-white">{{ $lead->preferred_society ?? 'Any Area' }} ({{ $lead->preferred_city ?? 'Lahore' }})</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-secondary small">Property Category & Size</div>
                        <div class="text-white">{{ $lead->preferred_property_type ?? 'Residential' }} • {{ $lead->preferred_size ?? 'Flexible' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-secondary small">Budget Range</div>
                        <div class="fs-4 fw-bold text-success">PKR {{ number_format($lead->budget ?? $lead->budget_max ?? 0) }}</div>
                    </div>
                    @if($lead->notes)
                        <div class="p-3 rounded-2 border border-secondary" style="background: rgba(255,255,255,0.02);">
                            <div class="text-secondary small fw-bold mb-1">Specific Client Instructions:</div>
                            <div class="text-white small">{{ $lead->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- RIGHT COLUMN: ASSIGNMENT HISTORY TIMELINE & ACTIVITIES -->
            <div class="col-lg-7">
                <!-- ASSIGNMENT HISTORY AUDIT TRAIL -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>Lead Assignment & Routing History</h5>
                    <p class="small text-secondary mb-4">Permanent immutable audit log of all routing, agency transfers, and agent assignments.</p>

                    @forelse($lead->assignmentHistories as $history)
                        <div class="timeline-item">
                            <div class="timeline-point"></div>
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div class="fw-bold text-white small">
                                    @if($history->assignment_type === 'unassign')
                                        <span class="text-danger"><i class="fa-solid fa-rotate-left me-1"></i> Unassigned</span> back to Global Pool
                                    @elseif($history->from_company_id && $history->to_company_id)
                                        <span class="text-warning"><i class="fa-solid fa-arrow-right-arrow-left me-1"></i> Transferred</span> from
                                        <strong>{{ $history->fromCompany?->name ?? 'Agency #' . $history->from_company_id }}</strong> to
                                        <strong>{{ $history->toCompany?->name }}</strong>
                                    @elseif($history->to_company_id)
                                        <span class="text-success"><i class="fa-solid fa-share me-1"></i> Assigned</span> to
                                        <strong>{{ $history->toCompany?->name }}</strong>
                                    @elseif($history->assignment_type === 'level2')
                                        <span class="text-info"><i class="fa-solid fa-user-check me-1"></i> Delegated</span> to agent
                                        <strong>{{ $history->toUser?->name }}</strong>
                                    @endif
                                </div>
                                <span class="text-secondary small" style="font-size: 0.75rem;">{{ $history->created_at->format('M d, Y H:i') }}</span>
                            </div>

                            @if($history->toUser)
                                <div class="small text-secondary">
                                    Assigned Agent: <strong class="text-white">{{ $history->toUser->name }}</strong>
                                </div>
                            @endif

                            @if($history->notes)
                                <div class="small text-light mt-1 fst-italic">
                                    "{{ $history->notes }}"
                                </div>
                            @endif

                            <div class="small text-secondary mt-1" style="font-size: 0.75rem;">
                                Performed by: {{ $history->assignedBy?->name ?? 'System' }}
                            </div>
                        </div>
                    @empty
                        <div class="text-secondary py-3 text-center">No previous assignment changes recorded.</div>
                    @endforelse
                </div>

                <!-- LEAD ACTIVITIES LOG -->
                <div class="admin-card mb-4">
                    <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-list-check text-info me-2"></i>CRM Activity Log</h5>
                    @forelse($lead->activities as $act)
                        <div class="p-2 mb-2 rounded border border-secondary" style="background: rgba(255,255,255,0.02);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-white small text-capitalize">{{ str_replace('_', ' ', $act->type) }}</span>
                                <span class="text-secondary small" style="font-size: 0.75rem;">{{ $act->created_at->format('M d, H:i') }}</span>
                            </div>
                            <div class="text-white-50 small mt-1">{{ $act->notes }}</div>
                            <div class="text-secondary small mt-1" style="font-size: 0.7rem;">Logged by: {{ $act->user?->name ?? 'System' }}</div>
                        </div>
                    @empty
                        <div class="text-secondary py-3 text-center">No CRM activities recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- REASSIGN / TRANSFER MODAL -->
    <div class="modal fade" id="transferModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content text-white border-secondary" style="background: #1e293b;">
                <form method="POST" action="/admin/leads/{{ $lead->id }}/transfer">
                    @csrf
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-share text-warning me-2"></i> Transfer Lead {{ $lead->lead_code }}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-start">
                        <p class="small text-secondary mb-3">
                            Transfer lead for <strong>{{ $lead->customer_name }}</strong> to a different agency.
                        </p>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-semibold">New Target Agency <span class="text-danger">*</span></label>
                            <select name="new_company_id" class="form-select bg-dark border-secondary text-white" required>
                                <option value="">-- Select Destination Agency --</option>
                                @foreach($companies as $comp)
                                    <option value="{{ $comp->id }}" {{ $lead->company_id == $comp->id ? 'disabled' : '' }}>
                                        {{ $comp->name }} ({{ $comp->agency_code ?? ('PC-00' . $comp->id) }}) — {{ $comp->city }}
                                        {{ $lead->company_id == $comp->id ? '(Current Agency)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-semibold">Reason for Transfer <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control bg-dark border-secondary text-white" rows="2" placeholder="e.g. Lead requested property in Bahria Town, previous agency specializes in DHA..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-bold text-dark">Confirm Transfer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

