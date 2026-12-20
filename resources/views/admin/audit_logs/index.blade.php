@extends('layouts.admin')

@section('title', 'Platform Audit Logs — Property Cruise Super Admin')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fa-solid fa-clipboard-list text-warning me-2"></i>Platform Audit Logs</h2>
            <p class="text-secondary mb-0">Immutable, secure audit trail of all platform-level actions, allocations, and administrative security events.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/audit-logs/export?{{ http_build_query(request()->all()) }}" class="btn btn-outline-success rounded-pill px-3">
                <i class="fa-solid fa-file-csv me-1"></i> Export Audit CSV
            </a>
            <a href="/admin" class="btn btn-outline-light rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="admin-card mb-4">
        <form method="GET" action="/admin/audit-logs" class="row g-3">
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Event Type</label>
                <select name="event" class="form-select bg-dark text-white border-secondary">
                    <option value="">All Events</option>
                    @foreach($events as $event)
                        <option value="{{ $event }}" {{ request('event') == $event ? 'selected' : '' }}>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Actor / User</label>
                <select name="user_id" class="form-select bg-dark text-white border-secondary">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-bold">From Date</label>
                <input type="date" name="start_date" class="form-control bg-dark text-white border-secondary" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-bold">To Date</label>
                <input type="date" name="end_date" class="form-control bg-dark text-white border-secondary" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                <a href="/admin/audit-logs" class="btn btn-outline-secondary rounded-pill px-3"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="admin-card">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small text-uppercase">
                        <th>ID</th>
                        <th>Timestamp</th>
                        <th>Event</th>
                        <th>User</th>
                        <th>Target Model</th>
                        <th>Target ID</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-muted font-monospace small">#{{ $log->id }}</td>
                            <td class="small">{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                            <td>
                                <span class="badge bg-secondary font-monospace">{{ $log->event }}</span>
                            </td>
                            <td>
                                @if($log->user)
                                    <span class="text-white fw-semibold">{{ $log->user->name }}</span>
                                @else
                                    <span class="text-muted">System / Automation</span>
                                @endif
                            </td>
                            <td class="small text-info font-monospace">{{ class_basename($log->auditable_type ?? 'N/A') }}</td>
                            <td class="font-monospace small text-muted">{{ $log->auditable_id ?? 'N/A' }}</td>
                            <td class="small text-white-50">{{ $log->description ?? '-' }}</td>
                            <td class="font-monospace small text-muted">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-secondary">
                                <i class="fa-solid fa-inbox fs-2 mb-2"></i>
                                <p class="mb-0">No audit log records found for the selected criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $logs->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection

