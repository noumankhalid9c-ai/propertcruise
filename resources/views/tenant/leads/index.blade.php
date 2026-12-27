@extends('layouts.tenant')

@section('title', 'Agency Leads')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-filter-circle-dollar text-primary me-2"></i>Agency Leads</h4>
        <p class="text-muted small mb-0">Private lead pipeline for <strong>{{ $tenant->name }}</strong>. Only your agency can view these leads.</p>
    </div>
    <button class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#newAgencyLeadModal">
        <i class="fa-solid fa-plus me-1"></i> Add Lead
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card-box p-3"><div class="text-muted small fw-bold">Total Leads</div><div class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</div></div></div>
    <div class="col-md-4"><div class="card-box p-3"><div class="text-muted small fw-bold">Unassigned</div><div class="fs-3 fw-bold text-warning">{{ $stats['unassigned'] }}</div></div></div>
    <div class="col-md-4"><div class="card-box p-3"><div class="text-muted small fw-bold">Assigned</div><div class="fs-3 fw-bold text-success">{{ $stats['assigned'] }}</div></div></div>
</div>

<form method="GET" class="card-box p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5"><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search lead code, name, phone, society..."></div>
        <div class="col-md-3">
            <select name="assigned_user_id" class="form-select form-select-sm">
                <option value="">All Staff</option>
                <option value="unassigned" {{ request('assigned_user_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                @foreach($agents as $a)
                    <option value="{{ $a->id }}" {{ (string) request('assigned_user_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
        <div class="col-md-2"><a href="{{ route('workspace.leads.index') }}" class="btn btn-outline-secondary btn-sm w-100">Reset</a></div>
    </div>
</form>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Lead Code</th>
                    <th>Client</th>
                    <th>Phone</th>
                    <th>Location / Size</th>
                    <th>Budget</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td class="fw-bold text-primary">{{ $lead->lead_code }}</td>
                        <td class="fw-semibold">{{ $lead->customer_name }}</td>
                        <td>{{ $lead->phone }}</td>
                        <td class="small">{{ $lead->preferred_society ?: '—' }} {{ $lead->preferred_size ? '(' . $lead->preferred_size . ')' : '' }}</td>
                        <td>{{ $lead->budget ? number_format((float)$lead->budget) : '—' }}</td>
                        <td>{{ $lead->assignedAgent?->name ?? 'Unassigned' }}</td>
                        <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ $lead->status?->value ?? 'new' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No leads yet in {{ $tenant->name }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $leads->links() }}</div>
</div>

<div class="modal fade" id="newAgencyLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('workspace.leads.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Lead to {{ $tenant->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-md-6"><label class="form-label small fw-bold">Client Name *</label><input type="text" name="customer_name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Phone *</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Society / Phase</label><input type="text" name="preferred_society" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Size</label><input type="text" name="preferred_size" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Budget</label><input type="number" name="budget" class="form-control form-control-sm"></div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Assign To Staff</label>
                    <select name="assigned_user_id" class="form-select form-select-sm">
                        <option value="">Unassigned</option>
                        @foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12"><label class="form-label small fw-bold">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">Save Lead</button></div>
        </form>
    </div>
</div>
@endsection
