@extends('layouts.tenant')

@section('title', 'Assigned Users — ' . $role->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-users text-primary me-2"></i>Staff Assigned to: {{ $role->name }}</h4>
            <p class="text-muted small mb-0">List of all active agency employees holding this role.</p>
        </div>
        <a href="/workspace/roles" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles
        </a>
    </div>

    <div class="card-box">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Employee</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Designation</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $emp)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">{{ $emp->name }}</td>
                            <td>{{ $emp->email }}</td>
                            <td>{{ $emp->phone ?? '—' }}</td>
                            <td>{{ $emp->designation ?? 'Consultant' }}</td>
                            <td>
                                @if($emp->status === 'active' || ($emp->is_active && $emp->status !== 'suspended'))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">{{ ucfirst($emp->status ?? 'Inactive') }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="/workspace/users/{{ $emp->id }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    View Profile
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No employees currently assigned to this role.</td>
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

