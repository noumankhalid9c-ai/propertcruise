@extends('layouts.admin')

@section('title', 'Magic Tool — DHA Dealer Message Extraction')
@section('page_title', 'Magic Tool')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-white mb-1">Property Cruise — Magic Tool</h4>
            <p class="text-secondary small mb-0">
                Registry-driven DHA Lahore extraction engine. Split dealer messages using standalone <code>---</code>, review extracted columns, then approve into Inventory Bank.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.parser.locations') }}" class="btn btn-sm btn-outline-warning">
                <i class="fa-solid fa-map-location-dot me-1"></i> DHA Location Registry
            </a>
            <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-outline-light">
                <i class="fa-solid fa-boxes-stacked me-1"></i> Inventory Bank
            </a>
        </div>
    </div>

    <!-- EXTRACTION SUMMARY -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">Messages</div><div class="fs-4 fw-bold text-white">{{ number_format($summary['total_messages']) }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">Dealers</div><div class="fs-4 fw-bold text-info">{{ number_format($summary['total_dealers']) }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">Listings</div><div class="fs-4 fw-bold text-warning">{{ number_format($summary['total_records']) }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">Needs Review</div><div class="fs-4 fw-bold text-danger">{{ number_format($summary['review_required']) }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">Approved</div><div class="fs-4 fw-bold text-success">{{ number_format($summary['approved_records']) }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="stat-card"><div class="stat-label">In Inventory</div><div class="fs-4 fw-bold text-info">{{ number_format($summary['saved_to_inventory']) }}</div></div></div>
    </div>

    <!-- INPUT AREA -->
    <div class="card bg-dark border-secondary p-3 mb-4">
        <form method="POST" action="{{ route('admin.parser.parse') }}" enctype="multipart/form-data">
            @csrf
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <h6 class="text-warning fw-bold mb-0"><i class="fa-brands fa-whatsapp me-2 text-success"></i>Paste Dealer Messages or Upload TXT (Separator: standalone <code>---</code>)</h6>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="legacy_mode" value="1" id="legacyModeCheck">
                    <label class="form-check-label small text-secondary" for="legacyModeCheck">Legacy Import Mode (also split on standalone <code>\###</code> / <code>\###\</code> / <code>###</code>)</label>
                </div>
            </div>
            <textarea name="raw_messages" rows="7" class="form-control bg-black text-light border-secondary mb-3 font-monospace" style="font-size:0.84rem;"
                      placeholder="Paste WhatsApp dealer messages separated by a standalone --- line..."></textarea>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <input type="file" name="txt_file" accept=".txt,.md" class="form-control form-control-sm bg-black text-light border-secondary" style="max-width:300px;">
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.parser.export', ['batch_id' => $batchId]) }}" class="btn btn-sm btn-outline-info">
                        <i class="fa-solid fa-file-csv me-1"></i> Export 11-Col CSV
                    </a>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold px-3">
                        <i class="fa-solid fa-microchip me-1"></i> Extract &amp; Stage for Review
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- FILTER & REVIEW TABLE -->
    <div class="card bg-dark border-secondary p-3">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
            <h6 class="text-warning fw-bold mb-0">Extracted Listings Review ({{ $records->total() }})</h6>

            <form method="GET" action="{{ route('admin.parser.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
                <select name="batch_id" class="form-select form-select-sm bg-black text-light border-secondary" style="width:auto;" onchange="this.form.submit()">
                    <option value="">All Batches</option>
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @selected($batchId === $b->id)>{{ $b->batch_code }} ({{ $b->total_records }} recs)</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm bg-black text-light border-secondary" style="width:auto;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending_review" @selected(($statusFilter ?? '') === 'pending_review')>Pending Review</option>
                    <option value="needs_review" @selected(($statusFilter ?? '') === 'needs_review')>Needs Review / Flagged</option>
                    <option value="approved" @selected(($statusFilter ?? '') === 'approved')>Approved</option>
                    <option value="rejected" @selected(($statusFilter ?? '') === 'rejected')>Rejected</option>
                </select>
                <input type="text" name="q" value="{{ $search ?? '' }}" class="form-control form-control-sm bg-black text-light border-secondary" placeholder="Search plot, block, dealer..." style="width:190px;">
                <button type="submit" class="btn btn-sm btn-outline-warning">Filter</button>
                @if($batchId || ($statusFilter ?? '') !== '' || ($search ?? '') !== '')
                    <a href="{{ route('admin.parser.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-success fw-bold" onclick="approveSelected()">
                    <i class="fa-solid fa-check-double me-1"></i> Approve &amp; Save Selected
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectSelected()">Reject</button>
            </div>
        </div>

        <div class="table-responsive" style="max-height:70vh; overflow:auto;">
            <table class="table table-dark table-hover align-middle mb-0" style="font-size:0.79rem;">
                <thead class="sticky-top bg-black">
                    <tr>
                        <th><input type="checkbox" id="parserSelectAll"></th>
                        <th>Date</th>
                        <th>Phase</th>
                        <th>Block</th>
                        <th>Plot No.</th>
                        <th>Demand (LAC)</th>
                        <th>Size</th>
                        <th>Property Type</th>
                        <th>Corner / Road</th>
                        <th>Dealer Name</th>
                        <th>Estate Name</th>
                        <th>Contact Number</th>
                        <th>Remarks</th>
                        <th>Flags</th>
                        <th>Status</th>
                        <th>Msg</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr data-id="{{ $r->id }}">
                            <td><input type="checkbox" class="parser-cb" value="{{ $r->id }}"></td>
                            <td class="text-nowrap">{{ $r->listing_date }}</td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="phase_label" value="{{ $r->phase_label }}" style="min-width:125px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-info fw-bold border-secondary p-edit" data-field="block_code" value="{{ $r->block_code }}" style="width:78px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-warning fw-bold border-secondary p-edit" data-field="plot_number" value="{{ $r->plot_number }}" style="width:110px;">
                                @if($r->combination_type)<small class="text-info d-block">{{ $r->combination_type }}</small>@endif
                                @if(isset($duplicateWarnings[$r->id]))<small class="text-warning d-block" title="{{ $duplicateWarnings[$r->id] }}"><i class="fa-solid fa-triangle-exclamation"></i> Duplicate</small>@endif
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-warning fw-bold border-secondary p-edit" data-field="demand_lac" value="{{ $r->demand_lac !== null ? (float)$r->demand_lac : '' }}" style="width:85px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="size" value="{{ $r->size }}" style="width:105px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="property_type" value="{{ $r->property_type }}" placeholder="Residential / Commercial" style="min-width:130px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="corner_road" value="{{ $r->corner_road }}" style="min-width:130px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="dealer_name" value="{{ $r->dealer_name }}" placeholder="-" style="min-width:130px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-secondary border-secondary p-edit" data-field="estate_name" value="{{ $r->estate_name }}" placeholder="-" style="min-width:135px;">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="contact_number" value="{{ $r->contact_number }}" style="width:118px;">
                                @if(!empty($r->additional_contacts))
                                    <small class="text-secondary d-block" title="Additional: {{ implode(', ', $r->additional_contacts) }}">+{{ count($r->additional_contacts) }} more</small>
                                @endif
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm bg-black text-light border-secondary p-edit" data-field="remarks" value="{{ $r->remarks }}" style="min-width:135px;">
                            </td>
                            <td>
                                <span class="badge bg-{{ $r->confidence_score >= 85 ? 'success' : 'warning text-dark' }}">{{ $r->confidence_score }}%</span>
                                @if(!empty($r->validation_warnings))
                                    <div class="text-warning small" style="max-width:155px; line-height:1.2;">{{ implode('; ', $r->validation_warnings) }}</div>
                                @endif
                            </td>
                            <td>
                                @if($r->inventory_property_id)
                                    <span class="badge bg-info text-dark">Inv #{{ $r->inventory_property_id }}</span>
                                @else
                                    <span class="badge bg-{{ $r->review_status === 'rejected' ? 'danger' : 'secondary' }}">{{ $r->review_status }}</span>
                                @endif
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-light view-msg-btn"
                                        data-raw="{{ e($r->message?->raw_message ?? '') }}"
                                        data-dealer="{{ e($r->dealer_name ?? '-') }}"
                                        data-estate="{{ e($r->estate_name ?? '-') }}"
                                        data-contacts="{{ e(implode(', ', array_filter(array_merge([$r->contact_number], $r->additional_contacts ?? [])))) }}"
                                        title="View original message">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="16" class="text-center text-secondary py-4">No parsed records match your criteria. Paste messages above with standalone <code>---</code> separators to begin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

<!-- Original Message Modal -->
<div class="modal fade" id="rawMsgModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-dark text-light border-secondary">
            <div class="modal-header border-secondary">
                <h6 class="modal-title text-warning fw-bold"><i class="fa-brands fa-whatsapp text-success me-2"></i>Original Dealer Message</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="small text-secondary mb-2">
                    <strong>Dealer:</strong> <span id="modalDealer" class="text-white"></span> &middot;
                    <strong>Estate:</strong> <span id="modalEstate" class="text-info"></span> &middot;
                    <strong>Contacts:</strong> <span id="modalContacts" class="text-warning"></span>
                </div>
                <pre id="modalRawText" class="bg-black text-light p-3 rounded border border-secondary mb-0" style="white-space:pre-wrap; font-size:0.85rem;"></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    document.getElementById('parserSelectAll')?.addEventListener('change', function () {
        document.querySelectorAll('.parser-cb').forEach(cb => cb.checked = this.checked);
    });

    document.querySelectorAll('.p-edit').forEach(el => {
        el.addEventListener('change', async function () {
            const id = this.closest('tr').dataset.id;
            const payload = {};
            payload[this.dataset.field] = this.value;
            this.classList.add('border-warning');
            await fetch(`{{ url('/admin/parser/records') }}/${id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(payload)
            });
            this.classList.remove('border-warning');
            this.classList.add('border-success');
            setTimeout(() => this.classList.remove('border-success'), 1200);
        });
    });

    document.querySelectorAll('.view-msg-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modalDealer').textContent = this.dataset.dealer || '-';
            document.getElementById('modalEstate').textContent = this.dataset.estate || '-';
            document.getElementById('modalContacts').textContent = this.dataset.contacts || '-';
            document.getElementById('modalRawText').textContent = this.dataset.raw || '';
            new bootstrap.Modal(document.getElementById('rawMsgModal')).show();
        });
    });

    function selectedIds() {
        return Array.from(document.querySelectorAll('.parser-cb:checked')).map(c => Number(c.value));
    }

    async function approveSelected() {
        const ids = selectedIds();
        if (!ids.length) return alert('Select at least one record.');
        const res = await fetch("{{ route('admin.parser.approve_save') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ ids })
        });
        const data = await res.json();
        alert(data.message);
        window.location.reload();
    }

    async function rejectSelected() {
        const ids = selectedIds();
        if (!ids.length) return alert('Select at least one record.');
        await fetch("{{ route('admin.parser.reject') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ ids })
        });
        window.location.reload();
    }
</script>
@endpush
