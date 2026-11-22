@extends('layouts.admin')

@section('title', $user->name . ' — User Overview')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1"><i class="fa-solid fa-user-shield text-primary me-2"></i>User Profile & Audit</h3>
            <p class="text-muted small mb-0">Platform administrator oversight for account credentials and tenant association.</p>
        </div>
        <a href="/admin/users" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to User Directory
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="rounded-circle bg-dark bg-opacity-10 text-dark d-inline-flex align-items-center justify-content-center fw-bold fs-2 mb-3" style="width: 80px; height: 80px;">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $user->name }}</h5>
                <p class="text-muted small mb-2">{{ $user->email }}</p>

                <div class="d-flex justify-content-center gap-2 mb-3">
                    @foreach($user->roles as $role)
                        <span class="badge {{ $role->slug === 'super_admin' ? 'bg-danger' : 'bg-primary' }} rounded-pill px-3 py-1">{{ $role->name }}</span>
                    @endforeach
                    @if($user->status === 'active' || ($user->is_active && $user->status !== 'suspended'))
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                    @elseif($user->status === 'suspended')
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Suspended</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Inactive</span>
                    @endif
                </div>

                <hr>

                <h6 class="fw-bold text-start mb-3 small">Administrative Actions</h6>
                <form action="/admin/users/{{ $user->id }}/status" method="POST" class="d-grid gap-2">
                    @csrf
                    <div class="input-group input-group-sm mb-2">
                        <select name="status" class="form-select">
                            <option value="active" {{ $user->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $user->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ $user->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                        <button type="submit" class="btn btn-dark">Update Status</button>
                    </div>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for status change (optional)">
                </form>

                <hr>

                <h6 class="fw-bold text-start mb-2 small"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Assign / Change Role</h6>
                <form action="/admin/users/{{ $user->id }}/role" method="POST" class="d-grid gap-2">
                    @csrf
                    <div class="input-group input-group-sm mb-2">
                        <select name="role_id" class="form-select" required>
                            <option value="">-- Choose Role --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ $user->roles->contains('id', $role->id) ? 'selected' : '' }}>
                                    {{ $role->name }} {{ $role->is_system ? '(System)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary fw-bold">Update Role</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Account & Association Details</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Company Workspace</span>
                        <span class="fw-semibold text-dark">{{ $user->company->name ?? 'Global Platform Account' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Account Type</span>
                        <span class="fw-semibold text-dark">{{ $user->user_type->value }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Phone Number</span>
                        <span class="fw-semibold text-dark">{{ $user->phone ?? '—' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Designation</span>
                        <span class="fw-semibold text-dark">{{ $user->designation ?? '—' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Created At</span>
                        <span class="fw-semibold text-dark">{{ $user->created_at->format('M d, Y · h:i A') }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Email Verified At</span>
                        <span class="fw-semibold text-dark">{{ $user->email_verified_at ? $user->email_verified_at->format('M d, Y') : 'Unverified' }}</span>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="fw-bold text-dark mb-0">Recent Sign-In Sessions</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Device / Browser</th>
                                <th>IP Address</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($loginHistory as $log)
                                <tr>
                                    <td class="small">{{ $log->login_at->format('M d, Y · h:i A') }}</td>
                                    <td class="small">{{ $log->browser }} ({{ $log->platform }})</td>
                                    <td class="small"><code>{{ $log->ip_address }}</code></td>
                                    <td>
                                        @if($log->status === 'successful')
                                            <span class="badge bg-success-subtle text-success small">Success</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger small">Failed ({{ $log->failure_reason }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted small">No login history recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

