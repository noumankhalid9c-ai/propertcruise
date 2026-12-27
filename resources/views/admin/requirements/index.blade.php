@extends('layouts.admin')

@section('title', 'Requirements')

@push('styles')
<style>
    .req-shell {
        background: #070b14;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 16px;
        padding: 20px;
        color: #e2e8f0;
    }
    .req-header-title {
        font-size: 1.55rem;
        font-weight: 800;
        color: #f8fafc;
        letter-spacing: -0.02em;
    }
    .req-header-sub {
        color: #94a3b8;
        font-size: 0.88rem;
    }
    .req-kpi {
        background: linear-gradient(145deg, #0d1424, #0a0f1c);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 14px 16px;
    }
    .req-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #94a3b8;
        font-weight: 700;
    }
    .req-kpi-val {
        font-size: 1.6rem;
        font-weight: 800;
        margin-top: 4px;
        line-height: 1.1;
    }
    .req-filter-box {
        background: #0c1322;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 16px;
    }
    .req-filter-box .form-label {
        font-size: 0.74rem;
        color: #94a3b8;
        font-weight: 600;
        margin-bottom: 4px;
    }
    .req-filter-box .form-control,
    .req-filter-box .form-select {
        background: #070b14;
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #f1f5f9;
        border-radius: 10px;
        font-size: 0.85rem;
    }
    .req-filter-box .form-control:focus,
    .req-filter-box .form-select:focus {
        border-color: #f59e0b;
        box-shadow: 0 0 0 0.2rem rgba(245, 158, 11, 0.18);
    }
    .btn-gold {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: #0b0f19;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 0.85rem;
    }
    .btn-gold:hover {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: #0b0f19;
    }
    .btn-dark-outline {
        background: #0f172a;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #e2e8f0;
        border-radius: 10px;
        padding: 8px 14px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .btn-dark-outline:hover {
        background: #1e293b;
        color: #fff;
        border-color: rgba(245, 158, 11, 0.45);
    }
    .req-table-wrap {
        background: #0b111e;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        overflow: auto;
        max-height: 70vh;
    }
    .req-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.82rem;
        color: #e2e8f0;
    }
    .req-table thead th {
        position: sticky;
        top: 0;
        z-index: 15;
        background: #0f172a;
        color: #fbbf24;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 12px 10px;
        border-bottom: 1px solid rgba(245, 158, 11, 0.3);
        white-space: nowrap;
        text-align: center;
    }
    .req-table tbody td {
        padding: 10px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        vertical-align: middle;
        text-align: center;
    }
    .req-table tbody tr:hover {
        background: rgba(245, 158, 11, 0.06);
    }
    .req-text-pill {
        background: rgba(245, 158, 11, 0.12);
        border: 1px solid rgba(245, 158, 11, 0.28);
        color: #fde68a;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 0.8rem;
        text-align: left;
        min-width: 210px;
        max-width: 300px;
        white-space: normal;
        word-break: break-word;
    }
    .req-status-select {
        background: #070b14;
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: #f8fafc;
        border-radius: 8px;
        padding: 4px 8px;
        font-size: 0.76rem;
        font-weight: 700;
    }
    .req-worker-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(56, 189, 248, 0.12);
        border: 1px solid rgba(56, 189, 248, 0.28);
        color: #bae6fd;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 0.74rem;
        font-weight: 600;
    }
    .req-modal .modal-content {
        background: #0b111e;
        color: #e2e8f0;
        border: 1px solid rgba(245, 158, 11, 0.28);
        border-radius: 16px;
    }
    .req-modal .modal-header,
    .req-modal .modal-footer {
        border-color: rgba(255, 255, 255, 0.08);
    }
    .req-modal .form-control,
    .req-modal .form-select {
        background: #070b14;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f8fafc;
        border-radius: 10px;
    }
    .req-timeline-item {
        background: #0f172a;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-left: 3px solid #f59e0b;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .req-timeline-item.action-comment {
        border-left-color: #38bdf8;
    }
    .req-timeline-item.action-status_changed {
        border-left-color: #34d399;
    }
</style>
@endpush

@section('content')
<div class="req-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="req-header-title mb-1">
                <i class="fa-solid fa-clipboard-list text-warning me-2"></i>Requirements
            </h1>
            <p class="req-header-sub mb-0">
                Entries filled in the Inventory Bank <strong>Requirements</strong> box automatically shift here. Add comments and track who is working on each requirement.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.inventory.index') }}" class="btn btn-dark-outline">
                <i class="fa-solid fa-boxes-stacked me-1"></i> Back to Inventory Bank
            </a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3 col-xl">
            <div class="req-kpi">
                <div class="req-kpi-label">Total Requirements</div>
                <div class="req-kpi-val text-warning">{{ number_format($stats['total']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="req-kpi">
                <div class="req-kpi-label">Open</div>
                <div class="req-kpi-val text-info">{{ number_format($stats['open']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="req-kpi">
                <div class="req-kpi-label">In Progress</div>
                <div class="req-kpi-val text-primary">{{ number_format($stats['in_progress']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="req-kpi">
                <div class="req-kpi-label">Matched</div>
                <div class="req-kpi-val text-success">{{ number_format($stats['matched']) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="req-kpi">
                <div class="req-kpi-label">Closed</div>
                <div class="req-kpi-val text-secondary">{{ number_format($stats['closed']) }}</div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.requirements.index') }}" class="req-filter-box mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search Requirement / Plot / Dealer</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Search requirement text, plot, phase, dealer...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Phase</label>
                <select name="phase" class="form-select">
                    <option value="">All Phases</option>
                    @foreach($phases as $phase)
                        <option value="{{ $phase }}" {{ request('phase') === $phase ? 'selected' : '' }}>{{ $phase }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="requirement_status" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ request('requirement_status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Working Member</label>
                <select name="working_user_id" class="form-select">
                    <option value="">All Members</option>
                    @foreach($workers as $worker)
                        <option value="{{ $worker->id }}" {{ (string) request('working_user_id') === (string) $worker->id ? 'selected' : '' }}>{{ $worker->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-gold flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('admin.requirements.index') }}" class="btn btn-dark-outline">Reset</a>
            </div>
        </div>
    </form>

    <div class="req-table-wrap">
        <table class="req-table">
            <thead>
                <tr>
                    <th>SR. NO.</th>
                    <th>DATE</th>
                    <th>REQUIREMENTS</th>
                    <th>PHASE</th>
                    <th>BLOCK</th>
                    <th>BUDGET</th>
                    <th>INSTRUCTIONS</th>
                    <th>DEALER / NUMBER</th>
                    <th>WORKING ON / HISTORY</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $index => $item)
                    @php
                        $srNo = ($items->firstItem() ?? 1) + $index;
                        $waUrl = $item->whatsappUrl(true);
                        $reqStatus = $item->requirement_status ?: 'Open';
                        $latestComment = $item->requirementComments->first();
                        $lastWorker = $item->requirementUpdatedBy?->name ?? $latestComment?->user?->name ?? null;
                        $lastTime = $item->requirement_updated_at ?? $latestComment?->created_at ?? $item->updated_at;
                        $statusBadgeClass = match($reqStatus) {
                            'In Progress' => 'bg-primary text-white',
                            'Matched' => 'bg-success text-white',
                            'Closed' => 'bg-secondary text-white',
                            default => 'bg-info text-dark',
                        };
                    @endphp
                    <tr id="req-row-{{ $item->id }}">
                        <td class="text-secondary fw-semibold">{{ $srNo }}</td>
                        <td class="text-nowrap">{{ $item->sheet_date ?: '-' }}</td>
                        <td>
                            <div class="req-text-pill" id="req-text-{{ $item->id }}">{{ $item->requirements }}</div>
                        </td>
                        <td><span class="fw-semibold text-white">{{ $item->phase ?: '-' }}</span></td>
                        <td>{{ $item->block ?: '-' }}</td>
                        <td class="text-nowrap fw-semibold text-warning">{{ $item->demand !== null ? number_format((float) $item->demand, 0) . ' Lacs' : '-' }}</td>
                        <td>
                            <div class="text-light small text-start" style="min-width:160px; max-width:240px; white-space:normal; word-break:break-word;">
                                {{ $item->remarks ?: '-' }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-white">{{ $item->dealer_name ?: '-' }}</div>
                            @if($item->phone_number)
                                @if($waUrl)
                                    <a href="{{ $waUrl }}" class="text-success text-decoration-none small">
                                        <i class="fa-brands fa-whatsapp me-1"></i>{{ $item->phone_number }}
                                    </a>
                                @else
                                    <span class="text-secondary small">{{ $item->phone_number }}</span>
                                @endif
                            @endif
                        </td>
                        <td id="req-worker-cell-{{ $item->id }}">
                            <div class="mb-1">
                                <span class="badge {{ $statusBadgeClass }}" style="font-size:0.68rem;">{{ $reqStatus }}</span>
                            </div>
                            @if($lastWorker)
                                <div class="req-worker-chip mb-1">
                                    <i class="fa-solid fa-user-check"></i> {{ $lastWorker }}
                                </div>
                            @else
                                <div class="text-secondary small">Unassigned</div>
                            @endif
                            <div class="text-secondary" style="font-size: 0.72rem;">
                                {{ $lastTime ? $lastTime->format('d M, h:i A') : '-' }}
                                &bull; <span id="req-count-{{ $item->id }}">{{ $item->requirement_comments_count }}</span> logs
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-gold text-nowrap" onclick="openRequirementModal({{ $item->id }})">
                                <i class="fa-solid fa-comments me-1"></i> Comment &amp; History
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-secondary">
                            <i class="fa-solid fa-clipboard-list fa-2x mb-2 d-block opacity-50"></i>
                            No requirements yet. Fill the <strong>Requirements</strong> box on any row in Inventory Bank and it will automatically appear here.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $items->links() }}
    </div>
</div>

<!-- Comments & History Modal -->
<div class="modal fade req-modal" id="requirementHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold text-warning mb-0">
                        <i class="fa-solid fa-comments me-2"></i>Requirement Comments &amp; Activity History
                    </h5>
                    <div class="small text-secondary" id="reqModalPropertyTitle">Loading...</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded-3 mb-3" style="background:#070b14; border:1px solid rgba(255,255,255,0.08);">
                    <div class="row g-2 small mb-2" id="reqModalPropertyMeta"></div>
                    <form id="reqCommentForm" onsubmit="submitRequirementComment(event)">
                        <input type="hidden" id="reqModalPropertyId" value="">
                        <div class="row g-2 mb-2">
                            <div class="col-md-8">
                                <label class="form-label small text-secondary mb-1">Requirement</label>
                                <input type="text" id="reqModalRequirementInput" class="form-control form-control-sm" placeholder="Requirement details...">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-secondary mb-1">Status</label>
                                <select id="reqModalStatusSelect" class="form-select form-select-sm">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small text-secondary mb-1">Add Comment / Work Update</label>
                            <textarea id="reqModalCommentInput" class="form-control form-control-sm" rows="2" placeholder="Write your comment or progress note..."></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-secondary" id="reqModalSaveStatus"></span>
                            <button type="submit" class="btn btn-sm btn-gold" id="reqModalSubmitBtn">
                                <i class="fa-solid fa-paper-plane me-1"></i> Save Comment &amp; Update
                            </button>
                        </div>
                    </form>
                </div>

                <h6 class="text-uppercase small fw-bold text-warning mb-2">
                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Who Worked On This Requirement
                </h6>
                <div id="reqModalTimeline">
                    <div class="text-center text-secondary py-3">Loading history...</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const reqCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let reqModalInstance = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderTimeline(history) {
        const container = document.getElementById('reqModalTimeline');
        if (!history || !history.length) {
            container.innerHTML = '<div class="text-center text-secondary py-3">No activity or comments recorded yet.</div>';
            return;
        }
        const badgeLabels = {
            requirement_added: ['Requirement Added', 'bg-warning text-dark'],
            requirement_updated: ['Requirement Updated', 'bg-warning text-dark'],
            requirement_cleared: ['Requirement Cleared', 'bg-secondary text-white'],
            status_changed: ['Status Changed', 'bg-success text-white'],
            comment: ['Comment', 'bg-info text-dark'],
        };

        container.innerHTML = history.map(item => {
            const [label, badgeCls] = badgeLabels[item.action] || [item.action, 'bg-secondary text-white'];
            const diffHtml = (item.old_value || item.new_value) && item.action !== 'comment'
                ? `<div class="small text-secondary mt-1">${item.old_value ? `<span class="text-decoration-line-through me-2">${escapeHtml(item.old_value)}</span>` : ''}${item.new_value ? `<span class="text-warning fw-semibold">${escapeHtml(item.new_value)}</span>` : ''}</div>`
                : '';

            return `
                <div class="req-timeline-item action-${escapeHtml(item.action)}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-white"><i class="fa-solid fa-user-circle text-info me-1"></i>${escapeHtml(item.user_name)}</span>
                            <span class="badge ${badgeCls}" style="font-size:0.68rem;">${escapeHtml(label)}</span>
                        </div>
                        <span class="small text-secondary" title="${escapeHtml(item.created_at)}">${escapeHtml(item.created_at)} (${escapeHtml(item.created_ago)})</span>
                    </div>
                    ${item.comment ? `<div class="text-light small">${escapeHtml(item.comment)}</div>` : ''}
                    ${diffHtml}
                </div>
            `;
        }).join('');
    }

    async function openRequirementModal(id) {
        if (!reqModalInstance) {
            reqModalInstance = new bootstrap.Modal(document.getElementById('requirementHistoryModal'));
        }
        document.getElementById('reqModalPropertyId').value = id;
        document.getElementById('reqModalCommentInput').value = '';
        document.getElementById('reqModalSaveStatus').textContent = '';
        document.getElementById('reqModalTimeline').innerHTML = '<div class="text-center text-secondary py-3">Loading history...</div>';
        reqModalInstance.show();

        try {
            const res = await fetch(`/admin/requirements/${id}/history`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!data.ok) return;

            const p = data.property;
            document.getElementById('reqModalPropertyTitle').textContent =
                `Phase ${p.phase || '-'} | Block ${p.block || '-'} | Plot ${p.plot_no || '-'}${p.size ? ' | ' + p.size : ''}`;
            document.getElementById('reqModalPropertyMeta').innerHTML = `
                <div class="col-6 col-md-3"><span class="text-secondary">Demand:</span> <strong class="text-warning">${p.demand !== null ? Number(p.demand).toLocaleString() + ' Lacs' : '-'}</strong></div>
                <div class="col-6 col-md-3"><span class="text-secondary">Dealer:</span> <strong>${escapeHtml(p.dealer_name || '-')}</strong></div>
                <div class="col-6 col-md-3"><span class="text-secondary">Estate:</span> <strong>${escapeHtml(p.estate || '-')}</strong></div>
                <div class="col-6 col-md-3"><span class="text-secondary">Number:</span> <strong>${escapeHtml(p.phone_number || '-')}</strong></div>
            `;
            document.getElementById('reqModalRequirementInput').value = p.requirements || '';
            document.getElementById('reqModalStatusSelect').value = p.requirement_status || 'Open';
            renderTimeline(data.history);
        } catch (err) {
            document.getElementById('reqModalTimeline').innerHTML = '<div class="text-danger py-3">Failed to load history.</div>';
        }
    }

    async function submitRequirementComment(e) {
        e.preventDefault();
        const id = document.getElementById('reqModalPropertyId').value;
        const btn = document.getElementById('reqModalSubmitBtn');
        const statusEl = document.getElementById('reqModalSaveStatus');
        btn.disabled = true;
        statusEl.textContent = 'Saving...';

        try {
            const res = await fetch(`/admin/requirements/${id}/comments`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': reqCsrf,
                },
                body: JSON.stringify({
                    requirements: document.getElementById('reqModalRequirementInput').value,
                    requirement_status: document.getElementById('reqModalStatusSelect').value,
                    comment: document.getElementById('reqModalCommentInput').value,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                statusEl.innerHTML = `<span class="text-danger">${escapeHtml(data.message || 'Could not save.')}</span>`;
                btn.disabled = false;
                return;
            }

            document.getElementById('reqModalCommentInput').value = '';
            statusEl.innerHTML = '<span class="text-success">Saved!</span>';
            renderTimeline(data.history);
            updateRowUi(id, data);
        } catch (err) {
            statusEl.innerHTML = '<span class="text-danger">Network error while saving.</span>';
        } finally {
            btn.disabled = false;
        }
    }

    async function quickUpdateReqStatus(id, newStatus) {
        try {
            const res = await fetch(`/admin/requirements/${id}/comments`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': reqCsrf,
                },
                body: JSON.stringify({ requirement_status: newStatus }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                updateRowUi(id, data);
            }
        } catch (err) {
            console.error(err);
        }
    }

    function updateRowUi(id, data) {
        const textEl = document.getElementById(`req-text-${id}`);
        if (textEl && data.requirements !== undefined) {
            textEl.textContent = data.requirements || '-';
        }
        const row = document.getElementById(`req-row-${id}`);
        if (row) {
            const sel = row.querySelector('.req-status-select');
            if (sel && data.requirement_status) sel.value = data.requirement_status;
        }
        const workerCell = document.getElementById(`req-worker-cell-${id}`);
        if (workerCell) {
            const st = data.requirement_status || 'Open';
            const badgeCls = st === 'In Progress'
                ? 'bg-primary text-white'
                : (st === 'Matched' ? 'bg-success text-white' : (st === 'Closed' ? 'bg-secondary text-white' : 'bg-info text-dark'));
            workerCell.innerHTML = `
                <div class="mb-1">
                    <span class="badge ${badgeCls}" style="font-size:0.68rem;">${escapeHtml(st)}</span>
                </div>
                <div class="req-worker-chip mb-1">
                    <i class="fa-solid fa-user-check"></i> ${escapeHtml(data.requirement_updated_by_name || 'You')}
                </div>
                <div class="text-secondary" style="font-size: 0.72rem;">
                    ${escapeHtml(data.requirement_updated_at || 'Just now')} &bull; <span>${(data.history || []).length}</span> logs
                </div>
            `;
        }
    }
</script>
@endpush
