<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Property Ticker &amp; Slideshow — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-deep: #060a14;
            --bg-surface: #0f172a;
            --bg-card: rgba(20, 30, 51, 0.88);
            --border-subtle: rgba(148, 163, 184, 0.16);
            --accent-blue: #38bdf8;
            --accent-emerald: #10b981;
            --accent-gold: #f59e0b;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at 12% 15%, rgba(2, 132, 199, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(16, 185, 129, 0.12) 0%, transparent 45%),
                linear-gradient(160deg, #050811 0%, #0b1222 55%, #070b14 100%);
            color: #f8fafc;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Top Digital Board Bar */
        .ticker-topbar {
            background: rgba(7, 11, 20, 0.85);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .live-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #34d399;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 0.45; transform: scale(0.85); }
            50% { opacity: 1; transform: scale(1.2); }
        }
        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            animation: pulseDot 1.6s infinite ease-in-out;
        }
        .control-btn {
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid var(--border-subtle);
            color: #e2e8f0;
            border-radius: 10px;
            padding: 7px 13px;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
        }
        .control-btn:hover {
            background: rgba(56, 189, 248, 0.16);
            border-color: rgba(56, 189, 248, 0.45);
            color: #fff;
        }
        .control-btn.active {
            background: rgba(2, 132, 199, 0.25);
            border-color: #38bdf8;
            color: #38bdf8;
        }

        /* Main Stage */
        .ticker-stage {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 24px;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }

        /* Slide Card */
        .slide-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 26px;
            padding: clamp(22px, 3.5vw, 44px);
            box-shadow: 0 30px 70px -20px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: border-color 0.2s ease, transform 0.2s ease;
        }
        .slide-card:hover {
            border-color: rgba(56, 189, 248, 0.45);
        }
        .slide-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0284c7, #10b981, #f59e0b);
        }

        /* Transition Animations */
        .anim-fade { animation: animFade 0.45s ease both; }
        .anim-slide { animation: animSlide 0.45s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .anim-zoom { animation: animZoom 0.42s cubic-bezier(0.22, 1, 0.36, 1) both; }
        @keyframes animFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes animSlide { from { opacity: 0; transform: translateX(36px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes animZoom { from { opacity: 0; transform: scale(0.96); } to { opacity: 1; transform: scale(1); } }

        .slide-title {
            font-size: clamp(1.65rem, 3.4vw, 3rem);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .metric-box {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.16), rgba(2, 132, 199, 0.14));
            border: 1px solid rgba(52, 211, 153, 0.35);
            border-radius: 18px;
            padding: 16px 24px;
            text-align: right;
            min-width: 190px;
        }
        .metric-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94a3b8;
            font-weight: 700;
        }
        .metric-value {
            font-size: clamp(1.5rem, 2.6vw, 2.35rem);
            font-weight: 800;
            color: #34d399;
            line-height: 1.1;
        }

        /* Organized Info Fields Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin-top: 26px;
        }
        .info-tile {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 14px;
            padding: 14px 16px;
        }
        .info-tile-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 5px;
        }
        .info-tile-value {
            font-size: clamp(0.95rem, 1.3vw, 1.15rem);
            font-weight: 700;
            color: #f1f5f9;
            word-break: break-word;
        }

        /* Progress Bar & Strip */
        .slide-progress-track {
            height: 4px;
            background: rgba(148, 163, 184, 0.16);
            border-radius: 999px;
            overflow: hidden;
            margin-top: 22px;
        }
        .slide-progress-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #38bdf8, #10b981);
            transition: width 0.2s linear;
        }
        .mini-strip {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 14px 2px 4px;
        }
        .mini-strip::-webkit-scrollbar { height: 4px; }
        .mini-strip::-webkit-scrollbar-thumb { background: #334155; border-radius: 999px; }
        .mini-chip {
            flex: 0 0 auto;
            max-width: 240px;
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 12px;
            padding: 9px 14px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .mini-chip:hover { border-color: #38bdf8; }
        .mini-chip.active {
            background: rgba(2, 132, 199, 0.22);
            border-color: #38bdf8;
        }

        /* Toast */
        .sync-toast {
            position: fixed;
            bottom: 22px;
            right: 22px;
            z-index: 1060;
            background: rgba(16, 185, 129, 0.95);
            color: #fff;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.85rem;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4);
            display: none;
        }

        /* TV Fullscreen adjustments */
        body.tv-mode .ticker-topbar { padding: 10px 32px; }
        body.tv-mode .ticker-stage { max-width: 1720px; padding: 28px 40px; }

        @media (max-width: 767.98px) {
            .ticker-topbar { padding: 10px 14px; }
            .ticker-stage { padding: 14px; }
            .metric-box { width: 100%; text-align: left; }
        }
    </style>
</head>
<body class="{{ $isFullscreenDefault ? 'tv-mode' : '' }}">

    <!-- TOP CONTROL BAR -->
    <header class="ticker-topbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <a href="/" class="text-decoration-none text-white fw-extrabold fs-5 d-flex align-items-center gap-2">
                <i class="fa-solid fa-compass text-info"></i>
                <span>PROPERTY <span class="text-info">CRUISE</span></span>
            </a>
            <span class="live-badge">
                <span class="live-dot"></span>
                Live Board
            </span>
            <span class="badge bg-dark border border-secondary text-light px-3 py-2 rounded-pill" id="worksheetBadge">
                <i class="fa-solid fa-table-columns text-warning me-1"></i>
                {{ $feed['worksheet_name'] ?? 'WEB LIVE TICKER' }}
            </span>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="control-btn" style="cursor: default;">
                <i class="fa-regular fa-clock text-warning"></i>
                <span id="liveClock" class="font-monospace">{{ now()->format('h:i:s A') }}</span>
            </div>

            <div class="control-btn" style="cursor: default;" title="Last synchronized with Google Sheets">
                <i class="fa-solid fa-rotate text-info"></i>
                <span id="lastSyncedLabel">{{ $feed['last_synced_human'] ?? 'Never' }}</span>
            </div>

            <div class="control-btn fw-bold" style="cursor: default;">
                <span id="slideCounterLabel">0 / 0</span>
            </div>

            <button type="button" class="control-btn" onclick="prevSlide()" title="Previous Slide (Left Arrow)">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" class="control-btn active" id="playPauseBtn" onclick="togglePlayPause()" title="Pause / Resume (Space)">
                <i class="fa-solid fa-pause" id="playPauseIcon"></i>
                <span id="playPauseText">Playing</span>
            </button>
            <button type="button" class="control-btn" onclick="nextSlide()" title="Next Slide (Right Arrow)">
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <select id="transitionSelect" class="control-btn" onchange="changeTransition(this.value)" title="Transition Effect">
                <option value="fade" {{ ($feed['transition_effect'] ?? 'fade') === 'fade' ? 'selected' : '' }}>Fade</option>
                <option value="slide" {{ ($feed['transition_effect'] ?? '') === 'slide' ? 'selected' : '' }}>Slide</option>
                <option value="zoom" {{ ($feed['transition_effect'] ?? '') === 'zoom' ? 'selected' : '' }}>Zoom</option>
            </select>

            <button type="button" class="control-btn" onclick="toggleFullscreen()" title="Full-Screen TV Display (F)">
                <i class="fa-solid fa-expand" id="fullscreenIcon"></i>
                <span class="d-none d-md-inline">TV Mode</span>
            </button>

            @auth
                @if(auth()->user()->isSuperAdmin())
                    <a href="/admin/ticker" class="control-btn" title="Ticker Admin Settings">
                        <i class="fa-solid fa-sliders text-warning"></i>
                    </a>
                @endif
            @endauth
        </div>
    </header>

    <!-- MAIN SLIDESHOW STAGE -->
    <main class="ticker-stage">
        <div id="emptyStateBox" class="slide-card text-center py-5 d-none">
            <i class="fa-solid fa-table-list text-info fs-1 mb-3"></i>
            <h3 class="fw-bold text-white">Waiting for Spreadsheet Slides</h3>
            <p class="text-secondary mb-3">No active slides are currently loaded from Google Sheets.</p>
            <button type="button" class="btn btn-info rounded-pill px-4 fw-bold" onclick="pollFeed(true)">
                <i class="fa-solid fa-rotate me-1"></i> Sync Now
            </button>
        </div>

        <div id="activeSlideCard" class="slide-card anim-fade" onclick="openSlideModal()">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div style="flex: 1; min-width: 260px;">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
                        <span id="slideBadgePill" class="badge rounded-pill px-3 py-2 fw-bold text-uppercase" style="font-size: 0.78rem;">Available</span>
                        <span id="slideRowPill" class="badge bg-dark border border-secondary text-secondary rounded-pill px-3 py-2" style="font-size: 0.75rem;">Row #1</span>
                        <span class="text-info small fw-semibold ms-1"><i class="fa-regular fa-hand-pointer me-1"></i> Click card for full details</span>
                    </div>
                    <h1 id="slideTitle" class="slide-title mb-2">Loading live inventory...</h1>
                    <div id="slideSubtitle" class="fs-5 text-secondary fw-medium"></div>
                </div>

                <div id="slideMetricBox" class="metric-box">
                    <div class="metric-label" id="slideMetricLabel">Demand / Price</div>
                    <div class="metric-value" id="slideMetricValue">—</div>
                </div>
            </div>

            <!-- DYNAMIC ORGANIZED INFO TILES -->
            <div id="slideInfoGrid" class="info-grid"></div>

            <!-- PROGRESS BAR -->
            <div class="slide-progress-track">
                <div id="slideProgressBar" class="slide-progress-fill"></div>
            </div>
        </div>

        <!-- INTERACTIVE UPCOMING MINI STRIP -->
        <div id="miniStrip" class="mini-strip"></div>
    </main>

    <!-- DETAIL MODAL -->
    <div class="modal fade" id="slideDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border border-secondary rounded-4 text-white" style="background: #0f172a;">
                <div class="modal-header border-bottom border-secondary py-3 px-4">
                    <div>
                        <span id="modalBadge" class="badge bg-info-subtle text-info rounded-pill px-3 py-1 mb-1">Listing Details</span>
                        <h4 id="modalTitle" class="modal-title fw-extrabold text-white mb-0">Slide Details</h4>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="modalHighlightBanner" class="p-3 rounded-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3);">
                        <div>
                            <div class="small text-uppercase fw-bold text-secondary">Primary Value</div>
                            <div id="modalMetric" class="fs-3 fw-extrabold text-success">—</div>
                        </div>
                        <div id="modalQuickActions" class="d-flex gap-2 flex-wrap"></div>
                    </div>

                    <h6 class="text-uppercase text-secondary fw-bold small mb-3" style="letter-spacing: 0.06em;">
                        <i class="fa-solid fa-layer-group text-info me-1"></i> Complete Spreadsheet Record
                    </h6>
                    <div id="modalFieldsGrid" class="row g-3"></div>
                </div>
                <div class="modal-footer border-top border-secondary py-3 px-4">
                    <button type="button" class="btn btn-outline-light rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Close &amp; Return to Slideshow
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="syncToast" class="sync-toast">
        <i class="fa-solid fa-circle-check me-2"></i> Live Google Sheet updated!
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let feedState = @json($feed);
        let slides = feedState.slides || [];
        let currentIndex = 0;
        let isPlaying = Boolean(feedState.auto_play ?? true);
        let pausedByModal = false;
        let slideDurationMs = Math.max(3000, (feedState.slide_duration_seconds || 8) * 1000);
        let syncIntervalMs = Math.max(15000, (feedState.sync_interval_seconds || 60) * 1000);
        let transitionEffect = feedState.transition_effect || 'fade';
        let progressElapsed = 0;
        let tickTimer = null;
        let pollTimer = null;

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function statusBadgeStyle(status) {
            const s = (status || '').toLowerCase();
            if (s.includes('biana') || s.includes('sold') || s.includes('closed')) {
                return 'background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);';
            }
            if (s.includes('direct')) {
                return 'background: rgba(56, 189, 248, 0.18); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4);';
            }
            if (s.includes('not confirm') || s.includes('pending')) {
                return 'background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4);';
            }
            return 'background: rgba(148, 163, 184, 0.18); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.35);';
        }

        function iconForField(key) {
            const k = key.toLowerCase();
            if (k.includes('date')) return 'fa-regular fa-calendar text-info';
            if (k.includes('phase') || k.includes('block') || k.includes('location')) return 'fa-solid fa-location-dot text-danger';
            if (k.includes('plot') || k.includes('size')) return 'fa-solid fa-ruler-combined text-primary';
            if (k.includes('demand') || k.includes('price') || k.includes('budget')) return 'fa-solid fa-tags text-success';
            if (k.includes('corner') || k.includes('road')) return 'fa-solid fa-road text-warning';
            if (k.includes('estate') || k.includes('company')) return 'fa-solid fa-building text-info';
            if (k.includes('name') || k.includes('team')) return 'fa-solid fa-user-tie text-primary';
            if (k.includes('number') || k.includes('phone') || k.includes('whatapp') || k.includes('whatsapp')) return 'fa-solid fa-phone text-success';
            if (k.includes('remark') || k.includes('note') || k.includes('desc')) return 'fa-solid fa-align-left text-warning';
            return 'fa-solid fa-circle-info text-secondary';
        }

        function formatPhoneForTel(val) {
            let digits = String(val).replace(/[^\d+]/g, '');
            if (/^3\d{9}$/.test(digits)) digits = '+92' + digits;
            return digits;
        }

        function renderFieldValue(key, val) {
            const str = String(val ?? '').trim();
            if (!str) return '—';
            const lowerKey = key.toLowerCase();

            if (/^https?:\/\//i.test(str)) {
                return `<a href="${escapeHtml(str)}" target="_blank" rel="noopener" class="text-info text-decoration-underline" onclick="event.stopPropagation()">${escapeHtml(str)}</a>`;
            }
            if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str)) {
                return `<a href="mailto:${escapeHtml(str)}" class="text-info text-decoration-none" onclick="event.stopPropagation()">${escapeHtml(str)}</a>`;
            }
            if (lowerKey.includes('number') || lowerKey.includes('phone') || lowerKey.includes('mobile') || lowerKey.includes('contact')) {
                const tel = formatPhoneForTel(str);
                if (tel.length >= 7) {
                    return `<a href="tel:${escapeHtml(tel)}" class="text-success text-decoration-none" onclick="event.stopPropagation()"><i class="fa-solid fa-phone me-1"></i>${escapeHtml(tel)}</a>`;
                }
            }
            return escapeHtml(str);
        }

        function renderCurrentSlide() {
            const emptyBox = document.getElementById('emptyStateBox');
            const card = document.getElementById('activeSlideCard');
            const counter = document.getElementById('slideCounterLabel');

            if (!slides || slides.length === 0) {
                emptyBox.classList.remove('d-none');
                card.classList.add('d-none');
                counter.textContent = '0 / 0';
                document.getElementById('miniStrip').innerHTML = '';
                return;
            }

            emptyBox.classList.add('d-none');
            card.classList.remove('d-none');

            if (currentIndex >= slides.length) currentIndex = 0;
            if (currentIndex < 0) currentIndex = slides.length - 1;

            const slide = slides[currentIndex];
            counter.textContent = `${currentIndex + 1} / ${slides.length}`;

            // Trigger transition animation
            card.classList.remove('anim-fade', 'anim-slide', 'anim-zoom');
            void card.offsetWidth;
            card.classList.add('anim-' + transitionEffect);

            document.getElementById('slideTitle').textContent = slide.title || 'Untitled Listing';
            document.getElementById('slideSubtitle').textContent = slide.subtitle || '';
            document.getElementById('slideRowPill').textContent = `Row #${slide.row_number}`;

            const badge = document.getElementById('slideBadgePill');
            badge.textContent = slide.badge_text || 'Active';
            badge.style.cssText = 'font-size: 0.78rem; ' + statusBadgeStyle(slide.badge_text);

            const metricBox = document.getElementById('slideMetricBox');
            if (slide.primary_metric) {
                metricBox.classList.remove('d-none');
                document.getElementById('slideMetricValue').textContent = slide.primary_metric;
            } else {
                metricBox.classList.add('d-none');
            }

            // Build organized info tiles (excluding generic template-only labels)
            const raw = slide.raw_data || {};
            const grid = document.getElementById('slideInfoGrid');
            const entries = Object.entries(raw).filter(([k, v]) => {
                const val = String(v ?? '').trim();
                return val !== '' && val.toLowerCase() !== 'send whatsapp';
            });

            grid.innerHTML = entries.slice(0, 8).map(([k, v]) => `
                <div class="info-tile">
                    <div class="info-tile-label"><i class="${iconForField(k)}"></i> ${escapeHtml(k)}</div>
                    <div class="info-tile-value">${renderFieldValue(k, v)}</div>
                </div>
            `).join('');

            renderMiniStrip();
            progressElapsed = 0;
            updateProgressBar();
        }

        function renderMiniStrip() {
            const strip = document.getElementById('miniStrip');
            if (!slides.length) {
                strip.innerHTML = '';
                return;
            }
            const windowSize = Math.min(8, slides.length);
            const items = [];
            for (let offset = 0; offset < windowSize; offset++) {
                const idx = (currentIndex + offset) % slides.length;
                const s = slides[idx];
                items.push(`
                    <div class="mini-chip ${idx === currentIndex ? 'active' : ''}" onclick="goToSlide(${idx})">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="text-info fw-bold" style="font-size: 0.7rem;">#${idx + 1}</span>
                            ${s.primary_metric ? `<span class="text-success fw-bold" style="font-size: 0.72rem;">${escapeHtml(s.primary_metric)}</span>` : ''}
                        </div>
                        <div class="text-white fw-semibold text-truncate" style="font-size: 0.8rem;">${escapeHtml(s.title)}</div>
                    </div>
                `);
            }
            strip.innerHTML = items.join('');
        }

        function goToSlide(index) {
            currentIndex = index;
            renderCurrentSlide();
        }

        function nextSlide() {
            if (!slides.length) return;
            currentIndex = (currentIndex + 1) % slides.length;
            renderCurrentSlide();
        }

        function prevSlide() {
            if (!slides.length) return;
            currentIndex = (currentIndex - 1 + slides.length) % slides.length;
            renderCurrentSlide();
        }

        function updatePlayPauseUI() {
            const btn = document.getElementById('playPauseBtn');
            const icon = document.getElementById('playPauseIcon');
            const text = document.getElementById('playPauseText');
            if (isPlaying) {
                btn.classList.add('active');
                icon.className = 'fa-solid fa-pause';
                text.textContent = 'Playing';
            } else {
                btn.classList.remove('active');
                icon.className = 'fa-solid fa-play';
                text.textContent = 'Paused';
            }
        }

        function togglePlayPause() {
            isPlaying = !isPlaying;
            updatePlayPauseUI();
        }

        function changeTransition(val) {
            transitionEffect = val;
            renderCurrentSlide();
        }

        function updateProgressBar() {
            const pct = Math.min(100, (progressElapsed / slideDurationMs) * 100);
            document.getElementById('slideProgressBar').style.width = pct + '%';
        }

        function startPlaybackLoop() {
            if (tickTimer) clearInterval(tickTimer);
            const step = 100;
            tickTimer = setInterval(() => {
                if (!isPlaying || pausedByModal || !slides.length) return;
                progressElapsed += step;
                updateProgressBar();
                if (progressElapsed >= slideDurationMs) {
                    nextSlide();
                }
            }, step);
        }

        function openSlideModal() {
            if (!slides.length) return;
            const slide = slides[currentIndex];
            pausedByModal = true;

            document.getElementById('modalTitle').textContent = slide.title || 'Listing Details';
            document.getElementById('modalBadge').textContent = slide.badge_text || `Row #${slide.row_number}`;
            document.getElementById('modalMetric').textContent = slide.primary_metric || 'Active Listing';

            const raw = slide.raw_data || {};
            const fieldsGrid = document.getElementById('modalFieldsGrid');
            const entries = Object.entries(raw).filter(([k, v]) => String(v ?? '').trim() !== '');

            fieldsGrid.innerHTML = entries.map(([k, v]) => `
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border border-secondary h-100" style="background: rgba(30, 41, 59, 0.65);">
                        <div class="small text-uppercase fw-bold text-secondary mb-1">
                            <i class="${iconForField(k)} me-1"></i> ${escapeHtml(k)}
                        </div>
                        <div class="fw-semibold text-white">${renderFieldValue(k, v)}</div>
                    </div>
                </div>
            `).join('');

            // Quick Call / WhatsApp buttons if Number exists
            const quickActions = document.getElementById('modalQuickActions');
            const phoneRaw = raw['Number'] || raw['Phone'] || raw['Mobile'] || raw['Contact'] || '';
            const tel = formatPhoneForTel(phoneRaw);
            if (tel && tel.length >= 7) {
                const waNum = tel.replace(/^\+/, '');
                quickActions.innerHTML = `
                    <a href="tel:${escapeHtml(tel)}" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-phone me-1"></i> Call ${escapeHtml(tel)}
                    </a>
                    <a href="https://wa.me/${escapeHtml(waNum)}" target="_blank" rel="noopener" class="btn btn-success btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                    </a>
                `;
            } else {
                quickActions.innerHTML = '';
            }

            const modalEl = document.getElementById('slideDetailModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }

        document.getElementById('slideDetailModal').addEventListener('hidden.bs.modal', () => {
            pausedByModal = false;
        });

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
                document.body.classList.add('tv-mode');
                document.getElementById('fullscreenIcon').className = 'fa-solid fa-compress';
            } else {
                document.exitFullscreen().catch(() => {});
                document.body.classList.remove('tv-mode');
                document.getElementById('fullscreenIcon').className = 'fa-solid fa-expand';
            }
        }

        async function pollFeed(forceNotice = false) {
            try {
                const url = `/ticker/feed?hash=${encodeURIComponent(feedState.sync_hash || '')}&updated_at=${encodeURIComponent(feedState.last_synced_at || '')}`;
                const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!resp.ok) return;
                const json = await resp.json();

                if (json.last_synced_human) {
                    document.getElementById('lastSyncedLabel').textContent = json.last_synced_human;
                }

                if (json.changed && json.data) {
                    feedState = json.data;
                    slides = feedState.slides || [];
                    slideDurationMs = Math.max(3000, (feedState.slide_duration_seconds || 8) * 1000);
                    transitionEffect = feedState.transition_effect || transitionEffect;
                    document.getElementById('transitionSelect').value = transitionEffect;
                    document.getElementById('worksheetBadge').innerHTML = `<i class="fa-solid fa-table-columns text-warning me-1"></i> ${escapeHtml(feedState.worksheet_name)}`;
                    renderCurrentSlide();
                    showSyncToast();
                } else if (forceNotice) {
                    showSyncToast('Already up to date!');
                }
            } catch (e) {
                // Silent retry on next interval
            }
        }

        function showSyncToast(msg = 'Live Google Sheet updated!') {
            const toast = document.getElementById('syncToast');
            toast.innerHTML = `<i class="fa-solid fa-circle-check me-2"></i> ${escapeHtml(msg)}`;
            toast.style.display = 'block';
            setTimeout(() => { toast.style.display = 'none'; }, 3000);
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', e => {
            if (e.key === 'ArrowRight') nextSlide();
            else if (e.key === 'ArrowLeft') prevSlide();
            else if (e.key === ' ' && !pausedByModal) { e.preventDefault(); togglePlayPause(); }
            else if (e.key.toLowerCase() === 'f' && !pausedByModal) toggleFullscreen();
        });

        // Live clock
        setInterval(() => {
            document.getElementById('liveClock').textContent = new Date().toLocaleTimeString(undefined, {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
            });
        }, 1000);

        // Init
        updatePlayPauseUI();
        renderCurrentSlide();
        startPlaybackLoop();
        pollTimer = setInterval(() => pollFeed(false), syncIntervalMs);
    </script>
</body>
</html>
