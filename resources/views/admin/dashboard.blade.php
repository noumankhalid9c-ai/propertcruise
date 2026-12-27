@extends('layouts.admin')

@section('title', 'Super Admin Platform Control Center')
@section('page_title', 'Super Admin Platform Command Center')
@section('page_subtitle', 'Comprehensive multi-tenant supervision, agency workspace cloning & global lead distribution')

@push('styles')
<style>
    .stat-card-link {
        display: block;
        text-decoration: none;
        color: inherit;
        height: 100%;
    }
    .stat-card-link .stat-card {
        height: 100%;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        cursor: pointer;
    }
    .stat-card-link:hover .stat-card {
        transform: translateY(-2px);
        border-color: rgba(59, 130, 246, 0.55);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35);
    }
</style>
@endpush

@section('content')
    <!-- TOP QUICK ACTIONS & LIVE CLOCK ROW -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div class="d-flex align-items-center gap-3 px-3 py-2 rounded-3 border border-secondary shadow-sm" style="background: rgba(19, 29, 49, 0.9);">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-regular fa-calendar-days text-primary fs-5"></i>
                <div>
                    <div class="text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px; color: #94a3b8;">Current Date</div>
                    <div id="liveDateDisplay" class="fw-bold text-white small">{{ now()->format('l, d M Y') }}</div>
                </div>
            </div>
            <div class="vr bg-secondary" style="height: 28px; opacity: 0.4;"></div>
            <div class="d-flex align-items-center gap-2">
                <i class="fa-regular fa-clock text-warning fs-5"></i>
                <div>
                    <div class="text-uppercase fw-bold d-flex align-items-center gap-1" style="font-size: 0.65rem; letter-spacing: 0.5px; color: #94a3b8;">
                        <span class="live-dot"></span>
                        Live Time
                    </div>
                    <div id="liveTimeDisplay" class="fw-bold text-warning font-monospace small">{{ now()->format('h:i:s A') }}</div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/admin/agencies/create" class="btn btn-outline-primary btn-sm px-3 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-copy me-1"></i> Clone Agency Workspace
            </a>
            <a href="/admin/leads/distribution" class="btn btn-outline-warning btn-sm px-3 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-diagram-project me-1"></i> Lead Distribution
            </a>
            <a href="/admin/reports/export-leads" class="btn btn-outline-light btn-sm px-3 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-download me-1"></i> Export Leads CSV
            </a>
        </div>
    </div>

    <!-- QUICK WORKSPACE ACCESS BAR FOR ALL AGENCIES -->
    <div class="admin-card mb-4 py-3" style="background: linear-gradient(135deg, #131d31, #1e293b); border: 1px solid #3b82f6;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-2 bg-primary bg-opacity-25 text-primary">
                    <i class="fa-solid fa-arrow-up-right-from-square fs-4"></i>
                </div>
                <div>
                    <div class="fw-bold text-white fs-6">Super Admin Workspace Access (All Agencies)</div>
                    <div class="small" style="color: #94a3b8;">Instantly open any agency's operational CRM workspace or switch between tenants with complete platform authority.</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select class="form-select form-select-sm bg-dark border-secondary text-white fw-bold" style="min-width: 280px;" onchange="if(this.value) window.location.href='/admin/agencies/' + this.value + '/workspace-access'">
                    <option value="">-- Choose Agency Workspace to Open --</option>
                    @foreach($companies as $comp)
                        <option value="{{ $comp->id }}">
                            🏢 {{ $comp->name }} ({{ $comp->agency_code ?? ('PC-00' . $comp->id) }}) — {{ $comp->city ?? 'Lahore' }}
                        </option>
                    @endforeach
                </select>
                <a href="/workspace" class="btn btn-primary btn-sm px-3 fw-bold">
                    <i class="fa-solid fa-desktop me-1"></i> Open Default Workspace
                </a>
            </div>
        </div>
    </div>

    <!-- 12 SUMMARY KPI CARDS -->
    <div class="mb-4">
        <div class="text-uppercase fw-bold small mb-3" style="color: #94a3b8; letter-spacing: 0.05em;">
            <i class="fa-solid fa-chart-pie me-1 text-primary"></i> Platform Core Performance Metrics (12 KPI Counters)
        </div>
        <div class="row g-3">
            <!-- 1. Total Agencies -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.agencies.index') }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Total Agencies</div>
                        <div class="fs-3 fw-bold text-white mt-1">{{ number_format($stats['total_agencies']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-building text-primary me-1"></i> All Registered</div>
                    </div>
                </a>
            </div>

            <!-- 2. Active Agencies -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.agencies.index', ['status' => 'active']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Active Agencies</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ number_format($stats['active_agencies']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-circle-check text-success me-1"></i> Operational</div>
                    </div>
                </a>
            </div>

            <!-- 3. Suspended Agencies -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.agencies.index', ['status' => 'suspended']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Suspended Agencies</div>
                        <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($stats['suspended_agencies']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-ban text-danger me-1"></i> Access Restricted</div>
                    </div>
                </a>
            </div>

            <!-- 4. Total Agency Users -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.users.index') }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Total Agency Users</div>
                        <div class="fs-3 fw-bold text-info mt-1">{{ number_format($stats['total_agency_users']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-users text-info me-1"></i> Staff Members</div>
                    </div>
                </a>
            </div>

            <!-- 5. Total Leads -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index') }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Total Leads</div>
                        <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($stats['total_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-filter-circle-dollar text-warning me-1"></i> Platform-Wide</div>
                    </div>
                </a>
            </div>

            <!-- 6. Unassigned Leads -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index', ['company_id' => 'unassigned']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Unassigned Leads</div>
                        <div class="fs-3 fw-bold text-light mt-1">{{ number_format($stats['unassigned_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-inbox text-secondary me-1"></i> Global Pool</div>
                    </div>
                </a>
            </div>

            <!-- 7. Leads Assigned to Agencies -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index', ['assignment_status' => 'assigned']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Assigned to Agencies</div>
                        <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($stats['assigned_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-share-nodes text-primary me-1"></i> Distributed</div>
                    </div>
                </a>
            </div>

            <!-- 8. Leads in Progress -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index', ['status' => 'in_progress']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Leads in Progress</div>
                        <div class="fs-3 fw-bold text-info mt-1">{{ number_format($stats['in_progress_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-spinner text-info me-1"></i> Active Pipeline</div>
                    </div>
                </a>
            </div>

            <!-- 9. Converted Leads -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index', ['status' => 'converted']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Converted Leads</div>
                        <div class="fs-3 fw-bold text-success mt-1">{{ number_format($stats['converted_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-trophy text-success me-1"></i> Deals Closed</div>
                    </div>
                </a>
            </div>

            <!-- 10. Lost Leads -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.leads.index', ['status' => 'lost']) }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Lost Leads</div>
                        <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($stats['lost_leads']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-xmark text-danger me-1"></i> Unqualified/Lost</div>
                    </div>
                </a>
            </div>

            <!-- 11. Total Properties -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.moderation.index') }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Total Properties</div>
                        <div class="fs-3 fw-bold text-white mt-1">{{ number_format($stats['total_properties']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-hotel text-white me-1"></i> Listings Total</div>
                    </div>
                </a>
            </div>

            <!-- 12. Total Transactions -->
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('admin.reports.index') }}" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-label">Total Transactions</div>
                        <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($stats['total_transactions']) }}</div>
                        <div class="stat-sub"><i class="fa-solid fa-file-invoice-dollar text-warning me-1"></i> Deals Won</div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- REGISTERED AGENCIES OVERVIEW -->
        <div class="col-xl-7">
            <div class="admin-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-building text-primary me-2"></i>Agency Workspaces</h5>
                        <div class="small" style="color: #94a3b8;">Real estate agencies managed under Property Cruise</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="/admin/agencies" class="btn btn-outline-light btn-sm rounded-3">View All Agencies</a>
                        <a href="/admin/agencies/create" class="btn btn-primary btn-sm rounded-3 fw-bold">
                            <i class="fa-solid fa-plus me-1"></i> New Agency
                        </a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Agency ID</th>
                                <th>Agency Name</th>
                                <th>City</th>
                                <th>Owner</th>
                                <th>Staff</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($companies as $comp)
                                <tr>
                                    <td><code class="text-info fw-bold">{{ $comp->agency_code ?? ('PC-00' . $comp->id) }}</code></td>
                                    <td>
                                        <a href="/admin/agencies/{{ $comp->id }}" class="fw-bold text-white text-decoration-none">
                                            {{ $comp->name }}
                                        </a>
                                        <div class="small" style="font-size: 0.75rem; color: #94a3b8;">{{ $comp->slug }}.propertycruise.com</div>
                                    </td>
                                    <td>{{ $comp->city ?? 'Lahore' }}</td>
                                    <td>{{ $comp->owner?->name ?? 'Administrator' }}</td>
                                    <td><span class="badge bg-secondary">{{ $comp->users_count }} Staff</span></td>
                                    <td>
                                        @if($comp->is_active && $comp->status === 'active')
                                            <span class="badge badge-subtle-success">Active</span>
                                        @else
                                            <span class="badge badge-subtle-danger">Suspended</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="/admin/agencies/{{ $comp->id }}" class="btn btn-outline-light btn-sm" title="View Agency Details">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="/admin/agencies/{{ $comp->id }}/workspace-access" class="btn btn-outline-info btn-sm" title="Inspect Workspace">
                                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-secondary">No agencies registered yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- RECENT GLOBAL LEADS -->
        <div class="col-xl-5">
            <div class="admin-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-filter-circle-dollar text-warning me-2"></i>Recent Leads</h5>
                        <div class="small" style="color: #94a3b8;">Direct marketplace and manually entered leads</div>
                    </div>
                    <a href="/admin/leads" class="btn btn-outline-light btn-sm rounded-3">View All Leads</a>
                </div>

                @forelse($recentLeads as $lead)
                    <div class="p-3 mb-2 rounded-3 border border-secondary" style="background: rgba(255,255,255,0.02);">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <span class="fw-bold text-white">{{ $lead->customer_name }}</span>
                                <code class="text-info small ms-2">{{ $lead->lead_code }}</code>
                            </div>
                            <span class="badge {{ $lead->company ? 'badge-subtle-primary' : 'badge-subtle-warning' }}">
                                {{ $lead->company ? $lead->company->name : 'Unassigned Pool' }}
                            </span>
                        </div>
                        <div class="small mb-2" style="color: #94a3b8;">
                            <i class="fa-solid fa-phone me-1"></i> {{ $lead->phone }} •
                            <i class="fa-solid fa-location-dot ms-1 me-1"></i> {{ $lead->preferred_society ?? $lead->preferred_city ?? 'Lahore' }} •
                            PKR {{ number_format($lead->budget ?? $lead->budget_max ?? 0) }}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-dark border border-secondary text-capitalize">{{ str_replace('_', ' ', $lead->status?->value ?? (string)$lead->status) }}</span>
                            <a href="/admin/leads/{{ $lead->id }}" class="btn btn-outline-warning btn-sm py-0 px-2" style="font-size: 0.78rem;">
                                Manage Lead <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-secondary">
                        <i class="fa-solid fa-inbox fs-3 mb-2"></i>
                        <div>No leads entered yet. <a href="/admin/leads/create" class="text-warning">Enter a lead</a>.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function updateDashboardLiveClock() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
        const dateStr = now.toLocaleDateString(undefined, dateOptions);
        const timeStr = now.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

        const dateEl = document.getElementById('liveDateDisplay');
        const timeEl = document.getElementById('liveTimeDisplay');
        if (dateEl) dateEl.textContent = dateStr;
        if (timeEl) timeEl.textContent = timeStr;
    }
    setInterval(updateDashboardLiveClock, 1000);
    updateDashboardLiveClock();
</script>
@endpush
