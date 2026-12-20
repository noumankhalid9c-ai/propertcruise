@extends('layouts.admin')

@section('title', 'Global User Management — Super Admin')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-extrabold text-dark mb-1"><i class="fa-solid fa-users-gear text-primary me-2"></i>Global Platform User Directory</h3>
            <p class="text-muted small mb-0">Platform-wide overview of all registered agencies, staff, and system administrators.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/users/create" class="btn btn-primary rounded-pill px-3 btn-sm fw-bold">
                <i class="fa-solid fa-user-plus me-1"></i> Create User / Agency Staff
            </a>
            <a href="/admin/login-history" class="btn btn-outline-dark rounded-pill px-3 btn-sm">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Global Login History
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <form method="GET" action="/admin/users" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name, email, or phone..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="company_id" class="form-select form-select-sm">
                    <option value="">All Companies / Agencies</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="user_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="platform" {{ request('user_type') == 'platform' ? 'selected' : '' }}>Platform</option>
                    <option value="tenant_staff" {{ request('user_type') == 'tenant_staff' ? 'selected' : '' }}>Agency Staff</option>
                    <option value="public_user" {{ request('user_type') == 'public_user' ? 'selected' : '' }}>Public User</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100">Filter</button>
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Tenant / Company</th>
                        <th>Account Type</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Sign-In</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-dark bg-opacity-10 text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <a href="/admin/users/{{ $user->id }}" class="fw-bold text-dark text-decoration-none d-block">
                                            {{ $user->name }}
                                        </a>
                                        <span class="text-muted small">{{ $user->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($user->company)
                                    <span class="fw-medium text-primary">{{ $user->company->name }}</span>
                                    <span class="d-block small text-muted">{{ $user->company->city }}</span>
                                @else
                                    <span class="badge bg-dark-subtle text-dark border">Property Cruise Global</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1 small">
                                    {{ $user->user_type->value ?? 'tenant_staff' }}
                                </span>
                            </td>
                            <td>
                                @foreach($user->roles as $role)
                                    <span class="badge {{ $role->slug === 'super_admin' ? 'bg-danger' : 'bg-primary-subtle text-primary border border-primary-subtle' }} rounded-pill px-2 py-1 small">
                                        {{ $role->name }}
                                    </span>
                                @endforeach
                            </td>
                            <td>
                                @if($user->status === 'active' || ($user->is_active && $user->status !== 'suspended' && $user->status !== 'inactive'))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                @elseif($user->status === 'suspended')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Suspended</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <span class="small text-muted">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="/admin/users/{{ $user->id }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

