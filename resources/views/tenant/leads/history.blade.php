@extends('layouts.tenant')

@section('title', 'Lead History')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-timeline text-primary me-2"></i>Agency Lead History</h4>
    <p class="text-muted small mb-0">Assignment and activity history for {{ $tenant->name }} leads.</p>
</div>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date / Time</th>
                    <th>Lead</th>
                    <th>Action</th>
                    <th>Assigned To</th>
                    <th>By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                        <td class="fw-bold text-primary">{{ $log->lead?->lead_code ?? '—' }} <span class="text-muted fw-normal">{{ $log->lead?->customer_name }}</span></td>
                        <td><span class="badge bg-info-subtle text-dark text-uppercase">{{ $log->action }}</span></td>
                        <td>{{ $log->assignedToUser?->name ?? '—' }}</td>
                        <td>{{ $log->assignedByUser?->name ?? 'System' }}</td>
                        <td class="small text-muted">{{ $log->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No lead history recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
