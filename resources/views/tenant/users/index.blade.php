@extends('layouts.tenant')

@section('title', 'Employee Management')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-users text-primary me-2"></i>Company Employees & Staff</h4>
            <p class="text-muted small mb-0">Manage agency consultants, managers, role assignments, and workspace account statuses.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/workspace/roles" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
                <i class="fa-solid fa-shield-halved me-1"></i> Custom Roles
            </a>
            <a href="/workspace/users/create" class="btn btn-primary rounded-pill px-3 btn-sm shadow-sm">
                <i class="fa-solid fa-user-plus me-1"></i> Add New Employee
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card-box mb-4 p-3">
        <form method="GET" action="/workspace/users" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name, email, phone, or title..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" {{ request('role') == $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                    @endforeach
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
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm rounded-pill w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                @if(request()->anyFilled(['search', 'role', 'status']))
                    <a href="/workspace/users" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="fa-solid fa-xmark"></i></a>
                @endif
            </div>
        </form>
    </div>

    <!-- USER TABLE -->
    <div class="card-box">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Employee</th>
                        <th>Contact</th>
                        <th>Designation & Dept</th>
                        <th>Assigned Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $emp)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                        {{ strtoupper(substr($emp->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <a href="/workspace/users/{{ $emp->id }}" class="fw-bold text-dark text-decoration-none d-block">
                                            {{ $emp->name }}
                                        </a>
                                        <span class="text-muted small">{{ $emp->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark">{{ $emp->phone ?? '—' }}</div>
                                @if($emp->whatsapp)
                                    <span class="badge bg-success-subtle text-success small" style="font-size: 0.7rem;"><i class="fa-brands fa-whatsapp"></i> {{ $emp->whatsapp }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium text-dark small">{{ $emp->designation ?? 'Consultant' }}</div>
                                <span class="text-muted small">{{ $emp->department ?? 'Sales' }}</span>
                            </td>
                            <td>
                                @foreach($emp->roles as $role)
                                    <span class="badge {{ $role->is_system ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-info-subtle text-info border border-info-subtle' }} rounded-pill px-2 py-1 small">
                                        {{ $role->name }}
                                    </span>
                                @endforeach
                            </td>
                            <td>
                                @if($emp->status === 'active' || ($emp->is_active && $emp->status !== 'suspended' && $emp->status !== 'inactive'))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                @elseif($emp->status === 'suspended')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Suspended</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <span class="small text-muted">{{ $emp->last_login_at ? $emp->last_login_at->diffForHumans() : 'Never' }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-sm btn-outline-light text-dark rounded-circle" type="button" data-bs-toggle="dropdown">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><a class="dropdown-item small" href="/workspace/users/{{ $emp->id }}"><i class="fa-solid fa-eye text-primary me-2"></i> View Profile</a></li>
                                        <li><a class="dropdown-item small" href="/workspace/users/{{ $emp->id }}/edit"><i class="fa-solid fa-pen-to-square text-info me-2"></i> Edit Details</a></li>
                                        <li><a class="dropdown-item small" href="/workspace/users/{{ $emp->id }}/login-history"><i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i> Login History</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        @if($emp->status !== 'suspended')
                                            <li>
                                                <form action="/workspace/users/{{ $emp->id }}/status" method="POST" onsubmit="return confirm('Suspend this user account?');">
                                                    @csrf
                                                    <input type="hidden" name="status" value="suspended">
                                                    <button type="submit" class="dropdown-item small text-danger"><i class="fa-solid fa-ban me-2"></i> Suspend User</button>
                                                </form>
                                            </li>
                                        @else
                                            <li>
                                                <form action="/workspace/users/{{ $emp->id }}/status" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="dropdown-item small text-success"><i class="fa-solid fa-check me-2"></i> Reactivate User</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-user-slash fs-1 d-block mb-2 text-secondary"></i>
                                No employees found matching the specified criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

