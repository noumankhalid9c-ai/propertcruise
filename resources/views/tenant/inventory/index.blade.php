@extends('layouts.tenant')

@section('title', 'Agency Inventory Bank')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i>Inventory Bank — {{ $tenant->name }}</h4>
        <p class="text-muted small mb-0">Private property inventory for your agency. Other agencies cannot see your inventory.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('workspace.inventory.export') }}" class="btn btn-outline-success btn-sm rounded-pill px-3">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#addAgencyPropModal">
            <i class="fa-solid fa-plus me-1"></i> Add Property
        </button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card-box p-3"><div class="text-muted small fw-bold">Total Inventory</div><div class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card-box p-3"><div class="text-muted small fw-bold">Available</div><div class="fs-3 fw-bold text-success">{{ $stats['available'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card-box p-3"><div class="text-muted small fw-bold">Converted Leads</div><div class="fs-3 fw-bold text-primary">{{ $stats['leads'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card-box p-3"><div class="text-muted small fw-bold">Starred</div><div class="fs-3 fw-bold text-warning">{{ $stats['starred'] }}</div></div></div>
</div>

<form method="GET" class="card-box p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search plot, block, phase, dealer, remarks..."></div>
        <div class="col-md-2">
            <select name="phase" class="form-select form-select-sm">
                <option value="">All Phases</option>
                @foreach($phases as $p)<option value="{{ $p }}" {{ request('phase') === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="block" class="form-select form-select-sm">
                <option value="">All Blocks</option>
                @foreach($blocks as $b)<option value="{{ $b }}" {{ request('block') === $b ? 'selected' : '' }}>{{ $b }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
        <div class="col-md-2"><a href="{{ route('workspace.inventory.index') }}" class="btn btn-outline-secondary btn-sm w-100">Reset</a></div>
    </div>
</form>

<div class="card-box mb-4">
    <div class="table-responsive" style="max-height:65vh;">
        <table class="table table-sm table-hover align-middle mb-0 text-center">
            <thead class="table-light sticky-top">
                <tr>
                    <th>Sr. No.</th>
                    <th>Star</th>
                    <th>Date</th>
                    <th>Phase</th>
                    <th>Block</th>
                    <th>Plot No.</th>
                    <th>Demand (Lacs)</th>
                    <th>Size</th>
                    <th>Property Type</th>
                    <th>Corner / Road</th>
                    <th>Dealer / Number</th>
                    <th>Requirements</th>
                    <th>Remarks</th>
                    <th>Lead</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $idx => $item)
                    <tr>
                        <td class="text-muted">{{ ($items->firstItem() ?? 1) + $idx }}</td>
                        <td>
                            <button type="button" class="btn btn-sm p-0 border-0 bg-transparent" onclick="toggleAgencyStar({{ $item->id }}, this)">
                                <i class="fa-solid fa-star {{ $item->is_starred ? 'text-warning' : 'text-secondary opacity-50' }}"></i>
                            </button>
                        </td>
                        <td class="text-nowrap">{{ $item->sheet_date ?: '-' }}</td>
                        <td class="fw-semibold">{{ $item->phase ?: '-' }}</td>
                        <td>{{ $item->block ?: '-' }}</td>
                        <td class="fw-bold text-primary">{{ $item->plot_no ?: '-' }}</td>
                        <td>{{ $item->demand !== null ? number_format((float)$item->demand, 0) : '-' }}</td>
                        <td>{{ $item->size ?: '-' }}</td>
                        <td>
                            @php
                                $agPtOptions = ['Residential Plot', 'Commercial Plot', 'House', 'Apartment', 'Shop', 'Plaza', 'Office', 'File / Affidavit', 'Plot', 'Other'];
                                $agCurPt = trim((string) ($item->property_type ?? ''));
                            @endphp
                            <select class="form-select form-select-sm" style="min-width:135px;" onchange="saveAgencyPropertyType({{ $item->id }}, this.value)">
                                <option value="">- Select -</option>
                                @if($agCurPt !== '' && !in_array($agCurPt, $agPtOptions, true))
                                    <option value="{{ $agCurPt }}" selected>{{ $agCurPt }}</option>
                                @endif
                                @foreach($agPtOptions as $pt)
                                    <option value="{{ $pt }}" {{ $agCurPt === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>{{ $item->corner_road ?: '-' }}</td>
                        <td class="small">
                            <div class="fw-semibold">{{ $item->dealer_name ?: '-' }}</div>
                            @if($item->phone_number)
                                <a href="{{ $item->whatsappUrl(true) }}" class="text-success text-decoration-none">{{ $item->phone_number }}</a>
                            @endif
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm" style="min-width:170px;" value="{{ $item->requirements }}" placeholder="Write requirement..." onchange="saveAgencyReq({{ $item->id }}, this.value)">
                        </td>
                        <td class="small text-muted">{{ $item->remarks ?: '-' }}</td>
                        <td>
                            @if($item->is_global_lead)
                                <span class="badge bg-success">Lead Created</span>
                            @else
                                <form method="POST" action="{{ route('workspace.inventory.convert_lead', $item->id) }}">
                                    @csrf
                                    <button class="btn btn-xs btn-outline-primary py-0 px-2">To Lead</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="14" class="text-center text-muted py-4">No inventory records yet in {{ $tenant->name }}. Add one or use the Magic Tool!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
</div>

<div class="modal fade" id="addAgencyPropModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('workspace.inventory.store_manual') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Property to {{ $tenant->name }} Inventory Bank</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-md-4"><label class="form-label small fw-bold">Phase *</label><input type="text" name="phase" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Block</label><input type="text" name="block" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Plot No *</label><input type="text" name="plot_no" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Demand (Lacs)</label><input type="number" step="0.01" name="demand" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Size</label><input type="text" name="size" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Corner / Road</label><input type="text" name="corner_road" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Dealer Name</label><input type="text" name="dealer_name" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Phone Number</label><input type="text" name="phone_number" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small fw-bold">Date</label><input type="text" name="sheet_date" class="form-control form-control-sm" value="{{ now()->format('d/m/Y') }}"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Requirements</label><input type="text" name="requirements" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">Save Property</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function saveAgencyReq(id, val) {
        fetch(`/workspace/inventory/${id}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ requirements: val })
        });
    }
    function saveAgencyPropertyType(id, val) {
        fetch(`/workspace/inventory/${id}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ property_type: val || null })
        });
    }
    function toggleAgencyStar(id, btn) {
        fetch(`/workspace/inventory/${id}/star`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        }).then(r => r.json()).then(d => {
            if (d.ok) {
                const icon = btn.querySelector('i');
                icon.className = 'fa-solid fa-star ' + (d.is_starred ? 'text-warning' : 'text-secondary opacity-50');
            }
        });
    }
</script>
@endpush
