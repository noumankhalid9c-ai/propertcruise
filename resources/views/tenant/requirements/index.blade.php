@extends('layouts.tenant')

@section('title', 'Agency Requirements')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Requirements — {{ $tenant->name }}</h4>
        <p class="text-muted small mb-0">Entries filled in your agency's Inventory Bank Requirements box automatically appear here.</p>
    </div>
    <a href="{{ route('workspace.inventory.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Back to Inventory Bank</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md"><div class="card-box p-3"><div class="text-muted small fw-bold">Total</div><div class="fs-4 fw-bold text-dark">{{ $stats['total'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card-box p-3"><div class="text-muted small fw-bold">Open</div><div class="fs-4 fw-bold text-info">{{ $stats['open'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card-box p-3"><div class="text-muted small fw-bold">In Progress</div><div class="fs-4 fw-bold text-primary">{{ $stats['in_progress'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card-box p-3"><div class="text-muted small fw-bold">Matched</div><div class="fs-4 fw-bold text-success">{{ $stats['matched'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card-box p-3"><div class="text-muted small fw-bold">Closed</div><div class="fs-4 fw-bold text-secondary">{{ $stats['closed'] }}</div></div></div>
</div>

<div class="card-box">
    <div class="table-responsive" style="max-height:65vh;">
        <table class="table table-sm table-hover align-middle mb-0 text-center">
            <thead class="table-light sticky-top">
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
                @forelse($items as $idx => $item)
                    @php
                        $lastWorker = $item->requirementUpdatedBy?->name ?? $item->requirementComments->first()?->user?->name;
                    @endphp
                    <tr>
                        <td class="text-muted">{{ ($items->firstItem() ?? 1) + $idx }}</td>
                        <td class="text-nowrap">{{ $item->sheet_date ?: '-' }}</td>
                        <td class="text-start fw-semibold text-primary">{{ $item->requirements }}</td>
                        <td>{{ $item->phase ?: '-' }}</td>
                        <td>{{ $item->block ?: '-' }}</td>
                        <td>{{ $item->demand !== null ? number_format((float)$item->demand, 0) . ' Lacs' : '-' }}</td>
                        <td class="small text-muted">{{ $item->remarks ?: '-' }}</td>
                        <td class="small">{{ $item->dealer_name ?: '-' }}<div>{{ $item->phone_number ?: '' }}</div></td>
                        <td class="small">
                            <span class="badge bg-info-subtle text-dark">{{ $item->requirement_status ?: 'Open' }}</span>
                            <div>{{ $lastWorker ?: 'Unassigned' }} &bull; {{ $item->requirement_comments_count }} logs</div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openAgencyReqModal({{ $item->id }})">Comment &amp; History</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No requirements yet for {{ $tenant->name }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
</div>

<div class="modal fade" id="agencyReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Requirement Comments &amp; History</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form onsubmit="submitAgencyReqComment(event)" class="mb-3">
                    <input type="hidden" id="agReqId">
                    <div class="row g-2 mb-2">
                        <div class="col-md-8"><input type="text" id="agReqInput" class="form-control form-control-sm" placeholder="Requirement..."></div>
                        <div class="col-md-4">
                            <select id="agReqStatus" class="form-select form-select-sm">
                                @foreach($statuses as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <textarea id="agReqComment" class="form-control form-control-sm mb-2" rows="2" placeholder="Write comment..."></textarea>
                    <button class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">Save Comment &amp; Update</button>
                </form>
                <div id="agReqTimeline" class="small"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let agModal = null;
    function openAgencyReqModal(id) {
        if (!agModal) agModal = new bootstrap.Modal(document.getElementById('agencyReqModal'));
        document.getElementById('agReqId').value = id;
        agModal.show();
        fetch(`/workspace/requirements/${id}/history`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json()).then(d => {
                if (!d.ok) return;
                document.getElementById('agReqInput').value = d.property.requirements || '';
                document.getElementById('agReqStatus').value = d.property.requirement_status || 'Open';
                renderAgTimeline(d.history);
            });
    }
    function submitAgencyReqComment(e) {
        e.preventDefault();
        const id = document.getElementById('agReqId').value;
        fetch(`/workspace/requirements/${id}/comments`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({
                requirements: document.getElementById('agReqInput').value,
                requirement_status: document.getElementById('agReqStatus').value,
                comment: document.getElementById('agReqComment').value,
            })
        }).then(r => r.json()).then(d => {
            if (d.ok) {
                document.getElementById('agReqComment').value = '';
                renderAgTimeline(d.history);
            }
        });
    }
    function renderAgTimeline(items) {
        document.getElementById('agReqTimeline').innerHTML = (items || []).map(i => `
            <div class="border rounded-3 p-2 mb-2">
                <div class="d-flex justify-content-between"><strong>${i.user_name}</strong><span class="text-muted">${i.created_at}</span></div>
                <div>${i.comment || ''}</div>
            </div>
        `).join('') || '<div class="text-muted">No history yet.</div>';
    }
</script>
@endpush
