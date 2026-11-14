@extends('layouts.tenant')

@section('title', 'Role & Permission Management')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-shield-halved text-primary me-2"></i>Roles & Access Control</h4>
            <p class="text-muted small mb-0">Manage predefined system roles and create custom agency job titles with granular permissions.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/workspace/users" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
                <i class="fa-solid fa-users me-1"></i> Staff Directory
            </a>
            <a href="/workspace/roles/create" class="btn btn-primary rounded-pill px-3 btn-sm shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Create Custom Role
            </a>
        </div>
    </div>

    <div class="card-box">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Role Title & Slug</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Assigned Users</th>
                        <th>Permissions</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-dark">{{ $role->name }}</div>
                                <code class="small text-muted">{{ $role->slug }}</code>
                            </td>
                            <td>
                                <span class="text-muted small">{{ $role->description ?? 'No description provided.' }}</span>
                            </td>
                            <td>
                                @if($role->is_system || $role->company_id === null)
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-lock me-1"></i> Predefined System
                                    </span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-building-user me-1"></i> Custom Agency Role
                                    </span>
                                @endif
                            </td>
                            <td>
                                <a href="/workspace/roles/{{ $role->id }}/users" class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1 text-decoration-none">
                                    <i class="fa-solid fa-users me-1"></i> {{ $role->users_count }} Staff
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-dark-subtle text-dark border rounded-pill px-2 py-1">
                                    {{ $role->permissions->count() }} Actions
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-flex justify-content-end align-items-center gap-1">
                                    @if(!$role->is_system && $role->company_id !== null)
                                        <a href="/workspace/roles/{{ $role->id }}/permissions" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" title="Configure Granular Matrix">
                                            <i class="fa-solid fa-list-check me-1"></i> Matrix
                                        </a>
                                        <a href="/workspace/roles/{{ $role->id }}/edit" class="btn btn-sm btn-outline-info rounded-pill px-2 py-1" title="Edit Role">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                    @endif

                                    <form action="/workspace/roles/{{ $role->id }}/duplicate" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" title="Duplicate Role">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </form>

                                    @if(!$role->is_system && $role->company_id !== null)
                                        <form action="/workspace/roles/{{ $role->id }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this custom role? Assigned users must be reassigned first.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1" title="Delete Role" {{ $role->users_count > 0 ? 'disabled' : '' }}>
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No roles found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

