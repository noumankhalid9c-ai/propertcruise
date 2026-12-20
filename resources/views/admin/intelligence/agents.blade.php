@extends('layouts.admin')

@section('title', 'Global Agent Database')
@section('page_title', 'Global Agent Database')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="fw-bold text-white mb-0">Global Agent Directory</h4>
        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('admin.intel.agents') }}" class="d-flex gap-1">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, phone, agency..." class="form-control form-control-sm bg-dark text-light border-secondary">
                <button class="btn btn-sm btn-warning fw-bold">Search</button>
            </form>
            <a href="{{ route('admin.intel.export_agents') }}" class="btn btn-sm btn-outline-info">Export Agents CSV</a>
        </div>
    </div>

    <div class="card bg-dark border-secondary">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0" style="font-size:0.82rem;">
                <thead><tr><th>Name</th><th>Primary Phone</th><th>WhatsApp</th><th>Agency</th><th>Country / City</th><th>Listings</th><th>First Seen</th><th>Last Seen</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($agents as $a)
                        <tr>
                            <td class="fw-semibold text-white">{{ $a->name ?: '-' }}</td>
                            <td class="text-warning">{{ $a->primary_phone ?: '-' }}</td>
                            <td>{{ $a->whatsapp_number ?: '-' }}</td>
                            <td>{{ $a->agency_name ?: '-' }}</td>
                            <td>{{ $a->country?->name ?? '-' }} / {{ $a->city?->name ?? '-' }}</td>
                            <td><span class="badge bg-info text-dark">{{ $a->total_listings }}</span></td>
                            <td>{{ $a->first_seen_at?->format('d M Y') }}</td>
                            <td>{{ $a->last_seen_at?->format('d M Y') }}</td>
                            <td><span class="badge bg-success">{{ $a->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-4 text-secondary">No agents extracted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $agents->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
