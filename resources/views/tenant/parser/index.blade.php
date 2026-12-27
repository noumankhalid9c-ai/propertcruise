@extends('layouts.tenant')

@section('title', 'Agency Parser')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-microchip text-primary me-2"></i>WhatsApp Dealer Message Parser — {{ $tenant->name }}</h4>
        <p class="text-muted small mb-0">Paste WhatsApp dealer messages (separated by <code>---</code>) to extract and save properties directly into your agency's Inventory Bank.</p>
    </div>
    <a href="{{ route('workspace.inventory.index') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">View Inventory Bank</a>
</div>

<div class="card-box mb-4">
    <form method="POST" action="{{ route('workspace.parser.parse') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-bold">Paste Raw Dealer Messages (Separate multiple messages with <code>---</code>)</label>
            <textarea name="raw_messages" class="form-control" rows="6" placeholder="Phase 9 Prism&#10;D-35 @ 1350&#10;Ali Estate&#10;03001234567"></textarea>
        </div>
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="file" name="messages_file" class="form-control form-control-sm" accept=".txt">
            </div>
            <div class="col-md-4">
                <label class="small"><input type="checkbox" name="legacy_mode" value="1"> Legacy <code>###</code> separator</label>
            </div>
            <div class="col-md-3 text-end">
                <button class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">Extract &amp; Save to Inventory</button>
            </div>
        </div>
    </form>
</div>

<div class="card-box">
    <h6 class="fw-bold mb-3">Recently Parsed Records ({{ $tenant->name }})</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Phase</th>
                    <th>Block</th>
                    <th>Plot No.</th>
                    <th>Size</th>
                    <th>Demand (Lacs)</th>
                    <th>Dealer</th>
                    <th>Contact</th>
                    <th>Inventory ID</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td class="fw-semibold">{{ $rec->phase_label ?: '—' }}</td>
                        <td>{{ $rec->block_code ?: '—' }}</td>
                        <td class="fw-bold text-primary">{{ $rec->plot_number ?: '—' }}</td>
                        <td>{{ $rec->size ?: '—' }}</td>
                        <td>{{ $rec->demand_lac !== null ? number_format((float)$rec->demand_lac, 0) : '—' }}</td>
                        <td>{{ $rec->dealer_name ?: '—' }}</td>
                        <td>{{ $rec->contact_number ?: '—' }}</td>
                        <td>{{ $rec->inventory_property_id ? '#' . $rec->inventory_property_id : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No parsed records yet for {{ $tenant->name }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
