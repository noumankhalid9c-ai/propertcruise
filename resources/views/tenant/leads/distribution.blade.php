@extends('layouts.tenant')

@section('title', 'Lead Distribution')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-diagram-project text-primary me-2"></i>Agency Lead Distribution</h4>
    <p class="text-muted small mb-0">Assign {{ $tenant->name }} leads to your employees.</p>
</div>

<div class="card-box">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Lead Code</th>
                    <th>Client</th>
                    <th>Society / Size</th>
                    <th>Current Agent</th>
                    <th>Assign To Employee</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td class="fw-bold text-primary">{{ $lead->lead_code }}</td>
                        <td>{{ $lead->customer_name }} <div class="small text-muted">{{ $lead->phone }}</div></td>
                        <td class="small">{{ $lead->preferred_society ?: '—' }} {{ $lead->preferred_size }}</td>
                        <td>{{ $lead->assignedAgent?->name ?? 'Unassigned' }}</td>
                        <td>
                            <form method="POST" action="{{ route('workspace.leads.assign', $lead->id) }}" class="d-flex gap-2">
                                @csrf
                                <select name="assigned_user_id" class="form-select form-select-sm" required>
                                    <option value="">Select Employee...</option>
                                    @foreach($agents as $a)
                                        <option value="{{ $a->id }}" {{ $lead->assigned_user_id === $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-primary btn-sm">Assign</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No leads to distribute.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $leads->links() }}</div>
</div>
@endsection
