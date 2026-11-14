@extends('layouts.tenant')

@section('title', 'Add New Employee')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-user-plus text-primary me-2"></i>Add New Employee</h4>
            <p class="text-muted small mb-0">Create staff credentials, assign department and set operational role.</p>
        </div>
        <a href="/workspace/users" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Staff List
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

                <form action="/workspace/users" method="POST">
                    @csrf

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Personal & Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Usman Malik" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="usman@apexproperties.pk" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Mobile Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="0321-7654321">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">WhatsApp Line</label>
                            <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp') }}" placeholder="0321-7654321">
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Company Role & Designation</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Assigned Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="">Select Role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->slug }}" {{ old('role') == $role->slug ? 'selected' : '' }}>
                                        {{ $role->name }} {{ $role->is_system ? '(System)' : '(Custom)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation') }}" placeholder="e.g. Senior Property Consultant">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Department</label>
                            <input type="text" name="department" class="form-control" value="{{ old('department', 'Sales') }}" placeholder="Sales / Rental / Accounts">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Branch / Office</label>
                            <input type="text" name="branch" class="form-control" value="{{ old('branch', 'DHA Phase 6 Head Office') }}" placeholder="Office Branch">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Reports To (Manager)</label>
                            <select name="manager_id" class="form-select">
                                <option value="">None / Direct Report</option>
                                @foreach($managers as $mgr)
                                    <option value="{{ $mgr->id }}" {{ old('manager_id') == $mgr->id ? 'selected' : '' }}>
                                        {{ $mgr->name }} ({{ $mgr->designation ?? 'Manager' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Account Credentials</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Temporary Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="/workspace/users" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                            <i class="fa-solid fa-check me-2"></i> Create Employee Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

