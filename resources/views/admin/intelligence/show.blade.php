@extends('layouts.admin')

@section('title', 'Property Intelligence Profile')
@section('page_title', 'Property Intelligence Profile')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold text-white mb-0">
            {{ $property->society?->name ?? 'Property' }} {{ $property->phase?->name ?? '' }}
            {{ $property->block ? 'Block ' . $property->block->name : '' }} — {{ $property->plot_number ?: '#' . $property->id }}
        </h4>
        <a href="{{ route('admin.intel.search') }}" class="btn btn-outline-light btn-sm">Back to Search</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold">Location &amp; Property Metadata</h6>
                <div class="small text-light">
                    <div><strong>Country / City:</strong> {{ $property->country?->name ?? '-' }} / {{ $property->city?->name ?? '-' }}</div>
                    <div><strong>Size:</strong> {{ $property->size_raw ?? '-' }} | <strong>Type:</strong> {{ $property->property_type }} | <strong>Intent:</strong> {{ ucfirst($property->intent) }}</div>
                    <div><strong>Corner:</strong> {{ $property->features?->is_corner ? 'Yes' : 'No' }} | <strong>Possession:</strong> {{ $property->features?->possession_status ?? 'unknown' }}</div>
                    <div><strong>Latest Demand:</strong> <span class="text-warning fw-bold">{{ $property->latest_demand_normalized ? number_format((float)$property->latest_demand_normalized) . ' ' . $property->latest_currency : '-' }}</span></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold">Original Scraped Message</h6>
                <pre class="small text-light mb-0" style="white-space:pre-wrap;">{{ $property->sourceMessage?->raw_message ?? ($property->source_evidence['line'] ?? 'N/A') }}</pre>
            </div>
        </div>
    </div>

    <!-- DEMAND TIMELINE -->
    <div class="card bg-dark border-secondary p-3 mb-4">
        <h6 class="text-warning fw-bold mb-3">Historical Demand Timeline (Advertised Demands)</h6>
        <div class="table-responsive">
            <table class="table table-dark table-sm mb-0">
                <thead><tr><th>Date</th><th>Agent</th><th>Original Text</th><th>Normalized</th><th>Previous</th><th>Change</th><th>Per SqFt</th></tr></thead>
                <tbody>
                    @forelse($property->demands as $d)
                        <tr>
                            <td>{{ $d->recorded_at?->format('d M Y H:i') }}</td>
                            <td>{{ $d->agent?->name ?: ($d->agent?->primary_phone ?: '-') }}</td>
                            <td>{{ $d->original_price_text ?: '-' }}</td>
                            <td class="fw-bold text-warning">{{ $d->normalized_amount ? number_format((float)$d->normalized_amount) . ' ' . $d->currency : '-' }}</td>
                            <td>{{ $d->previous_amount ? number_format((float)$d->previous_amount) : '-' }}</td>
                            <td>
                                @if($d->change_amount !== null)
                                    <span class="badge bg-{{ $d->change_amount > 0 ? 'danger' : ($d->change_amount < 0 ? 'success' : 'secondary') }}">
                                        {{ $d->change_amount > 0 ? '+' : '' }}{{ number_format((float)$d->change_amount) }}
                                    </span>
                                @else - @endif
                            </td>
                            <td>{{ $d->price_per_sqft ? number_format((float)$d->price_per_sqft, 2) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary">No demands recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADVERTISING AGENTS -->
    <div class="card bg-dark border-secondary p-3">
        <h6 class="text-warning fw-bold mb-3">Advertising Agents ({{ $property->agents->count() }})</h6>
        <div class="table-responsive">
            <table class="table table-dark table-sm mb-0">
                <thead><tr><th>Name</th><th>Primary Phone</th><th>Agency</th><th>First Seen</th><th>Last Seen</th></tr></thead>
                <tbody>
                    @forelse($property->agents as $a)
                        <tr>
                            <td>{{ $a->name ?: '-' }}</td>
                            <td>{{ $a->primary_phone ?: '-' }}</td>
                            <td>{{ $a->agency_name ?: '-' }}</td>
                            <td>{{ $a->pivot->first_seen_at }}</td>
                            <td>{{ $a->pivot->last_seen_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary">No linked agents.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
