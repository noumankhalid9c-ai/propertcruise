@extends('layouts.admin')

@section('title', 'Global Login Audit — Super Admin')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Platform Global Sign-In Audit</h3>
            <p class="text-muted small mb-0">Platform-wide log of authentication attempts, device fingerprints, and access status.</p>
        </div>
        <a href="/admin/users" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-users me-1"></i> User Directory
        </a>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <form method="GET" action="/admin/login-history" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Filter by user name or email..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses (Success & Failed)</option>
                    <option value="successful" {{ request('status') == 'successful' ? 'selected' : '' }}>Successful</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100">Apply Filter</button>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Tenant / Company</th>
                        <th>Timestamp</th>
                        <th>Device / Browser</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Logout</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $log)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $log->user->name ?? 'Deleted User' }}</div>
                                <span class="small text-muted">{{ $log->user->email ?? '—' }}</span>
                            </td>
                            <td>
                                @if($log->company)
                                    <span class="text-primary fw-medium small">{{ $log->company->name }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary small">Global Platform</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-medium small text-dark">{{ $log->login_at->format('M d, Y · h:i:s A') }}</span>
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $log->login_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <span class="small text-dark">{{ $log->browser }}</span>
                                <span class="text-muted small">({{ $log->platform }})</span>
                            </td>
                            <td>
                                <code class="text-primary small">{{ $log->ip_address }}</code>
                            </td>
                            <td>
                                @if($log->status === 'successful')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small">Success</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 small" title="{{ $log->failure_reason }}">
                                        Failed ({{ $log->failure_reason }})
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="small text-muted">{{ $log->logout_at ? $log->logout_at->format('h:i A') : '—' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No sign-in records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($histories->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

