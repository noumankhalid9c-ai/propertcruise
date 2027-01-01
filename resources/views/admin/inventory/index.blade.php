@extends('layouts.admin')

@section('title', 'Inventory Data Bank')
@section('page_title', 'Inventory Data Bank')

@push('styles')
<style>
    :root {
        --inv-bg: #07090e;
        --inv-surface: #0d1119;
        --inv-card: #121824;
        --inv-border: #1f293b;
        --inv-gold: #f59e0b;
        --inv-gold-bright: #fbbf24;
        --inv-gold-soft: rgba(245, 158, 11, 0.14);
        --inv-gold-border: rgba(245, 158, 11, 0.35);
    }

    .inv-wrapper {
        background: radial-gradient(circle at top right, rgba(245, 158, 11, 0.06), transparent 45%), var(--inv-bg);
        border: 1px solid var(--inv-border);
        border-radius: 18px;
        padding: 22px;
        color: #f1f5f9;
    }

    .inv-header-title {
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        background: linear-gradient(90deg, #ffffff 0%, #fde68a 60%, #f59e0b 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .inv-subtitle {
        color: #94a3b8;
        font-size: 0.88rem;
        max-width: 760px;
    }

    .btn-gold {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #090d16;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        padding: 9px 16px;
        transition: all 0.18s ease;
        box-shadow: 0 4px 16px rgba(245, 158, 11, 0.25);
    }
    .btn-gold:hover {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #090d16;
        transform: translateY(-1px);
    }

    .btn-dark-outline {
        background: #111827;
        color: #e2e8f0;
        border: 1px solid #2a364d;
        border-radius: 10px;
        padding: 9px 15px;
        font-weight: 600;
        transition: all 0.18s ease;
    }
    .btn-dark-outline:hover {
        border-color: var(--inv-gold);
        color: var(--inv-gold-bright);
        background: rgba(245, 158, 11, 0.08);
    }

    .inv-sync-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #0f1623;
        border: 1px solid #263248;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.78rem;
        color: #cbd5e1;
    }
    .inv-sync-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .inv-sync-dot.synced { background: #22c55e; box-shadow: 0 0 8px #22c55e; }
    .inv-sync-dot.syncing { background: #fbbf24; box-shadow: 0 0 8px #fbbf24; animation: pulseDot 1s infinite; }
    .inv-sync-dot.failed { background: #ef4444; box-shadow: 0 0 8px #ef4444; }
    .inv-sync-dot.idle { background: #64748b; }

    @keyframes pulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.45; transform: scale(1.25); }
    }

    .inv-kpi-card {
        background: linear-gradient(145deg, #101622 0%, #0b0f18 100%);
        border: 1px solid #1e293b;
        border-radius: 14px;
        padding: 14px 16px;
        transition: border-color 0.2s ease, transform 0.2s ease;
    }
    .inv-kpi-card:hover {
        border-color: var(--inv-gold-border);
        transform: translateY(-2px);
    }
    .inv-kpi-label {
        font-size: 0.73rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        font-weight: 700;
    }
    .inv-kpi-value {
        font-size: 1.45rem;
        font-weight: 800;
        color: #f8fafc;
        margin-top: 4px;
    }

    /* Search & Filter Bar */
    .inv-filter-box {
        background: var(--inv-surface);
        border: 1px solid var(--inv-border);
        border-radius: 16px;
        padding: 16px;
    }
    .inv-input, .inv-select {
        background-color: #090d14 !important;
        border: 1px solid #263248 !important;
        color: #f1f5f9 !important;
        border-radius: 10px !important;
        font-size: 0.84rem !important;
        padding: 9px 12px !important;
    }
    .inv-input:focus, .inv-select:focus {
        border-color: var(--inv-gold) !important;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15) !important;
    }
    .inv-input::placeholder { color: #64748b; }

    /* Bulk Action Toolbar */
    .inv-bulk-bar {
        display: none;
        background: linear-gradient(90deg, rgba(245, 158, 11, 0.16) 0%, rgba(17, 24, 39, 0.96) 100%);
        border: 1px solid var(--inv-gold-border);
        border-radius: 14px;
        padding: 12px 16px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        position: sticky;
        top: 68px;
        z-index: 25;
        backdrop-filter: blur(10px);
    }
    .inv-bulk-bar.active { display: flex; }

    /* Table Container with Sticky Header & Horizontal Scroll */
    .inv-table-shell {
        background: var(--inv-surface);
        border: 1px solid var(--inv-border);
        border-radius: 16px;
        overflow: hidden;
    }
    .inv-table-scroll {
        max-height: 58vh;
        min-height: 260px;
        overflow-x: auto;
        overflow-y: auto;
        position: relative;
    }
    .inv-table-scroll::-webkit-scrollbar { height: 9px; width: 9px; }
    .inv-table-scroll::-webkit-scrollbar-track { background: #090d14; }
    .inv-table-scroll::-webkit-scrollbar-thumb { background: #293548; border-radius: 999px; }
    .inv-table-scroll::-webkit-scrollbar-thumb:hover { background: var(--inv-gold); }

    .inv-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.83rem;
        margin-bottom: 0;
    }
    .inv-table thead th {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #0b101b !important;
        color: #fbbf24;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 13px 12px;
        border-bottom: 2px solid #293548;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
        white-space: nowrap;
        text-align: center;
    }
    .inv-table thead th a {
        color: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .inv-table thead th a:hover { color: #ffffff; }

    .inv-table tbody tr {
        background: #0d1119;
        transition: background-color 0.14s ease;
        cursor: pointer;
    }
    .inv-table tbody tr:nth-child(even) {
        background: #101622;
    }
    .inv-table tbody tr:hover {
        background: rgba(245, 158, 11, 0.09);
    }
    .inv-table tbody tr.selected-row {
        background: rgba(245, 158, 11, 0.14);
    }
    .inv-table tbody td {
        padding: 11px 12px;
        border-bottom: 1px solid #1b2436;
        color: #e2e8f0;
        white-space: nowrap;
        vertical-align: middle;
        text-align: center;
    }
    #starredEntriesSection th,
    #starredEntriesSection td {
        text-align: center;
        vertical-align: middle;
    }
    .inv-cell-remarks {
        max-width: 240px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .inv-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .status-Available { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.35); }
    .status-Reserved { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.38); }
    .status-Sold { background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.35); }
    .status-Hold { background: rgba(168, 85, 247, 0.16); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.35); }
    .status-PendingVerification { background: rgba(56, 189, 248, 0.16); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35); }
    .status-Inactive { background: rgba(100, 116, 139, 0.2); color: #94a3b8; border: 1px solid rgba(100, 116, 139, 0.35); }

    .inv-modal .modal-content {
        background: #0d121c;
        border: 1px solid #293548;
        border-radius: 16px;
        color: #f1f5f9;
    }
    .inv-modal .modal-header, .inv-modal .modal-footer {
        border-color: #1f293b;
    }

    .inv-checkbox {
        width: 17px;
        height: 17px;
        accent-color: #f59e0b;
        cursor: pointer;
    }

    .pagination .page-link {
        background: #0d1119;
        border-color: #25334d;
        color: #cbd5e1;
        font-size: 0.82rem;
    }
    .pagination .page-item.active .page-link {
        background: #f59e0b;
        border-color: #f59e0b;
        color: #090d16;
        font-weight: 700;
    }
</style>
@endpush

@section('content')
<div class="inv-wrapper">
    <!-- HEADER -->
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h1 class="inv-header-title mb-0">Inventory Data Bank</h1>
                <div class="inv-sync-pill" id="syncStatusPill">
                    <span class="inv-sync-dot {{ $syncState->sync_status }}" id="syncStatusDot"></span>
                    <span class="fw-semibold text-uppercase" id="syncStatusLabel">{{ ucfirst($syncState->sync_status) }}</span>
                    <span class="text-secondary">|</span>
                    <span id="lastSyncedText">
                        {{ $syncState->last_synced_at ? 'Last sync: ' . $syncState->last_synced_at->format('d M Y, h:i A') : 'Not synced yet' }}
                    </span>
                </div>
            </div>
            <p class="inv-subtitle mt-2 mb-0">
                Connected directly to the main property inventory sheet. Search, filter, manage inventory and convert available properties into global leads.
            </p>
            @if($syncState->last_sync_error)
                <div class="alert alert-danger py-2 px-3 mt-2 mb-0 small" id="syncErrorAlert">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    <strong>Sync Error:</strong> {{ $syncState->last_sync_error }}
                </div>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-dark-outline" id="btnSyncInventory" onclick="triggerManualSync()">
                <i class="fa-solid fa-rotate me-1" id="syncIcon"></i> Sync Inventory
            </button>

            <div class="dropdown">
                <button class="btn btn-dark-outline dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fa-solid fa-file-csv me-1 text-warning"></i> Export CSV
                </button>
                <ul class="dropdown-menu dropdown-menu-dark border-secondary">
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.inventory.export', array_merge(request()->query(), ['mode' => 'filtered'])) }}">
                            <i class="fa-solid fa-filter me-2 text-warning"></i> Export Filtered Inventory ({{ number_format($properties->total()) }})
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.inventory.export', ['mode' => 'all']) }}">
                            <i class="fa-solid fa-database me-2 text-info"></i> Export All Inventory ({{ number_format($stats['total']) }})
                        </a>
                    </li>
                </ul>
            </div>

            <button type="button" class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addPropertyModal">
                <i class="fa-solid fa-plus me-1"></i> Add Property
            </button>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">Total Inventory</div>
                <div class="inv-kpi-value" style="color: #fbbf24;">{{ number_format($stats['total']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">Available</div>
                <div class="inv-kpi-value text-success">{{ number_format($stats['available']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">Reserved</div>
                <div class="inv-kpi-value text-warning">{{ number_format($stats['reserved']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">Sold</div>
                <div class="inv-kpi-value text-danger">{{ number_format($stats['sold']) }}</div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">Converted to Global Leads</div>
                <div class="inv-kpi-value text-info">{{ number_format($stats['converted']) }}</div>
            </div>
        </div>
    </div>

    <!-- SEARCH & DYNAMIC FILTERS -->
    <form method="GET" action="{{ route('admin.inventory.index') }}" class="inv-filter-box mb-3" id="inventoryFilterForm">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label class="form-label small text-secondary fw-semibold mb-1">Global Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary text-warning" style="border-radius: 10px 0 0 10px;">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control inv-input"
                           style="border-radius: 0 10px 10px 0 !important;"
                           placeholder="Plot No, Block, Phase, Dealer, Estate, Demand, Size, Remarks...">
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Phase</label>
                <select name="phase" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Phases</option>
                    @foreach($filterOptions['phases'] as $opt)
                        <option value="{{ $opt }}" {{ request('phase') === (string)$opt ? 'selected' : '' }}>{{ preg_match('/^\d/', trim((string)$opt)) ? 'Phase ' . $opt : $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Block</label>
                <select name="block" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Blocks</option>
                    @foreach($filterOptions['blocks'] as $opt)
                        <option value="{{ $opt }}" {{ request('block') === (string)$opt ? 'selected' : '' }}>Block {{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Property Type</label>
                <select name="property_type" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    @foreach($filterOptions['property_types'] as $opt)
                        <option value="{{ $opt }}" {{ request('property_type') === (string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Size</label>
                <select name="size" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Sizes</option>
                    @foreach($filterOptions['sizes'] as $opt)
                        <option value="{{ $opt }}" {{ request('size') === (string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Status</label>
                <select name="status" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach($filterOptions['statuses'] as $opt)
                        <option value="{{ $opt }}" {{ request('status') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Corner / Road</label>
                <select name="corner_road" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Features</option>
                    @foreach($filterOptions['corner_roads'] as $opt)
                        <option value="{{ $opt }}" {{ request('corner_road') === (string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Global Lead</label>
                <select name="lead_status" class="form-select inv-select" onchange="this.form.submit()">
                    <option value="">All Records</option>
                    <option value="unconverted" {{ request('lead_status') === 'unconverted' ? 'selected' : '' }}>Not Converted</option>
                    <option value="converted" {{ request('lead_status') === 'converted' ? 'selected' : '' }}>Converted to Lead</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-secondary fw-semibold mb-1">Per Page</label>
                <select name="per_page" class="form-select inv-select" onchange="this.form.submit()">
                    @foreach([25, 50, 100, 200] as $pp)
                        <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }} rows</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-gold flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i> Apply Filters
                </button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-dark-outline">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </a>
            </div>
        </div>
    </form>

    <!-- BULK ACTION TOOLBAR -->
    <div class="inv-bulk-bar mb-3" id="bulkActionBar">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill" id="selectedCountBadge">0 selected</span>
            <span class="small text-light fw-semibold">Bulk Operations Ready</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-dark-outline btn-sm" onclick="openBulkStatusModal()">
                <i class="fa-solid fa-sliders me-1 text-warning"></i> Change Status
            </button>
            <button type="button" class="btn btn-gold btn-sm" onclick="openConvertLeadsModal()">
                <i class="fa-solid fa-paper-plane me-1"></i> Convert to Global Leads
            </button>
            <button type="button" class="btn btn-dark-outline btn-sm" onclick="exportSelectedCsv()">
                <i class="fa-solid fa-download me-1 text-info"></i> Export Selected
            </button>
            <button type="button" class="btn btn-danger btn-sm" onclick="bulkDeleteSelected()">
                <i class="fa-solid fa-trash me-1"></i> Bulk Delete
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearSelection()">
                <i class="fa-solid fa-xmark me-1"></i> Clear Selection
            </button>
        </div>
    </div>

    <!-- INVENTORY DATA TABLE -->
    <div class="inv-table-shell">
        <div class="inv-table-scroll">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th style="width: 42px;" class="text-center">
                            <input type="checkbox" class="inv-checkbox" id="selectAllCheckbox" title="Select all on this page">
                        </th>
                        @php
                            $sortUrl = function (string $col) use ($sort, $dir) {
                                $defaultDir = $col === 'sheet_date' ? 'desc' : 'asc';
                                $nextDir = $sort === $col ? ($dir === 'asc' ? 'desc' : 'asc') : $defaultDir;
                                return route('admin.inventory.index', array_merge(request()->except('page'), ['sort' => $col, 'dir' => $nextDir]));
                            };
                            $sortIcon = function (string $col) use ($sort, $dir) {
                                if ($sort !== $col) return '<i class="fa-solid fa-sort opacity-50"></i>';
                                return $dir === 'asc' ? '<i class="fa-solid fa-sort-up text-white"></i>' : '<i class="fa-solid fa-sort-down text-white"></i>';
                            };
                        @endphp
                        <th>Sr. No.</th>
                        <th title="Fixed: Latest date first">Date <i class="fa-solid fa-sort-down text-white"></i></th>
                        <th><a href="{{ $sortUrl('phase') }}">Phase {!! $sortIcon('phase') !!}</a></th>
                        <th><a href="{{ $sortUrl('block') }}">Block {!! $sortIcon('block') !!}</a></th>
                        <th><a href="{{ $sortUrl('plot_no') }}">Plot No. {!! $sortIcon('plot_no') !!}</a></th>
                        <th><a href="{{ $sortUrl('demand') }}">Demand (Lacs) {!! $sortIcon('demand') !!}</a></th>
                        <th><a href="{{ $sortUrl('size') }}">Size {!! $sortIcon('size') !!}</a></th>
                        <th><a href="{{ $sortUrl('corner_road') }}">Corner / Road {!! $sortIcon('corner_road') !!}</a></th>
                        <th><a href="{{ $sortUrl('dealer_name') }}">Dealer Name {!! $sortIcon('dealer_name') !!}</a></th>
                        <th><a href="{{ $sortUrl('estate') }}">Estate {!! $sortIcon('estate') !!}</a></th>
                        <th>Number</th>
                        <th>Team Member</th>
                        <th><a href="{{ $sortUrl('property_type') }}">Property Type {!! $sortIcon('property_type') !!}</a></th>
                        <th>Requirements</th>
                        <th>Remarks</th>
                        <th><a href="{{ $sortUrl('is_global_lead') }}">Global Lead {!! $sortIcon('is_global_lead') !!}</a></th>
                        <th>MSG</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($properties as $item)
                        @php
                            $rowPayload = [
                                'id' => $item->id,
                                'row_number' => $item->source_row_number ?? $item->id,
                                'source_origin' => $item->source_origin,
                                'sheet_date' => $item->sheet_date,
                                'phase' => $item->phase,
                                'block' => $item->block,
                                'plot_no' => $item->plot_no,
                                'demand' => $item->demand !== null ? (float) $item->demand : null,
                                'size' => $item->size,
                                'property_type' => $item->property_type,
                                'corner_road' => $item->corner_road,
                                'dealer_name' => $item->dealer_name,
                                'estate' => $item->estate,
                                'phone_number' => $item->phone_number,
                                'team_member' => $item->team_member,
                                'requirements' => $item->requirements,
                                'remarks' => $item->remarks,
                                'internal_status' => $item->internal_status,
                                'is_global_lead' => $item->is_global_lead,
                                'lead_code' => $item->convertedLead?->lead_code,
                                'lead_url' => $item->converted_lead_id ? route('admin.leads.show', $item->converted_lead_id) : null,
                                'last_synced_at' => $item->last_synced_at?->format('d M Y, h:i A'),
                                'whatsapp_app_url' => $item->whatsappUrl(true),
                                'whatsapp_web_url' => $item->whatsappUrl(false),
                                'whatsapp_phone' => $item->whatsappPhone(),
                                'source_data' => $item->source_data,
                            ];
                            $waAppUrl = $item->whatsappUrl(true);
                            $phoneDisplay = trim((string) ($item->phone_number ?? $item->source_data['Number'] ?? $item->source_data['Contact Number'] ?? ''));
                            $teamDisplay = trim((string) ($item->team_member ?? $item->source_data['Team Member'] ?? ''));
                            $reqDisplay = trim((string) ($item->requirements ?? ''));
                            $remDisplay = trim((string) ($item->remarks ?? $item->source_data['Remarks'] ?? ''));
                        @endphp
                        <tr data-id="{{ $item->id }}"
                            data-plot="{{ $item->plot_no ?: '-' }}"
                            data-phase="{{ $item->phase ?: '-' }}"
                            data-block="{{ $item->block ?: '-' }}"
                            data-demand="{{ $item->demand !== null ? number_format((float)$item->demand, 2) : '-' }}"
                            data-size="{{ $item->size ?: '-' }}"
                            data-dealer="{{ $item->dealer_name ?: '-' }}"
                            data-converted="{{ $item->is_global_lead ? '1' : '0' }}"
                            onclick='openPropertyDetailModal(event, @json($rowPayload))'>
                            <td class="text-center text-nowrap" onclick="event.stopPropagation()">
                                <input type="checkbox" class="inv-checkbox row-checkbox" value="{{ $item->id }}">
                                <button type="button"
                                        class="btn btn-sm p-0 ms-1 border-0 bg-transparent inv-star-btn"
                                        data-star-id="{{ $item->id }}"
                                        title="{{ $item->is_starred ? 'Remove Star' : 'Star & Remember Entry' }}"
                                        onclick="toggleStarEntry({{ $item->id }}, this)">
                                    <i class="{{ $item->is_starred ? 'fa-solid fa-star text-warning' : 'fa-regular fa-star text-secondary' }}"></i>
                                </button>
                            </td>
                            <td class="text-secondary fw-semibold">{{ ($properties->firstItem() ?? 1) + $loop->index }}</td>
                            <td>{{ $item->sheet_date ?: '-' }}</td>
                            <td>
                                @if($item->phase)
                                    <span class="badge bg-dark border border-secondary text-warning">{{ preg_match('/^\d/', trim((string)$item->phase)) ? 'Ph ' . $item->phase : $item->phase }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $item->block ?: '-' }}</td>
                            <td class="fw-bold text-white">{{ $item->plot_no ?: '-' }}</td>
                            <td class="fw-bold text-warning">
                                {{ $item->demand !== null ? number_format((float)$item->demand, 0) : '-' }}
                            </td>
                            <td>{{ $item->size ?: '-' }}</td>
                            <td>{{ $item->corner_road ?: '-' }}</td>
                            <td class="fw-semibold">{{ $item->dealer_name ?: '-' }}</td>
                            <td>{{ $item->estate ?: '-' }}</td>
                            <td onclick="event.stopPropagation()">
                                @if($waAppUrl && $phoneDisplay !== '')
                                    <a href="{{ $waAppUrl }}"
                                       class="text-warning fw-semibold text-decoration-none d-inline-flex align-items-center gap-1"
                                       title="Click to message +{{ $item->whatsappPhone() }} in WhatsApp App">
                                        <i class="fa-brands fa-whatsapp text-success"></i>
                                        <span>{{ $phoneDisplay }}</span>
                                    </a>
                                @else
                                    {{ $phoneDisplay !== '' ? $phoneDisplay : '-' }}
                                @endif
                            </td>
                            <td>{{ $teamDisplay !== '' ? $teamDisplay : '-' }}</td>
                            <td onclick="event.stopPropagation()">
                                @php
                                    $ptOptions = ['Residential Plot', 'Commercial Plot', 'House', 'Apartment', 'Shop', 'Plaza', 'Office', 'File / Affidavit', 'Plot', 'Other'];
                                    $curPt = trim((string) ($item->property_type ?? ''));
                                @endphp
                                <select class="form-select form-select-sm inv-select"
                                        style="min-width: 140px; font-size: 0.78rem; padding: 4px 8px;"
                                        onchange="savePropertyTypeInline({{ $item->id }}, this)">
                                    <option value="">- Select Type -</option>
                                    @if($curPt !== '' && !in_array($curPt, $ptOptions, true))
                                        <option value="{{ $curPt }}" selected>{{ $curPt }}</option>
                                    @endif
                                    @foreach($ptOptions as $pt)
                                        <option value="{{ $pt }}" {{ $curPt === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <input type="text"
                                       class="form-control form-control-sm inv-input inv-req-input"
                                       style="min-width: 175px; font-size: 0.78rem; padding: 4px 8px;"
                                       data-req-id="{{ $item->id }}"
                                       value="{{ $reqDisplay }}"
                                       placeholder="Write requirements..."
                                       onchange="saveRequirementInline({{ $item->id }}, this)"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault(); this.blur();}">
                            </td>
                            <td class="inv-cell-remarks" title="{{ $remDisplay }}">{{ $remDisplay !== '' ? $remDisplay : '-' }}</td>
                            <td onclick="event.stopPropagation()" data-lead-cell="{{ $item->id }}">
                                @if($item->is_global_lead && $item->convertedLead)
                                    <a href="{{ route('admin.leads.show', $item->convertedLead->id) }}"
                                       class="badge bg-info bg-opacity-25 text-info border border-info text-decoration-none">
                                        <i class="fa-solid fa-check-circle me-1"></i>{{ $item->convertedLead->lead_code }}
                                    </a>
                                @else
                                    <button type="button"
                                            class="btn btn-sm fw-semibold text-nowrap"
                                            style="background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 8px; font-size: 0.74rem; padding: 3px 10px;"
                                            onclick="convertSingleRowToLead({{ $item->id }}, this)">
                                        <i class="fa-solid fa-paper-plane me-1"></i>Global Lead
                                    </button>
                                @endif
                            </td>
                            <td class="text-center" onclick="event.stopPropagation()">
                                @if(!empty($item->original_message))
                                    <button type="button"
                                            class="btn btn-sm btn-outline-light py-1 px-2"
                                            title="View original message"
                                            onclick='openOriginalMessageModal(@json($item->original_message))'>
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-dark-outline py-1 px-2"
                                            style="font-size:0.74rem;"
                                            onclick='openPropertyDetailModal(event, @json($rowPayload), true)'>
                                        <i class="fa-solid fa-pen-to-square text-warning"></i> Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-1 px-2"
                                            style="font-size:0.74rem;"
                                            onclick="deleteInventoryEntry({{ $item->id }})">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="26" class="text-center py-5 text-secondary">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block text-warning opacity-50"></i>
                                No inventory records matched your search or filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PAGINATION FOOTER -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 py-3 border-top border-secondary border-opacity-25 bg-dark bg-opacity-50">
            <div class="small text-secondary">
                Showing <strong class="text-white">{{ $properties->firstItem() ?? 0 }}</strong>
                to <strong class="text-white">{{ $properties->lastItem() ?? 0 }}</strong>
                of <strong class="text-warning">{{ number_format($properties->total()) }}</strong> inventory records
            </div>
            <div>
                {{ $properties->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- STARRED / REMEMBERED ENTRIES -->
    <div class="inv-filter-box mt-4" id="starredEntriesSection">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h6 class="mb-0 fw-bold text-warning">
                <i class="fa-solid fa-star me-2 text-warning"></i>Starred / Remembered Entries
                <span class="badge bg-warning text-dark ms-2 rounded-pill" id="starredCountBadge">{{ $starredProperties->count() }}</span>
            </h6>
            <span class="small text-secondary">Click the star icon on any entry above to collect and remember it here.</span>
        </div>
        <div class="table-responsive">
            <table class="table table-dark table-hover table-sm align-middle mb-0" style="font-size: 0.8rem;">
                <thead>
                    <tr class="text-warning">
                        <th>Sr. No.</th>
                        <th>Date</th>
                        <th>Phase</th>
                        <th>Block</th>
                        <th>Plot No.</th>
                        <th>Demand (Lacs)</th>
                        <th>Size</th>
                        <th>Corner / Road</th>
                        <th>Dealer Name</th>
                        <th>Estate</th>
                        <th>Number</th>
                        <th>Team Member</th>
                        <th>Property Type</th>
                        <th>Requirements</th>
                        <th>Remarks</th>
                        <th>Global Lead</th>
                        <th>Unstar</th>
                    </tr>
                </thead>
                <tbody id="starredEntriesTbody">
                    @forelse($starredProperties as $sItem)
                        @php
                            $sWaUrl = $sItem->whatsappUrl(true);
                            $sPhone = trim((string) ($sItem->phone_number ?? $sItem->source_data['Number'] ?? $sItem->source_data['Contact Number'] ?? ''));
                            $sTeam = trim((string) ($sItem->team_member ?? $sItem->source_data['Team Member'] ?? ''));
                            $sReq = trim((string) ($sItem->requirements ?? ''));
                            $sRem = trim((string) ($sItem->remarks ?? $sItem->source_data['Remarks'] ?? ''));
                        @endphp
                        <tr data-starred-row="{{ $sItem->id }}">
                            <td class="text-secondary fw-semibold starred-sr">{{ $loop->iteration }}</td>
                            <td>{{ $sItem->sheet_date ?: '-' }}</td>
                            <td>{{ $sItem->phase ? (preg_match('/^\d/', trim((string)$sItem->phase)) ? 'Ph ' . $sItem->phase : $sItem->phase) : '-' }}</td>
                            <td class="fw-semibold">{{ $sItem->block ?: '-' }}</td>
                            <td class="fw-bold text-white">{{ $sItem->plot_no ?: '-' }}</td>
                            <td class="fw-bold text-warning">{{ $sItem->demand !== null ? number_format((float)$sItem->demand, 0) : '-' }}</td>
                            <td>{{ $sItem->size ?: '-' }}</td>
                            <td>{{ $sItem->corner_road ?: '-' }}</td>
                            <td>{{ $sItem->dealer_name ?: '-' }}</td>
                            <td>{{ $sItem->estate ?: '-' }}</td>
                            <td>
                                @if($sWaUrl && $sPhone !== '')
                                    <a href="{{ $sWaUrl }}" class="text-warning text-decoration-none"><i class="fa-brands fa-whatsapp text-success me-1"></i>{{ $sPhone }}</a>
                                @else
                                    {{ $sPhone !== '' ? $sPhone : '-' }}
                                @endif
                            </td>
                            <td>{{ $sTeam !== '' ? $sTeam : '-' }}</td>
                            <td>{{ $sItem->property_type ?: '-' }}</td>
                            <td class="inv-cell-requirements" title="{{ $sReq }}">{{ $sReq !== '' ? $sReq : '-' }}</td>
                            <td class="inv-cell-remarks" title="{{ $sRem }}">{{ $sRem !== '' ? $sRem : '-' }}</td>
                            <td>
                                @if($sItem->is_global_lead && $sItem->convertedLead)
                                    <a href="{{ route('admin.leads.show', $sItem->convertedLead->id) }}" class="badge bg-info bg-opacity-25 text-info border border-info text-decoration-none">{{ $sItem->convertedLead->lead_code }}</a>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="toggleStarEntry({{ $sItem->id }}, this)" title="Remove Star">
                                    <i class="fa-solid fa-star"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="starredEmptyRow">
                            <td colspan="17" class="text-center text-secondary py-3">No starred entries yet. Click the star icon on any property above to remember it here.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- PROPERTY DETAIL MODAL -->
<div class="modal fade inv-modal" id="propertyDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold text-warning" id="detailModalTitle">Property Details</h5>
                    <div class="small text-secondary" id="detailModalSubtitle"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div id="detailLeadBadgeArea"></div>
                    <select id="detailStatusSelect" class="form-select form-select-sm inv-select" style="width:auto; min-width: 145px;" onchange="changeDetailModalStatus(this)">
                        @foreach($filterOptions['statuses'] as $statusOpt)
                            <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="#" id="detailWhatsappAppBtn" class="btn btn-sm fw-semibold" style="display:none; background: #16a34a; color: #fff; border: none;">
                        <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp App
                    </a>
                    <a href="#" id="detailWhatsappWebBtn" target="_blank" rel="noopener noreferrer" class="btn btn-dark-outline btn-sm" style="display:none;">
                        <i class="fa-solid fa-up-right-from-square me-1 text-success"></i> WhatsApp Web
                    </a>
                    <button type="button" class="btn btn-gold btn-sm" id="detailSaveBtn" onclick="savePropertyEdits()">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                    <button type="button" class="btn btn-dark-outline btn-sm" id="detailConvertBtn">
                        <i class="fa-solid fa-paper-plane me-1 text-warning"></i> Convert to Global Lead
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BULK STATUS CHANGE MODAL -->
<div class="modal fade inv-modal" id="bulkStatusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-warning">
                    <i class="fa-solid fa-sliders me-2"></i>Bulk Change Inventory Status
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-3">
                    You have selected <strong class="text-warning" id="bulkStatusCount">0</strong> property record(s).
                    Internal status changes are stored locally and will never overwrite Google Sheet master data.
                </p>
                <label class="form-label small fw-semibold">Select New Status</label>
                <select id="bulkStatusSelect" class="form-select inv-select">
                    @foreach($filterOptions['statuses'] as $statusOpt)
                        <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                    @endforeach
                </select>
                <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-opacity-25 text-warning small mt-3 mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Confirming will update all selected records in a single transaction and record the change in the activity log.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold" id="confirmBulkStatusBtn" onclick="submitBulkStatus()">
                    Confirm &amp; Update Status
                </button>
            </div>
        </div>
    </div>
</div>

<!-- CONVERT TO GLOBAL LEADS MODAL -->
<div class="modal fade inv-modal" id="convertLeadsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-warning">
                    <i class="fa-solid fa-paper-plane me-2"></i>Convert Selected Inventory to Global Leads
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-secondary">Selected Properties Preview:</span>
                    <span class="badge bg-warning text-dark" id="convertCountBadge">0 selected</span>
                </div>

                <div class="table-responsive border border-secondary border-opacity-25 rounded-3 mb-3" style="max-height: 220px;">
                    <table class="table table-dark table-sm mb-0" style="font-size: 0.78rem;">
                        <thead>
                            <tr>
                                <th>Phase / Block</th>
                                <th>Plot No.</th>
                                <th>Size</th>
                                <th>Demand (Lacs)</th>
                                <th>Dealer</th>
                                <th>Lead Status</th>
                            </tr>
                        </thead>
                        <tbody id="convertPreviewTbody"></tbody>
                    </table>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Assign to Agency (Optional)</label>
                        <select id="convertCompanyId" class="form-select inv-select">
                            <option value="">Leave Unassigned in Global Leads Pool</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}">{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Lead Priority</label>
                        <select id="convertPriority" class="form-select inv-select">
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Additional Lead Notes (Optional)</label>
                        <textarea id="convertNotes" rows="2" class="form-control inv-input" placeholder="Optional note attached to converted Global Leads..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold" id="confirmConvertLeadsBtn" onclick="submitConvertLeads()">
                    <i class="fa-solid fa-check me-1"></i> Confirm Conversion
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ADD PROPERTY MANUALLY MODAL -->
<div class="modal fade inv-modal" id="addPropertyModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.inventory.store_manual') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-warning">
                        <i class="fa-solid fa-plus-circle me-2"></i>Add Property to Inventory Bank
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Fields are dynamically generated from the connected Google Sheet headers. Duplicate plots are automatically blocked.
                    </p>
                    <div class="row g-3">
                        @foreach($headers as $header)
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ $header }}</label>
                                <input type="text"
                                       name="fields[{{ $header }}]"
                                       class="form-control inv-input"
                                       value="{{ strtolower($header) === 'date' ? now()->format('d/m/Y') : '' }}"
                                       placeholder="Enter {{ $header }}">
                            </div>
                        @endforeach
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Initial Internal Status</label>
                            <select name="internal_status" class="form-select inv-select">
                                @foreach($filterOptions['statuses'] as $statusOpt)
                                    <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input inv-checkbox" type="checkbox" name="push_to_sheet" value="1" id="pushToSheetCheck">
                                <label class="form-check-label small text-light" for="pushToSheetCheck">
                                    Also append this record to Google Sheets (requires Service Account with Editor permission)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">
                        <i class="fa-solid fa-save me-1"></i> Save Property
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const selectedIds = new Set();

    function getRowCheckboxes() {
        return Array.from(document.querySelectorAll('.row-checkbox'));
    }

    function updateBulkToolbar() {
        const bar = document.getElementById('bulkActionBar');
        const badge = document.getElementById('selectedCountBadge');
        const count = selectedIds.size;
        badge.textContent = `${count} selected`;
        bar.classList.toggle('active', count > 0);

        document.querySelectorAll('tr[data-id]').forEach(tr => {
            tr.classList.toggle('selected-row', selectedIds.has(tr.dataset.id));
        });
    }

    document.getElementById('selectAllCheckbox').addEventListener('change', function () {
        const checked = this.checked;
        getRowCheckboxes().forEach(cb => {
            cb.checked = checked;
            if (checked) selectedIds.add(cb.value);
            else selectedIds.delete(cb.value);
        });
        updateBulkToolbar();
    });

    getRowCheckboxes().forEach(cb => {
        cb.addEventListener('change', function () {
            if (this.checked) selectedIds.add(this.value);
            else selectedIds.delete(this.value);
            const allChecked = getRowCheckboxes().every(c => c.checked);
            document.getElementById('selectAllCheckbox').checked = allChecked && getRowCheckboxes().length > 0;
            updateBulkToolbar();
        });
    });

    function clearSelection() {
        selectedIds.clear();
        getRowCheckboxes().forEach(cb => cb.checked = false);
        document.getElementById('selectAllCheckbox').checked = false;
        updateBulkToolbar();
    }

    let currentDetailItemId = null;

    function openPropertyDetailModal(event, item, forceOpen = false) {
        if (!forceOpen && event.target.closest('input, a, button, select')) return;
        currentDetailItemId = item.id;
        document.getElementById('detailModalTitle').textContent =
            `Edit / View Plot ${item.plot_no || '-'} — Phase ${item.phase || '-'} ${item.block || ''}`;
        document.getElementById('detailModalSubtitle').textContent =
            `Row #${item.row_number} • Origin: ${item.source_origin} • Last synced: ${item.last_synced_at || 'N/A'}`;

        const editFields = [
            ['sheet_date', 'Date', item.sheet_date ?? (item.source_data?.Date ?? '')],
            ['phase', 'Phase', item.phase ?? ''],
            ['block', 'Block', item.block ?? ''],
            ['plot_no', 'Plot No.', item.plot_no ?? ''],
            ['demand', 'Demand (Lacs)', item.demand ?? ''],
            ['size', 'Size', item.size ?? ''],
            ['property_type', 'Property Type', item.property_type ?? 'Plot'],
            ['corner_road', 'Corner / Road', item.corner_road ?? ''],
            ['dealer_name', 'Dealer Name', item.dealer_name ?? ''],
            ['estate', 'Estate', item.estate ?? ''],
            ['phone_number', 'Number', item.phone_number ?? ''],
            ['team_member', 'Team Member', item.team_member ?? ''],
            ['requirements', 'Requirements', item.requirements ?? ''],
            ['remarks', 'Remarks', item.remarks ?? ''],
        ];

        const propertyTypeOptions = ['Residential Plot', 'Commercial Plot', 'House', 'Apartment', 'Shop', 'Plaza', 'Office', 'File / Affidavit', 'Plot', 'Other'];
        let html = '<div class="row g-2">';
        for (const [key, label, val] of editFields) {
            if (key === 'property_type') {
                const cur = String(val ?? '');
                const opts = cur && !propertyTypeOptions.includes(cur) ? [cur, ...propertyTypeOptions] : propertyTypeOptions;
                html += `
                    <div class="col-md-6">
                        <label class="form-label text-secondary mb-1" style="font-size:0.72rem; text-transform:uppercase;">${escapeHtml(label)}</label>
                        <select class="form-select form-select-sm inv-select detail-edit-input" data-key="property_type">
                            <option value="">- Select Type -</option>
                            ${opts.map(opt => `<option value="${escapeHtml(opt)}" ${cur === opt ? 'selected' : ''}>${escapeHtml(opt)}</option>`).join('')}
                        </select>
                    </div>`;
            } else {
                html += `
                    <div class="${(key === 'remarks' || key === 'requirements') ? 'col-12' : 'col-md-6'}">
                        <label class="form-label text-secondary mb-1" style="font-size:0.72rem; text-transform:uppercase;">${escapeHtml(label)}</label>
                        <input type="${key === 'demand' ? 'number' : 'text'}" step="any" class="form-control form-control-sm inv-input detail-edit-input" data-key="${key}" value="${escapeHtml(val ?? '')}">
                    </div>`;
            }
        }
        html += '</div>';
        document.getElementById('detailModalBody').innerHTML = html;

        const leadArea = document.getElementById('detailLeadBadgeArea');
        const convertBtn = document.getElementById('detailConvertBtn');
        const waAppBtn = document.getElementById('detailWhatsappAppBtn');
        const waWebBtn = document.getElementById('detailWhatsappWebBtn');

        if (item.whatsapp_app_url) {
            waAppBtn.href = item.whatsapp_app_url;
            waAppBtn.style.display = 'inline-block';
            waWebBtn.href = item.whatsapp_web_url;
            waWebBtn.style.display = 'inline-block';
        } else {
            waAppBtn.style.display = 'none';
            waWebBtn.style.display = 'none';
        }
        const statusSelect = document.getElementById('detailStatusSelect');
        if (statusSelect) {
            const rowSelect = document.querySelector(`.inv-status-select[data-row-id="${item.id}"]`);
            statusSelect.value = rowSelect ? rowSelect.value : item.internal_status;
        }

        if (item.is_global_lead && item.lead_code) {
            leadArea.innerHTML = `<a href="${item.lead_url}" class="badge bg-info bg-opacity-25 text-info border border-info px-3 py-2 text-decoration-none">Converted: ${escapeHtml(item.lead_code)}</a>`;
            convertBtn.style.display = 'none';
        } else {
            leadArea.innerHTML = '';
            convertBtn.style.display = 'inline-block';
            convertBtn.onclick = () => {
                bootstrap.Modal.getInstance(document.getElementById('propertyDetailModal')).hide();
                clearSelection();
                selectedIds.add(String(item.id));
                const cb = document.querySelector(`.row-checkbox[value="${item.id}"]`);
                if (cb) cb.checked = true;
                updateBulkToolbar();
                openConvertLeadsModal();
            };
        }

        new bootstrap.Modal(document.getElementById('propertyDetailModal')).show();
    }

    async function saveRequirementInline(id, inputEl) {
        const val = inputEl.value.trim();
        inputEl.style.borderColor = '#f59e0b';
        try {
            const res = await fetch(`{{ url('/admin/inventory') }}/${id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ requirements: val !== '' ? val : null })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                inputEl.style.borderColor = '#ef4444';
                alert(data.message || 'Could not save requirements.');
                return;
            }
            inputEl.style.borderColor = '#22c55e';
            setTimeout(() => { inputEl.style.borderColor = ''; }, 1400);

            const starredRow = document.querySelector(`tr[data-starred-row="${id}"] .inv-cell-requirements`);
            if (starredRow) {
                starredRow.textContent = val !== '' ? val : '-';
                starredRow.title = val;
            }
        } catch (e) {
            inputEl.style.borderColor = '#ef4444';
            alert('Could not save requirement.');
        }
    }

    async function savePropertyTypeInline(id, selectEl) {
        const val = selectEl.value;
        selectEl.style.borderColor = '#f59e0b';
        try {
            const res = await fetch(`{{ url('/admin/inventory') }}/${id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ property_type: val || null })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                selectEl.style.borderColor = '#ef4444';
                alert(data.message || 'Failed to save property type.');
                return;
            }
            selectEl.style.borderColor = '#22c55e';
            setTimeout(() => { selectEl.style.borderColor = ''; }, 1400);
        } catch (e) {
            selectEl.style.borderColor = '#ef4444';
            alert('Could not save property type.');
        }
    }

    async function savePropertyEdits() {
        if (!currentDetailItemId) return;
        const btn = document.getElementById('detailSaveBtn');
        btn.disabled = true;
        const payload = {
            internal_status: document.getElementById('detailStatusSelect')?.value || 'Available'
        };
        document.querySelectorAll('.detail-edit-input').forEach(inp => {
            payload[inp.dataset.key] = inp.value !== '' ? inp.value : null;
        });

        try {
            const res = await fetch(`{{ url('/admin/inventory') }}/${currentDetailItemId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.message || 'Failed to save changes.');
                btn.disabled = false;
                return;
            }
            window.location.reload();
        } catch (e) {
            alert('Failed to save changes.');
            btn.disabled = false;
        }
    }

    async function toggleStarEntry(id, btnEl) {
        if (btnEl) btnEl.disabled = true;
        try {
            const res = await fetch(`{{ url('/admin/inventory') }}/${id}/star`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert('Could not update star.');
                return;
            }

            // Update star icon in main table
            const mainBtn = document.querySelector(`.inv-star-btn[data-star-id="${id}"]`);
            if (mainBtn) {
                mainBtn.title = data.is_starred ? 'Remove Star' : 'Star & Remember Entry';
                mainBtn.innerHTML = data.is_starred
                    ? '<i class="fa-solid fa-star text-warning"></i>'
                    : '<i class="fa-regular fa-star text-secondary"></i>';
            }

            const tbody = document.getElementById('starredEntriesTbody');
            const existingRow = tbody.querySelector(`tr[data-starred-row="${id}"]`);
            const emptyRow = document.getElementById('starredEmptyRow');

            if (data.is_starred && data.item) {
                if (emptyRow) emptyRow.remove();
                if (!existingRow) {
                    const it = data.item;
                    const phoneHtml = it.whatsapp_app_url && it.phone_number !== '-'
                        ? `<a href="${escapeHtml(it.whatsapp_app_url)}" class="text-warning text-decoration-none"><i class="fa-brands fa-whatsapp text-success me-1"></i>${escapeHtml(it.phone_number)}</a>`
                        : escapeHtml(it.phone_number);
                    const leadHtml = it.is_global_lead && it.lead_code
                        ? `<a href="${escapeHtml(it.lead_url || '#')}" class="badge bg-info bg-opacity-25 text-info border border-info text-decoration-none">${escapeHtml(it.lead_code)}</a>`
                        : '<span class="text-secondary">-</span>';
                    const tr = document.createElement('tr');
                    tr.dataset.starredRow = id;
                    tr.innerHTML = `
                        <td class="text-secondary fw-semibold starred-sr">1</td>
                        <td>${escapeHtml(it.sheet_date)}</td>
                        <td>${it.phase !== '-' ? 'Ph ' + escapeHtml(it.phase) : '-'}</td>
                        <td class="fw-semibold">${escapeHtml(it.block)}</td>
                        <td class="fw-bold text-white">${escapeHtml(it.plot_no)}</td>
                        <td class="fw-bold text-warning">${escapeHtml(it.demand)}</td>
                        <td>${escapeHtml(it.size)}</td>
                        <td>${escapeHtml(it.corner_road)}</td>
                        <td>${escapeHtml(it.dealer_name)}</td>
                        <td>${escapeHtml(it.estate)}</td>
                        <td>${phoneHtml}</td>
                        <td>${escapeHtml(it.team_member)}</td>
                        <td>${escapeHtml(it.property_type)}</td>
                        <td class="inv-cell-requirements" title="${escapeHtml(it.requirements)}">${escapeHtml(it.requirements)}</td>
                        <td class="inv-cell-remarks" title="${escapeHtml(it.remarks)}">${escapeHtml(it.remarks)}</td>
                        <td>${leadHtml}</td>
                        <td><button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="toggleStarEntry(${id}, this)" title="Remove Star"><i class="fa-solid fa-star"></i></button></td>
                    `;
                    tbody.prepend(tr);
                }
            } else if (!data.is_starred && existingRow) {
                existingRow.remove();
                if (!tbody.querySelector('tr[data-starred-row]')) {
                    tbody.innerHTML = '<tr id="starredEmptyRow"><td colspan="17" class="text-center text-secondary py-3">No starred entries yet. Click the star icon on any property above to remember it here.</td></tr>';
                }
            }

            const starredRows = tbody.querySelectorAll('tr[data-starred-row]');
            starredRows.forEach((row, idx) => {
                const srCell = row.querySelector('.starred-sr');
                if (srCell) srCell.textContent = idx + 1;
            });
            const badge = document.getElementById('starredCountBadge');
            if (badge) badge.textContent = starredRows.length;
        } catch (e) {
            alert('Could not update star.');
        } finally {
            if (btnEl) btnEl.disabled = false;
        }
    }

    async function convertSingleRowToLead(id, btn) {
        btn.disabled = true;
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Sending...';
        try {
            const res = await fetch("{{ route('admin.inventory.convert_leads') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ ids: [Number(id)], priority: 'medium' })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.message || 'Conversion failed.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
                return;
            }
            const code = (data.created_lead_codes && data.created_lead_codes[0]) ? data.created_lead_codes[0] : 'Converted';
            const cell = document.querySelector(`td[data-lead-cell="${id}"]`);
            if (cell) {
                cell.innerHTML = `<span class="badge bg-info bg-opacity-25 text-info border border-info"><i class="fa-solid fa-check-circle me-1"></i>${escapeHtml(code)}</span>`;
            }
            const tr = document.querySelector(`tr[data-id="${id}"]`);
            if (tr) tr.dataset.converted = '1';
        } catch (e) {
            alert('Conversion failed.');
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    async function persistSingleStatus(id, newStatus, selectEl) {
        if (selectEl) selectEl.disabled = true;
        try {
            const res = await fetch("{{ route('admin.inventory.bulk_status') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ ids: [Number(id)], internal_status: newStatus })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.message || 'Could not update status.');
                return false;
            }
            const rowSelect = document.querySelector(`.inv-status-select[data-row-id="${id}"]`);
            if (rowSelect) {
                rowSelect.value = newStatus;
                rowSelect.className = 'form-select form-select-sm inv-status-select inv-status-badge status-' + newStatus.replace(/\s+/g, '');
            }
            return true;
        } catch (e) {
            alert('Status update failed.');
            return false;
        } finally {
            if (selectEl) selectEl.disabled = false;
        }
    }

    function changeRowStatus(id, selectEl) {
        persistSingleStatus(id, selectEl.value, selectEl);
    }

    function changeDetailModalStatus(selectEl) {
        if (!currentDetailItemId) return;
        persistSingleStatus(currentDetailItemId, selectEl.value, selectEl);
    }

    function openBulkStatusModal() {
        document.getElementById('bulkStatusCount').textContent = selectedIds.size;
        new bootstrap.Modal(document.getElementById('bulkStatusModal')).show();
    }

    async function submitBulkStatus() {
        const btn = document.getElementById('confirmBulkStatusBtn');
        btn.disabled = true;
        try {
            const res = await fetch("{{ route('admin.inventory.bulk_status') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    ids: Array.from(selectedIds).map(Number),
                    internal_status: document.getElementById('bulkStatusSelect').value
                })
            });
            const data = await res.json();
            alert(data.message || 'Status updated.');
            window.location.reload();
        } catch (e) {
            alert('Bulk status update failed.');
            btn.disabled = false;
        }
    }

    function openOriginalMessageModal(msg) {
        let modalEl = document.getElementById('invOriginalMessageModal');
        if (!modalEl) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = `
                <div class="modal fade inv-modal" id="invOriginalMessageModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content bg-dark text-light border-secondary">
                            <div class="modal-header border-secondary">
                                <h6 class="modal-title text-warning fw-bold"><i class="fa-brands fa-whatsapp text-success me-2"></i>Original Message</h6>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <pre id="invOriginalMessageBody" class="mb-0 text-light small" style="white-space:pre-wrap;font-family:inherit;"></pre>
                            </div>
                        </div>
                    </div>
                </div>`;
            document.body.appendChild(wrapper.firstElementChild);
            modalEl = document.getElementById('invOriginalMessageModal');
        }
        document.getElementById('invOriginalMessageBody').textContent = msg || '';
        new bootstrap.Modal(modalEl).show();
    }

    async function deleteInventoryEntry(id) {
        if (!confirm('Are you sure you want to delete this inventory entry?')) {
            return;
        }
        try {
            const res = await fetch(`{{ url('/admin/inventory') }}/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.message || 'Delete failed.');
                return;
            }
            window.location.reload();
        } catch (err) {
            alert('Delete request failed.');
        }
    }

    async function bulkDeleteSelected() {
        if (selectedIds.size === 0) return;
        if (!confirm(`Are you sure you want to delete ${selectedIds.size} selected inventory entry(ies)?`)) {
            return;
        }
        try {
            const res = await fetch(`{{ route('admin.inventory.bulk_delete') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    ids: Array.from(selectedIds),
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                alert(data.message || 'Bulk delete failed.');
                return;
            }
            window.location.reload();
        } catch (err) {
            alert('Bulk delete request failed.');
        }
    }

    function openConvertLeadsModal() {
        document.getElementById('convertCountBadge').textContent = `${selectedIds.size} selected`;
        const tbody = document.getElementById('convertPreviewTbody');
        tbody.innerHTML = '';

        selectedIds.forEach(id => {
            const tr = document.querySelector(`tr[data-id="${id}"]`);
            if (!tr) return;
            const converted = tr.dataset.converted === '1';
            tbody.innerHTML += `
                <tr>
                    <td>Ph ${escapeHtml(tr.dataset.phase)} / ${escapeHtml(tr.dataset.block)}</td>
                    <td class="fw-bold text-white">${escapeHtml(tr.dataset.plot)}</td>
                    <td>${escapeHtml(tr.dataset.size)}</td>
                    <td class="text-warning">${escapeHtml(tr.dataset.demand)}</td>
                    <td>${escapeHtml(tr.dataset.dealer)}</td>
                    <td>${converted ? '<span class="badge bg-secondary">Already Converted</span>' : '<span class="badge bg-success">Ready</span>'}</td>
                </tr>`;
        });

        new bootstrap.Modal(document.getElementById('convertLeadsModal')).show();
    }

    async function submitConvertLeads() {
        const btn = document.getElementById('confirmConvertLeadsBtn');
        btn.disabled = true;
        try {
            const res = await fetch("{{ route('admin.inventory.convert_leads') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    ids: Array.from(selectedIds).map(Number),
                    company_id: document.getElementById('convertCompanyId').value || null,
                    priority: document.getElementById('convertPriority').value,
                    notes: document.getElementById('convertNotes').value
                })
            });
            const data = await res.json();
            alert(`${data.selected_count || selectedIds.size} selected:\n- ${data.converted_count || 0} successfully converted\n- ${data.already_converted_count || 0} already converted\n- ${data.failed_count || 0} failed`);
            window.location.reload();
        } catch (e) {
            alert('Conversion failed.');
            btn.disabled = false;
        }
    }

    function exportSelectedCsv() {
        if (selectedIds.size === 0) return;
        const url = "{{ route('admin.inventory.export') }}?mode=selected&ids=" + encodeURIComponent(Array.from(selectedIds).join(','));
        window.location.href = url;
    }

    async function triggerManualSync() {
        const btn = document.getElementById('btnSyncInventory');
        const icon = document.getElementById('syncIcon');
        const dot = document.getElementById('syncStatusDot');
        const label = document.getElementById('syncStatusLabel');

        btn.disabled = true;
        icon.classList.add('fa-spin');
        dot.className = 'inv-sync-dot syncing';
        label.textContent = 'SYNCING';

        try {
            const res = await fetch("{{ route('admin.inventory.sync') }}", {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            const data = await res.json();
            if (data.ok) {
                window.location.reload();
            } else {
                dot.className = 'inv-sync-dot failed';
                label.textContent = 'FAILED';
                alert('Sync failed: ' + (data.last_sync_error || 'Unknown error'));
            }
        } catch (e) {
            dot.className = 'inv-sync-dot failed';
            label.textContent = 'FAILED';
            alert('Sync request failed.');
        } finally {
            btn.disabled = false;
            icon.classList.remove('fa-spin');
        }
    }

    // Background polling every 45 seconds for automatic live synchronization (catches new Google Sheet rows)
    setInterval(async () => {
        try {
            const res = await fetch("{{ route('admin.inventory.sync_status') }}?auto=1", {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            document.getElementById('syncStatusDot').className = 'inv-sync-dot ' + data.sync_status;
            document.getElementById('syncStatusLabel').textContent = (data.sync_status || 'idle').toUpperCase();
            if (data.last_synced_at) {
                document.getElementById('lastSyncedText').textContent = 'Last sync: ' + data.last_synced_at;
            }
        } catch (e) {}
    }, 45000);

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[m]);
    }
</script>
@endpush
