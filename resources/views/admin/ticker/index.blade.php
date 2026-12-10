@extends('layouts.admin')

@section('title', 'Google Sheets Live Ticker Settings')
@section('page_title', 'Google Sheets Live Ticker & Slideshow')
@section('page_subtitle', 'Configure live spreadsheet synchronization, playback speed, transitions, and slide visibility')

@section('content')
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 py-3 mb-4 rounded-3" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- TOP STATUS & QUICK ACTIONS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-label">Sync Status</div>
                <div class="fs-4 fw-bold mt-1 {{ $setting->last_sync_status === 'success' ? 'text-success' : ($setting->last_sync_status === 'error' ? 'text-danger' : 'text-warning') }}">
                    {{ strtoupper($setting->last_sync_status) }}
                </div>
                <div class="stat-sub"><i class="fa-solid fa-rotate text-info me-1"></i> {{ $setting->last_synced_at ? $setting->last_synced_at->diffForHumans() : 'Not synced yet' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-label">Active Worksheet</div>
                <div class="fs-5 fw-bold text-white mt-1 text-truncate">{{ $setting->worksheet_name }}</div>
                <div class="stat-sub"><i class="fa-solid fa-table-columns text-primary me-1"></i> {{ count($setting->detected_tabs ?? []) }} Tabs Detected</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-label">Synced Rows</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ number_format($setting->last_synced_count) }}</div>
                <div class="stat-sub"><i class="fa-solid fa-layer-group text-info me-1"></i> {{ number_format($enabledCount) }} Enabled</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card d-flex flex-column justify-content-between">
                <div class="stat-label">Live Display &amp; Sync</div>
                <div class="d-flex gap-2 mt-2 flex-wrap">
                    <form action="{{ route('admin.ticker.sync') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">
                            <i class="fa-solid fa-rotate me-1"></i> Sync Now
                        </button>
                    </form>
                    <a href="{{ route('ticker.show') }}" target="_blank" class="btn btn-outline-success btn-sm fw-bold">
                        <i class="fa-solid fa-tv me-1"></i> Preview
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if($setting->last_sync_error)
        <div class="admin-card mb-4 border-danger" style="background: rgba(127, 29, 29, 0.25);">
            <div class="fw-bold text-danger mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Last Synchronization Error</div>
            <div class="small text-light font-monospace">{{ $setting->last_sync_error }}</div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- CONFIGURATION FORM -->
        <div class="col-lg-7">
            <div class="admin-card h-100">
                <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-sliders text-info me-2"></i>Spreadsheet &amp; Slideshow Configuration</h5>
                <form action="{{ route('admin.ticker.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Google Spreadsheet ID or URL</label>
                        <input type="text" name="spreadsheet_id" class="form-control bg-dark border-secondary text-white font-monospace" value="{{ old('spreadsheet_id', $setting->spreadsheet_id) }}" required>
                        <div class="form-text text-secondary small">Paste either the full Google Sheets URL or the Spreadsheet ID.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Worksheet / Tab Name</label>
                            @if(!empty($setting->detected_tabs))
                                <select name="worksheet_name" class="form-select bg-dark border-secondary text-white fw-semibold">
                                    @foreach($setting->detected_tabs as $tab)
                                        <option value="{{ $tab['name'] }}" {{ $setting->worksheet_name === $tab['name'] ? 'selected' : '' }}>
                                            {{ $tab['name'] }} (gid: {{ $tab['gid'] }})
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="worksheet_name" class="form-control bg-dark border-secondary text-white" value="{{ old('worksheet_name', $setting->worksheet_name) }}" required>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Transition Effect</label>
                            <select name="transition_effect" class="form-select bg-dark border-secondary text-white">
                                <option value="fade" {{ $setting->transition_effect === 'fade' ? 'selected' : '' }}>Smooth Fade</option>
                                <option value="slide" {{ $setting->transition_effect === 'slide' ? 'selected' : '' }}>Horizontal Slide</option>
                                <option value="zoom" {{ $setting->transition_effect === 'zoom' ? 'selected' : '' }}>Subtle Zoom</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Slide Duration (sec)</label>
                            <input type="number" min="3" max="120" name="slide_duration_seconds" class="form-control bg-dark border-secondary text-white" value="{{ old('slide_duration_seconds', $setting->slide_duration_seconds) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Sync Interval (sec)</label>
                            <input type="number" min="15" max="600" name="sync_interval_seconds" class="form-control bg-dark border-secondary text-white" value="{{ old('sync_interval_seconds', $setting->sync_interval_seconds) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Max Slides (0 = All)</label>
                            <input type="number" min="0" max="10000" name="max_slides" class="form-control bg-dark border-secondary text-white" value="{{ old('max_slides', $setting->max_slides) }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Optional Webhook Secret (Google Apps Script)</label>
                        <input type="text" name="webhook_secret" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="Leave blank or set a secret token" value="{{ old('webhook_secret', $setting->webhook_secret) }}">
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="autoPlaySwitch" name="auto_play" value="1" {{ $setting->auto_play ? 'checked' : '' }}>
                        <label class="form-check-label text-white fw-semibold" for="autoPlaySwitch">Enable Automatic Slideshow Playback</label>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-success fw-bold px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save &amp; Sync Spreadsheet
                        </button>
                        <a href="{{ route('ticker.tv') }}" target="_blank" class="btn btn-outline-info fw-semibold px-3">
                            <i class="fa-solid fa-expand me-1"></i> Open TV Fullscreen
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- DETECTED HEADERS & GOOGLE API SETUP -->
        <div class="col-lg-5">
            <div class="admin-card h-100">
                <h5 class="fw-bold text-white mb-3"><i class="fa-solid fa-key text-warning me-2"></i>Detected Schema &amp; API Auth</h5>

                <div class="mb-3">
                    <div class="small fw-bold text-secondary text-uppercase mb-2">Detected Column Headers</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($setting->detected_headers ?? [] as $header)
                            <span class="badge badge-subtle-info">{{ $header }}</span>
                        @empty
                            <span class="text-secondary small">Click Sync Now to inspect headers.</span>
                        @endforelse
                    </div>
                </div>

                <hr class="border-secondary">

                <div class="small text-secondary">
                    <div class="fw-bold text-white mb-1"><i class="fa-brands fa-google me-1 text-primary"></i> Google Sheets API Setup (For Private Sheets)</div>
                    <ol class="ps-3 mb-3">
                        <li>Enable <strong>Google Sheets API</strong> in Google Cloud Console.</li>
                        <li>Create a <strong>Service Account</strong> and download its JSON key to <code>storage/app/google/service-account.json</code>.</li>
                        <li>Share your spreadsheet with the Service Account email (Viewer access).</li>
                        <li>Set <code>GOOGLE_SHEETS_CREDENTIALS_PATH</code> in <code>.env</code>.</li>
                    </ol>
                    <div class="fw-bold text-white mb-1"><i class="fa-solid fa-bolt me-1 text-warning"></i> Instant Webhook Endpoint</div>
                    <code class="d-block p-2 rounded bg-dark border border-secondary text-info">POST {{ url('/api/v1/ticker/webhook') }}</code>
                </div>
            </div>
        </div>
    </div>

    <!-- INDIVIDUAL SLIDE MANAGEMENT TABLE -->
    <div class="admin-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h5 class="fw-bold text-white mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Synced Slides ({{ $slides->total() }})</h5>
                <div class="small text-secondary">Enable or disable individual slides without modifying the Google Spreadsheet</div>
            </div>
            <form method="GET" action="{{ route('admin.ticker.index') }}" class="d-flex gap-2">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="Search phase, block, plot...">
                <button type="submit" class="btn btn-outline-light btn-sm">Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-3">
                <thead>
                    <tr>
                        <th>Row</th>
                        <th>Slide Headline</th>
                        <th>Details</th>
                        <th>Metric</th>
                        <th>Status Badge</th>
                        <th>Visibility</th>
                        <th class="text-end">Toggle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($slides as $slide)
                        <tr>
                            <td><code class="text-info">#{{ $slide->row_number }}</code></td>
                            <td class="fw-bold text-white">{{ $slide->title }}</td>
                            <td class="small text-secondary">{{ $slide->subtitle ?? '—' }}</td>
                            <td class="fw-bold text-success">{{ $slide->primary_metric ?? '—' }}</td>
                            <td>
                                @if($slide->badge_text)
                                    <span class="badge badge-subtle-primary">{{ $slide->badge_text }}</span>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                @if($slide->is_enabled)
                                    <span class="badge badge-subtle-success">Enabled</span>
                                @else
                                    <span class="badge badge-subtle-danger">Disabled</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.ticker.slides.toggle', $slide->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $slide->is_enabled ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $slide->is_enabled ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">No slides synchronized yet. Click <strong>Sync Now</strong> above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $slides->links('pagination::bootstrap-5') }}
    </div>
@endsection
