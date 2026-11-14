@extends('layouts.tenant')

@section('title', 'Edit ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-user-pen text-primary me-2"></i>Edit Employee Profile</h4>
            <p class="text-muted small mb-0">Modify contact information, branch location, and operational roles.</p>
        </div>
        <a href="/workspace/users/{{ $user->id }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Cancel
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card-box">
                @if ($errors->any())
                    <div class="alert alert-danger p-3 mb-4 rounded-3 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="/workspace/users/{{ $user->id }}" method="POST">
                    @csrf
                    @method('PUT')

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Personal & Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Mobile Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">WhatsApp Line</label>
                            <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp', $user->whatsapp) }}">
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Company Role & Designation</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Assigned Role</label>
                            <select name="role" class="form-select">
                                @php $currentRoleSlug = $user->roles->first()?->slug; @endphp
                                @foreach($roles as $role)
                                    <option value="{{ $role->slug }}" {{ old('role', $currentRoleSlug) == $role->slug ? 'selected' : '' }}>
                                        {{ $role->name }} {{ $role->is_system ? '(System)' : '(Custom)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation', $user->designation) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Department</label>
                            <input type="text" name="department" class="form-control" value="{{ old('department', $user->department) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Branch / Office</label>
                            <input type="text" name="branch" class="form-control" value="{{ old('branch', $user->branch) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Reports To (Manager)</label>
                            <select name="manager_id" class="form-select">
                                <option value="">None / Direct Report</option>
                                @foreach($managers as $mgr)
                                    <option value="{{ $mgr->id }}" {{ old('manager_id', $user->manager_id) == $mgr->id ? 'selected' : '' }}>
                                        {{ $mgr->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="/workspace/users/{{ $user->id }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                            <i class="fa-solid fa-save me-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

