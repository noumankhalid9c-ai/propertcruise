@extends('layouts.admin')

@section('title', 'Data Scraper')
@section('page_title', 'Data Scraper')

@push('styles')
<style>
    :root {
        --sc-bg: #07090e;
        --sc-surface: #0d1119;
        --sc-border: #1f293b;
        --sc-gold: #f59e0b;
        --sc-gold-bright: #fbbf24;
    }

    .sc-wrapper {
        background: radial-gradient(circle at top right, rgba(245, 158, 11, 0.06), transparent 45%), var(--sc-bg);
        border: 1px solid var(--sc-border);
        border-radius: 18px;
        padding: 22px;
        color: #f1f5f9;
    }

    .sc-title {
        font-size: 1.55rem;
        font-weight: 800;
        background: linear-gradient(90deg, #ffffff 0%, #fde68a 60%, #f59e0b 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .sc-card {
        background: var(--sc-surface);
        border: 1px solid var(--sc-border);
        border-radius: 16px;
        padding: 18px;
    }

    .sc-kpi {
        background: linear-gradient(145deg, #101622 0%, #0b0f18 100%);
        border: 1px solid #1e293b;
        border-radius: 14px;
        padding: 13px 16px;
    }
    .sc-kpi-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: #94a3b8; font-weight: 700; }
    .sc-kpi-val { font-size: 1.4rem; font-weight: 800; margin-top: 3px; }

    .sc-textarea {
        background: #080b12 !important;
        border: 1px solid #293548 !important;
        color: #f1f5f9 !important;
        border-radius: 12px !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.85rem;
        line-height: 1.55;
    }
    .sc-textarea:focus {
        border-color: var(--sc-gold) !important;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15) !important;
    }

    .sc-input, .sc-select {
        background-color: #090d14 !important;
        border: 1px solid #263248 !important;
        color: #f1f5f9 !important;
        border-radius: 10px !important;
        font-size: 0.82rem !important;
        padding: 7px 10px !important;
    }

    .btn-gold {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #090d16;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        padding: 8px 15px;
    }
    .btn-gold:hover { background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #090d16; }

    .btn-dark-outline {
        background: #111827;
        color: #e2e8f0;
        border: 1px solid #2a364d;
        border-radius: 10px;
        padding: 7px 13px;
        font-weight: 600;
    }
    .btn-dark-outline:hover { border-color: var(--sc-gold); color: var(--sc-gold-bright); }

    .sc-bulk-bar {
        display: none;
        background: linear-gradient(90deg, rgba(245, 158, 11, 0.16) 0%, rgba(17, 24, 39, 0.96) 100%);
        border: 1px solid rgba(245, 158, 11, 0.4);
        border-radius: 12px;
        padding: 10px 14px;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .sc-bulk-bar.active { display: flex; }

    .sc-table-scroll {
        max-height: 600px;
        overflow: auto;
        border: 1px solid var(--sc-border);
        border-radius: 14px;
        background: #0b1019;
    }
    .sc-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.8rem; margin: 0; }
    .sc-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #090d16;
        color: #fbbf24;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 11px 10px;
        border-bottom: 1px solid #293548;
        white-space: nowrap;
    }
    .sc-table thead th a { color: inherit; text-decoration: none; }
    .sc-table tbody tr { cursor: pointer; transition: background-color 0.12s ease; }
    .sc-table tbody tr:hover { background: rgba(245, 158, 11, 0.07); }
    .sc-table tbody td {
        padding: 8px 9px;
        border-bottom: 1px solid #1b2436;
        vertical-align: middle;
        white-space: nowrap;
    }

    .sc-cell-input {
        background: #080b12;
        border: 1px solid #1f2a3f;
        color: #f8fafc;
        border-radius: 7px;
        padding: 4px 7px;
        font-size: 0.77rem;
        min-width: 85px;
    }
    .sc-cell-input:focus { outline: none; border-color: var(--sc-gold); }
    .sc-cell-input.uncertain { border-color: rgba(245, 158, 11, 0.75); background: rgba(245, 158, 11, 0.09); }
    .sc-cell-sm { min-width: 62px; width: 70px; }

    .sc-checkbox { width: 17px; height: 17px; accent-color: #f59e0b; cursor: pointer; }
</style>
@endpush

@section('content')
<div class="sc-wrapper">
    <!-- HEADER -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h1 class="sc-title mb-1">Data Scraper</h1>
            <p class="text-secondary small mb-0">
                Save-First Workflow: Extract WhatsApp dealer messages into Data Scraper database → Review &amp; Edit → Manually Convert to Inventory Bank.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($activeBatch || $activeMessageId)
                <a href="{{ route('admin.scraper.index') }}" class="btn btn-gold btn-sm">
                    <i class="fa-solid fa-layer-group me-1"></i> View All Saved Records
                </a>
            @endif
            <a href="{{ route('admin.inventory.index') }}" class="btn btn-dark-outline btn-sm">
                <i class="fa-solid fa-boxes-stacked me-1 text-warning"></i> Open Inventory Bank
            </a>
        </div>
    </div>

    <!-- EXTRACTION SUMMARY KPI -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Messages Detected</div>
                <div class="sc-kpi-val text-white">{{ number_format($stats['total_messages']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Dealers Detected</div>
                <div class="sc-kpi-val text-info">{{ number_format($stats['total_dealers']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Listings Extracted</div>
                <div class="sc-kpi-val text-warning">{{ number_format($stats['total_saved']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Identified Cleanly</div>
                <div class="sc-kpi-val text-success">{{ number_format($stats['verified_or_extracted']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Needs Review</div>
                <div class="sc-kpi-val text-danger">{{ number_format($stats['needs_review']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="sc-kpi">
                <div class="sc-kpi-label">Converted to Inventory</div>
                <div class="sc-kpi-val text-info">{{ number_format($stats['converted']) }}</div>
            </div>
        </div>
    </div>

    <!-- A. PASTE RAW MESSAGES -->
    <div class="sc-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <h6 class="mb-0 fw-bold text-warning">
                <i class="fa-brands fa-whatsapp me-2 text-success"></i>Paste Raw WhatsApp Dealer Messages
            </h6>
            <span class="badge bg-dark border border-secondary text-light">
                Separate dealer messages using <code class="text-warning fw-bold">###</code>, <code class="text-warning fw-bold">---</code>, or <code class="text-warning fw-bold">----------</code>
            </span>
        </div>

        <form method="POST" action="{{ route('admin.scraper.extract') }}" enctype="multipart/form-data">
            @csrf
            <textarea name="raw_messages" id="rawMessagesInput" rows="6" class="form-control sc-textarea mb-3"
                      placeholder="Paste one or multiple WhatsApp dealer messages separated by ###, ---, or ---------- ...">{{ old('raw_messages', $rawTextPreview) }}</textarea>

            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-6">
                    <label class="small text-secondary mb-1 d-block">Or Upload WhatsApp Export / TXT File (.txt, .md)</label>
                    <input type="file" name="txt_file" accept=".txt,.md,text/plain" class="form-control form-control-sm sc-input">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-gold">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Extract &amp; Save Data
                    </button>
                    <button type="submit" formaction="{{ route('admin.scraper.save_draft') }}" class="btn btn-dark-outline">
                        <i class="fa-solid fa-floppy-disk me-1 text-info"></i> Save Draft
                    </button>
                    <button type="submit" formaction="{{ route('property-cruise.parser.export-csv') }}" class="btn btn-dark-outline">
                        <i class="fa-solid fa-file-export me-1 text-success"></i> v1.3 Direct CSV
                    </button>
                    <button type="button" class="btn btn-dark-outline" onclick="loadSampleScraperText()">
                        <i class="fa-solid fa-flask me-1 text-warning"></i> Load Sample
                    </button>
                    <button type="button" class="btn btn-dark-outline" onclick="document.getElementById('rawMessagesInput').value='';">
                        <i class="fa-solid fa-eraser me-1 text-danger"></i> Clear Text
                    </button>
                </div>
                <div class="small text-secondary">
                    AI Engine: <strong class="text-light">{{ config('ai.gemini_api_key') ? 'Gemini AI + Smart Parser' : (config('ai.openai_api_key') ? 'OpenAI + Smart Parser' : 'Smart Real Estate Parser') }}</strong>
                </div>
            </div>
        </form>
    </div>

    <!-- B. SAVED RECORDS DASHBOARD (SEARCH, FILTERS, EDITABLE TABLE, INDIVIDUAL & BULK CONVERSION) -->
    <div class="sc-card mb-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2 mb-3">
            <div>
                <h6 class="mb-0 fw-bold text-warning">
                    <i class="fa-solid fa-database me-2"></i>Saved Scraper Records ({{ number_format($savedProperties->total()) }})
                </h6>
                <div class="small text-secondary">
                    Click any row to inspect full details &amp; original WhatsApp message. Edit cells inline anytime.
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-dark-outline btn-sm" data-bs-toggle="modal" data-bs-target="#addManualRowModal">
                    <i class="fa-solid fa-plus me-1 text-warning"></i> Add Record
                </button>
                <a href="{{ route('admin.scraper.export', request()->query()) }}" class="btn btn-dark-outline btn-sm">
                    <i class="fa-solid fa-file-csv me-1 text-warning"></i> Export Filtered CSV
                </a>
            </div>
        </div>

        <!-- SEARCH & FILTERS -->
        <form method="GET" action="{{ route('admin.scraper.index') }}" class="row g-2 align-items-end mb-3">
            @if($activeBatch)<input type="hidden" name="batch" value="{{ $activeBatch }}">@endif
            @if($activeMessageId)<input type="hidden" name="message_id" value="{{ $activeMessageId }}">@endif

            <div class="col-12 col-lg-3">
                <label class="small text-secondary">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control sc-input" placeholder="Plot, Block, Phase, Dealer, Phone, Remarks...">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Project</label>
                <select name="project" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All Projects</option>
                    @foreach($filterOptions['projects'] as $opt)
                        <option value="{{ $opt }}" {{ request('project') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Phase</label>
                <select name="phase" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All Phases</option>
                    @foreach($filterOptions['phases'] as $opt)
                        <option value="{{ $opt }}" {{ request('phase') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-1">
                <label class="small text-secondary">Block</label>
                <select name="block" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach($filterOptions['blocks'] as $opt)
                        <option value="{{ $opt }}" {{ request('block') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Size</label>
                <select name="size" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All Sizes</option>
                    @foreach($filterOptions['sizes'] as $opt)
                        <option value="{{ $opt }}" {{ request('size') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Dealer</label>
                <select name="dealer" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All Dealers</option>
                    @foreach($filterOptions['dealers'] as $opt)
                        <option value="{{ $opt }}" {{ request('dealer') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2 col-lg-2">
                <label class="small text-secondary">Demand Min</label>
                <input type="number" step="0.01" name="demand_min" value="{{ request('demand_min') }}" class="form-control sc-input" placeholder="Min">
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <label class="small text-secondary">Demand Max</label>
                <input type="number" step="0.01" name="demand_max" value="{{ request('demand_max') }}" class="form-control sc-input" placeholder="Max">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Date</label>
                <select name="date" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All Dates</option>
                    @foreach($filterOptions['dates'] as $opt)
                        <option value="{{ $opt }}" {{ request('date') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Review Status</label>
                <select name="review_status" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach(['Extracted', 'Needs Review', 'Verified'] as $rs)
                        <option value="{{ $rs }}" {{ request('review_status') === $rs ? 'selected' : '' }}>{{ $rs }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="small text-secondary">Conversion Status</label>
                <select name="conversion_status" class="form-select sc-select" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach(['Not Converted', 'Converted', 'Failed'] as $cs)
                        <option value="{{ $cs }}" {{ request('conversion_status') === $cs ? 'selected' : '' }}>{{ $cs }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-gold btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.scraper.index') }}" class="btn btn-dark-outline btn-sm">Reset</a>
            </div>
        </form>

        <!-- BULK ACTION TOOLBAR -->
        <div class="sc-bulk-bar mb-3" id="scraperBulkBar">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill" id="scraperSelectedCount">0 selected</span>
                <span class="small text-light fw-semibold">Bulk Scraper Actions</span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-gold btn-sm" onclick="openBulkConvertModal()">
                    <i class="fa-solid fa-boxes-stacked me-1"></i> Convert Selected to Inventory Bank
                </button>
                <button type="button" class="btn btn-dark-outline btn-sm" onclick="verifySelectedRows()">
                    <i class="fa-solid fa-check-double me-1 text-success"></i> Mark as Reviewed
                </button>
                <button type="button" class="btn btn-dark-outline btn-sm" onclick="exportSelectedScraperCsv()">
                    <i class="fa-solid fa-download me-1 text-info"></i> Export Selected
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteSelectedRows()">
                    <i class="fa-solid fa-trash me-1"></i> Delete Selected
                </button>
            </div>
        </div>

        <!-- TABLE -->
        <div class="sc-table-scroll">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th class="text-center"><input type="checkbox" class="sc-checkbox" id="selectAllExtracted"></th>
                        <th>#</th>
                        <th>Date Received</th>
                        <th>Project</th>
                        <th>Phase</th>
                        <th>Block</th>
                        <th>Plot Number</th>
                        <th>Size</th>
                        <th>Property Type</th>
                        <th>Demand</th>
                        <th>Corner / Facing</th>
                        <th>Possession</th>
                        <th>NDC</th>
                        <th>Dealer Name</th>
                        <th>Dealer Phone</th>
                        <th>Remarks</th>
                        <th>Confidence</th>
                        <th>Review Status</th>
                        <th>Inventory Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($savedProperties as $row)
                        @php
                            $uncertain = $row->uncertain_fields ?? [];
                            $dupWarn = $duplicateWarnings[$row->id] ?? null;
                            $rowJson = [
                                'id' => $row->id,
                                'date_received' => $row->date_received,
                                'project' => $row->project,
                                'phase' => $row->phase,
                                'block' => $row->block,
                                'plot_number' => $row->plot_number,
                                'property_pair' => $row->property_pair,
                                'size' => $row->size,
                                'property_type' => $row->property_type,
                                'demand' => $row->demand !== null ? (float)$row->demand : null,
                                'demand_unit' => $row->demand_unit ?: 'Lac',
                                'corner_road' => implode(' ', array_filter([$row->corner, $row->facing, $row->road_width])),
                                'possession' => $row->possession,
                                'ndc_status' => $row->ndc_status,
                                'transfer_status' => $row->transfer_status,
                                'documents' => $row->documents,
                                'dealer_name' => $row->dealer_name,
                                'dealer_phone' => $row->dealer_phone,
                                'estate_agency' => $row->estate_agency,
                                'remarks' => $row->remarks,
                                'source_line' => $row->source_line,
                                'raw_message' => $row->message?->raw_message,
                                'extraction_confidence' => $row->extraction_confidence,
                                'extraction_status' => $row->extraction_status,
                                'inventory_conversion_status' => $row->inventory_conversion_status,
                                'inventory_property_id' => $row->inventory_property_id,
                                'duplicate_warning' => $dupWarn,
                                'uncertain_fields' => $uncertain,
                            ];
                        @endphp
                        <tr data-row-id="{{ $row->id }}"
                            data-row='@json($rowJson)'
                            onclick="openRecordDetailModal(event, this)">
                            <td class="text-center" onclick="event.stopPropagation()">
                                <input type="checkbox" class="sc-checkbox extracted-row-cb" value="{{ $row->id }}">
                            </td>
                            <td class="text-secondary fw-semibold">{{ $row->id }}</td>
                            <td>{{ $row->date_received ?: '-' }}</td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input" data-field="project" value="{{ $row->project ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input {{ in_array('phase', $uncertain) ? 'uncertain' : '' }}" data-field="phase" value="{{ $row->phase ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input sc-cell-sm {{ in_array('block', $uncertain) ? 'uncertain' : '' }}" data-field="block" value="{{ $row->block ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()">
                                <input type="text" class="sc-cell-input {{ in_array('plot_number', $uncertain) ? 'uncertain' : '' }}" data-field="plot_number" value="{{ $row->plot_number ?? '' }}" placeholder="-">
                                @if($dupWarn)
                                    <div class="text-warning" style="font-size:0.68rem;" title="{{ $dupWarn }}"><i class="fa-solid fa-triangle-exclamation"></i> Possible Duplicate</div>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input" data-field="size" value="{{ $row->size ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()">
                                <select class="sc-cell-input" data-field="property_type">
                                    @foreach(['Residential', 'Commercial', 'Unknown'] as $pt)
                                        <option value="{{ $pt }}" {{ $row->property_type === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <div class="d-flex gap-1">
                                    <input type="text" class="sc-cell-input sc-cell-sm {{ in_array('demand', $uncertain) ? 'uncertain' : '' }}" data-field="demand" value="{{ $row->demand !== null ? (float)$row->demand : '' }}" placeholder="-">
                                    <span class="small text-warning align-self-center">{{ $row->demand_unit ?: '' }}</span>
                                </div>
                            </td>
                            <td>{{ implode(', ', array_filter([$row->corner, $row->facing, $row->road_width])) ?: '-' }}</td>
                            <td>{{ $row->possession ?: 'Unknown' }}</td>
                            <td>{{ $row->ndc_status ?: 'Unknown' }}</td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input {{ in_array('dealer_name', $uncertain) ? 'uncertain' : '' }}" data-field="dealer_name" value="{{ $row->dealer_name ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input {{ in_array('dealer_phone', $uncertain) ? 'uncertain' : '' }}" data-field="dealer_phone" value="{{ $row->dealer_phone ?? '' }}" placeholder="-"></td>
                            <td onclick="event.stopPropagation()"><input type="text" class="sc-cell-input" data-field="remarks" value="{{ $row->remarks ?? '' }}" placeholder="-"></td>
                            <td>
                                @php
                                    $confColor = $row->extraction_confidence === 'High' ? 'success' : ($row->extraction_confidence === 'Medium' ? 'warning' : 'danger');
                                @endphp
                                <span class="badge bg-{{ $confColor }} bg-opacity-25 text-{{ $confColor }} border border-{{ $confColor }}">
                                    {{ $row->extraction_confidence }} ({{ $row->confidence_score }}%)
                                </span>
                            </td>
                            <td>
                                @if($row->is_verified || $row->extraction_status === 'Verified')
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success">Verified</span>
                                @elseif($row->extraction_status === 'Needs Review')
                                    <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Needs Review</span>
                                @else
                                    <span class="badge bg-info bg-opacity-25 text-info border border-info">Extracted</span>
                                @endif
                            </td>
                            <td>
                                @if($row->inventory_conversion_status === 'Converted' && $row->inventory_property_id)
                                    <span class="badge bg-success text-dark fw-bold">
                                        <i class="fa-solid fa-check-circle me-1"></i>Converted (#{{ $row->inventory_property_id }})
                                    </span>
                                @elseif($row->inventory_conversion_status === 'Failed')
                                    <span class="badge bg-danger bg-opacity-25 text-danger border border-danger" title="{{ $row->conversion_error }}">Failed</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary">Not Converted</span>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation()">
                                @if($row->inventory_conversion_status === 'Converted' && $row->inventory_property_id)
                                    <span class="small text-success fw-semibold">Already Added to Inventory Bank</span>
                                @else
                                    <button type="button" class="btn btn-gold btn-sm py-1 px-2" onclick="openSingleConvertModal({{ $row->id }})">
                                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i>
                                        {{ $row->inventory_conversion_status === 'Failed' ? 'Retry Convert' : 'Convert to Inventory Bank' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="20" class="text-center py-5 text-secondary">
                                No saved scraper records found. Paste dealer WhatsApp messages above and click <strong>Extract &amp; Save Data</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="small text-secondary">
                Showing {{ $savedProperties->firstItem() ?? 0 }} to {{ $savedProperties->lastItem() ?? 0 }} of {{ number_format($savedProperties->total()) }} saved records
            </div>
            <div>{{ $savedProperties->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>

    <!-- C. MESSAGE HISTORY -->
    <div class="sc-card">
        <h6 class="fw-bold text-warning mb-3"><i class="fa-solid fa-clock-rotate-left me-2"></i>Imported WhatsApp Message History</h6>
        <div class="table-responsive">
            <table class="table table-dark table-sm align-middle mb-0" style="font-size:0.8rem;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Imported</th>
                        <th>Dealer</th>
                        <th>Raw Message</th>
                        <th>Extracted</th>
                        <th>Converted</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historyMessages as $msg)
                        <tr>
                            <td>#{{ $msg->id }}</td>
                            <td class="text-nowrap">{{ $msg->created_at->format('d M Y, h:i A') }}</td>
                            <td>{{ $msg->dealer_name ?: '-' }} <span class="text-secondary small">{{ $msg->dealer_phone }}</span></td>
                            <td style="max-width:340px;" class="text-truncate">{{ \Illuminate\Support\Str::limit($msg->raw_message, 90) }}</td>
                            <td><span class="badge bg-warning text-dark">{{ $msg->extracted_count }}</span></td>
                            <td><span class="badge bg-success bg-opacity-25 text-success border border-success">{{ $msg->saved_inventory_count }}</span></td>
                            <td><span class="badge bg-secondary bg-opacity-25 text-warning">{{ $msg->status }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.scraper.index', ['message_id' => $msg->id]) }}" class="btn btn-dark-outline btn-sm">Open</a>
                                <form method="POST" action="{{ route('admin.scraper.re_extract', $msg->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-dark-outline btn-sm" title="Re-extract"><i class="fa-solid fa-rotate"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-3 text-secondary">No messages imported yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $historyMessages->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

<!-- INDIVIDUAL RECORD DETAIL MODAL -->
<div class="modal fade" id="recordDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background:#0d121c; border:1px solid #293548; color:#f1f5f9;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-warning" id="recordDetailTitle">Extracted Record Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="recordDetailBody"></div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- INDIVIDUAL CONVERT TO INVENTORY BANK PREVIEW MODAL -->
<div class="modal fade" id="singleConvertModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="background:#0d121c; border:1px solid #293548; color:#f1f5f9;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-warning">Convert to Inventory Bank — Preview &amp; Confirm</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="scConvId">
                <div id="scConvDupAlert" class="alert alert-warning py-2 small" style="display:none;"></div>
                <div class="row g-2">
                    <div class="col-md-4"><label class="small text-secondary">Phase</label><input type="text" id="scConvPhase" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Block</label><input type="text" id="scConvBlock" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Plot No.</label><input type="text" id="scConvPlot" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Demand</label><input type="number" step="0.01" id="scConvDemand" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Unit</label><select id="scConvUnit" class="form-select sc-select"><option value="Lac">Lac</option><option value="Crore">Crore</option></select></div>
                    <div class="col-md-4"><label class="small text-secondary">Size</label><input type="text" id="scConvSize" class="form-control sc-input"></div>
                    <div class="col-md-6"><label class="small text-secondary">Corner / Facing / Road</label><input type="text" id="scConvCorner" class="form-control sc-input"></div>
                    <div class="col-md-6"><label class="small text-secondary">Property Type</label><input type="text" id="scConvType" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Dealer Name</label><input type="text" id="scConvDealer" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Dealer Phone</label><input type="text" id="scConvPhone" class="form-control sc-input"></div>
                    <div class="col-md-4"><label class="small text-secondary">Estate / Agency</label><input type="text" id="scConvEstate" class="form-control sc-input"></div>
                    <div class="col-12"><label class="small text-secondary">Remarks</label><textarea id="scConvRemarks" rows="2" class="form-control sc-input"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold" id="confirmSingleConvertBtn" onclick="submitSingleConvert()">Confirm Conversion</button>
            </div>
        </div>
    </div>
</div>

<!-- BULK CONVERT PREVIEW MODAL -->
<div class="modal fade" id="bulkConvertPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background:#0d121c; border:1px solid #293548; color:#f1f5f9;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-warning">Bulk Convert to Inventory Bank — Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-2">
                    Review selected records below. Uncheck any record to exclude it. One failed property will never affect other eligible records.
                </p>
                <div class="form-check mb-3">
                    <input class="form-check-input sc-checkbox" type="checkbox" id="bulkSkipDupCheck">
                    <label class="form-check-label small text-light" for="bulkSkipDupCheck">
                        Skip exact same-dealer duplicates automatically
                    </label>
                </div>
                <div class="table-responsive border border-secondary border-opacity-25 rounded-3" style="max-height:320px;">
                    <table class="table table-dark table-sm mb-0" style="font-size:0.78rem;">
                        <thead>
                            <tr>
                                <th>Include</th>
                                <th>Phase / Block</th>
                                <th>Plot No.</th>
                                <th>Size</th>
                                <th>Demand</th>
                                <th>Dealer</th>
                                <th>Flags / Warnings</th>
                            </tr>
                        </thead>
                        <tbody id="bulkPreviewTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold" id="confirmBulkConvertBtn" onclick="submitBulkConvert()">Confirm Bulk Conversion</button>
            </div>
        </div>
    </div>
</div>

<!-- ADD MANUAL RECORD MODAL -->
<div class="modal fade" id="addManualRowModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:#0d121c; border:1px solid #293548; color:#f1f5f9;">
            <form method="POST" action="{{ route('admin.scraper.add_row') }}">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-warning">Add Property Record to Data Scraper</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-6"><label class="small">Project</label><input type="text" name="project" value="DHA" class="form-control sc-input"></div>
                        <div class="col-6"><label class="small">Phase</label><input type="text" name="phase" placeholder="Phase 8" class="form-control sc-input"></div>
                        <div class="col-4"><label class="small">Block</label><input type="text" name="block" placeholder="T" class="form-control sc-input"></div>
                        <div class="col-8"><label class="small">Plot Number</label><input type="text" name="plot_number" placeholder="3677/9" class="form-control sc-input"></div>
                        <div class="col-6"><label class="small">Size</label><input type="text" name="size" placeholder="1 Kanal" class="form-control sc-input"></div>
                        <div class="col-3"><label class="small">Demand</label><input type="number" step="0.01" name="demand" class="form-control sc-input"></div>
                        <div class="col-3"><label class="small">Unit</label><select name="demand_unit" class="form-select sc-select"><option value="Lac">Lac</option><option value="Crore">Crore</option></select></div>
                        <div class="col-6"><label class="small">Dealer Name</label><input type="text" name="dealer_name" class="form-control sc-input"></div>
                        <div class="col-6"><label class="small">Dealer Phone</label><input type="text" name="dealer_phone" class="form-control sc-input"></div>
                        <div class="col-12"><label class="small">Remarks</label><input type="text" name="remarks" class="form-control sc-input"></div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-dark-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function getSelectedRowIds() {
        return Array.from(document.querySelectorAll('.extracted-row-cb:checked')).map(cb => Number(cb.value));
    }

    function updateBulkBar() {
        const count = getSelectedRowIds().length;
        document.getElementById('scraperSelectedCount').textContent = `${count} selected`;
        document.getElementById('scraperBulkBar').classList.toggle('active', count > 0);
    }

    document.getElementById('selectAllExtracted')?.addEventListener('change', function () {
        document.querySelectorAll('.extracted-row-cb').forEach(cb => cb.checked = this.checked);
        updateBulkBar();
    });
    document.querySelectorAll('.extracted-row-cb').forEach(cb => cb.addEventListener('change', updateBulkBar));

    document.querySelectorAll('tr[data-row-id] .sc-cell-input').forEach(el => {
        el.addEventListener('change', async function () {
            const tr = this.closest('tr[data-row-id]');
            const id = tr.dataset.rowId;
            const field = this.dataset.field;
            if (!field) return;
            const payload = {};
            payload[field] = this.value;
            const res = await fetch(`{{ url('/admin/data-scraper/rows') }}/${id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(payload)
            });
            if (res.ok) this.classList.remove('uncertain');
        });
    });

    function openRecordDetailModal(event, tr) {
        if (event.target.closest('input, select, button, a')) return;
        const d = JSON.parse(tr.dataset.row);
        document.getElementById('recordDetailTitle').textContent = `Record #${d.id} — ${d.project || 'DHA'} ${d.phase || ''} ${d.block || ''} ${d.plot_number || ''}`;
        document.getElementById('recordDetailBody').innerHTML = `
            <div class="row g-2 mb-3">
                <div class="col-md-4"><div class="p-2 rounded bg-dark border border-secondary border-opacity-25"><small class="text-secondary d-block">Dealer</small><strong>${esc(d.dealer_name || '-')}</strong> (${esc(d.dealer_phone || '-')})</div></div>
                <div class="col-md-4"><div class="p-2 rounded bg-dark border border-secondary border-opacity-25"><small class="text-secondary d-block">Demand / Size</small><strong>${d.demand ?? '-'} ${esc(d.demand_unit || '')}</strong> • ${esc(d.size || '-')}</div></div>
                <div class="col-md-4"><div class="p-2 rounded bg-dark border border-secondary border-opacity-25"><small class="text-secondary d-block">Confidence / Status</small><strong>${esc(d.extraction_confidence)}</strong> • ${esc(d.inventory_conversion_status)}</div></div>
            </div>
            <div class="p-3 rounded" style="background:#080b12; border:1px solid #1f293b;">
                <div class="small text-warning fw-bold mb-1">Original WhatsApp Message</div>
                <pre class="mb-0 text-light" style="white-space:pre-wrap; font-size:0.82rem;">${esc(d.raw_message || d.source_line || 'N/A')}</pre>
            </div>`;
        new bootstrap.Modal(document.getElementById('recordDetailModal')).show();
    }

    function openSingleConvertModal(id) {
        const tr = document.querySelector(`tr[data-row-id="${id}"]`);
        const d = JSON.parse(tr.dataset.row);
        document.getElementById('scConvId').value = d.id;
        document.getElementById('scConvPhase').value = d.phase || '';
        document.getElementById('scConvBlock').value = d.block || '';
        document.getElementById('scConvPlot').value = d.plot_number || '';
        document.getElementById('scConvDemand').value = d.demand ?? '';
        document.getElementById('scConvUnit').value = d.demand_unit || 'Lac';
        document.getElementById('scConvSize').value = d.size || '';
        document.getElementById('scConvCorner').value = d.corner_road || '';
        document.getElementById('scConvType').value = d.property_type || 'Residential';
        document.getElementById('scConvDealer').value = d.dealer_name || '';
        document.getElementById('scConvPhone').value = d.dealer_phone || '';
        document.getElementById('scConvEstate').value = d.estate_agency || '';
        document.getElementById('scConvRemarks').value = d.remarks || '';
        const dupEl = document.getElementById('scConvDupAlert');
        if (d.duplicate_warning) {
            dupEl.textContent = d.duplicate_warning;
            dupEl.style.display = 'block';
        } else {
            dupEl.style.display = 'none';
        }
        new bootstrap.Modal(document.getElementById('singleConvertModal')).show();
    }

    async function submitSingleConvert() {
        const id = document.getElementById('scConvId').value;
        const btn = document.getElementById('confirmSingleConvertBtn');
        btn.disabled = true;
        try {
            const res = await fetch(`{{ url('/admin/data-scraper/rows') }}/${id}/convert-inventory`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    phase: document.getElementById('scConvPhase').value,
                    block: document.getElementById('scConvBlock').value,
                    plot_number: document.getElementById('scConvPlot').value,
                    demand: document.getElementById('scConvDemand').value || null,
                    demand_unit: document.getElementById('scConvUnit').value,
                    size: document.getElementById('scConvSize').value,
                    corner_road: document.getElementById('scConvCorner').value,
                    property_type: document.getElementById('scConvType').value,
                    dealer_name: document.getElementById('scConvDealer').value,
                    dealer_phone: document.getElementById('scConvPhone').value,
                    estate_agency: document.getElementById('scConvEstate').value,
                    remarks: document.getElementById('scConvRemarks').value,
                })
            });
            const data = await res.json();
            alert(data.message);
            window.location.reload();
        } finally {
            btn.disabled = false;
        }
    }

    function openBulkConvertModal() {
        const ids = getSelectedRowIds();
        if (!ids.length) return;
        const tbody = document.getElementById('bulkPreviewTbody');
        tbody.innerHTML = '';

        ids.forEach(id => {
            const tr = document.querySelector(`tr[data-row-id="${id}"]`);
            const d = JSON.parse(tr.dataset.row);
            const flags = [];
            if (d.inventory_conversion_status === 'Converted') flags.push('<span class="badge bg-info">Already Converted</span>');
            if (d.duplicate_warning) flags.push(`<span class="badge bg-warning text-dark">${esc(d.duplicate_warning)}</span>`);
            if ((d.uncertain_fields || []).length > 0) flags.push(`<span class="badge bg-danger">Incomplete: ${esc(d.uncertain_fields.join(', '))}</span>`);

            tbody.innerHTML += `
                <tr>
                    <td><input type="checkbox" class="sc-checkbox bulk-include-cb" value="${d.id}" ${d.inventory_conversion_status === 'Converted' ? '' : 'checked'}></td>
                    <td>${esc(d.phase || '-')} / ${esc(d.block || '-')}</td>
                    <td class="fw-bold text-white">${esc(d.plot_number || '-')}</td>
                    <td>${esc(d.size || '-')}</td>
                    <td class="text-warning">${d.demand ?? '-'} ${esc(d.demand_unit || '')}</td>
                    <td>${esc(d.dealer_name || '-')}</td>
                    <td>${flags.join(' ') || '<span class="badge bg-success">Ready</span>'}</td>
                </tr>`;
        });

        new bootstrap.Modal(document.getElementById('bulkConvertPreviewModal')).show();
    }

    async function submitBulkConvert() {
        const ids = Array.from(document.querySelectorAll('.bulk-include-cb:checked')).map(cb => Number(cb.value));
        if (!ids.length) { alert('No records included for conversion.'); return; }

        const res = await fetch("{{ route('admin.scraper.save_to_inventory') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
                ids,
                skip_duplicates: document.getElementById('bulkSkipDupCheck').checked
            })
        });
        const data = await res.json();
        alert(`Bulk Conversion Summary:\n- ${data.selected_count} selected\n- ${data.converted_count} successfully converted\n- ${data.already_converted_count} already converted\n- ${data.duplicate_skipped_count} duplicates skipped\n- ${data.failed_count} failed`);
        window.location.reload();
    }

    async function verifySelectedRows() {
        const ids = getSelectedRowIds();
        if (!ids.length) return;
        await fetch("{{ route('admin.scraper.verify_rows') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ ids })
        });
        window.location.reload();
    }

    async function deleteSelectedRows() {
        const ids = getSelectedRowIds();
        if (!ids.length || !confirm(`Delete ${ids.length} saved scraper record(s)?`)) return;
        await fetch("{{ route('admin.scraper.delete_rows') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ ids })
        });
        window.location.reload();
    }

    function exportSelectedScraperCsv() {
        const ids = getSelectedRowIds();
        if (!ids.length) return;
        window.location.href = `{{ route('admin.scraper.export') }}?ids=${ids.join(',')}`;
    }

    function loadSampleScraperText() {
        document.getElementById('rawMessagesInput').value =
`Phase 8
1. T (3 kanal 17marla Tow side open) @ 3250 Lac
2. V 1244+45 @ 1150 Lac
Block D
320 1K Corner Park Facing @ 5.75 Cr
480 @ 400 Lac
🌎 Muhammad Ateeq
+92 321 473 9748
----------
Phase 6
Y 2568+2569 @ 950Lacs
Y_5252 10M @ 65Lacs | T_3677/9 = 225lac
Ch Husnain
03215268577`;
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' })[m]);
    }
</script>
@endpush
