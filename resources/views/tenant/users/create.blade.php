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

                <form action="/workspace/users" method="POST" enctype="multipart/form-data">
                    @csrf

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Personal &amp; Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Employee ID (Auto)</label>
                            <input type="text" class="form-control bg-light fw-bold" value="{{ $nextEmployeeId ?? 'Auto-generated' }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Usman Malik" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Login Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="usman@agency.pk" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Mobile Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="0321-7654321">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">WhatsApp Line</label>
                            <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp') }}" placeholder="0321-7654321">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Profile Picture</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Company Roles &amp; Designation</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Assigned Roles (Select one or more) <span class="text-danger">*</span></label>
                            <div class="row g-2 p-3 rounded-3 border bg-light">
                                @php $oldRoles = old('roles', []); @endphp
                                @foreach($roles as $role)
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-check d-flex align-items-center gap-2 small mb-0" style="cursor:pointer;">
                                            <input class="form-check-input mt-0" type="checkbox" name="roles[]" value="{{ $role->slug }}" {{ in_array($role->slug, $oldRoles, true) ? 'checked' : '' }}>
                                            <span>
                                                <strong>{{ $role->name }}</strong>
                                                <span class="text-muted">{{ $role->is_system ? '(Fixed)' : '(Custom)' }}</span>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-4">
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
                            <label class="form-label small fw-bold text-muted">Team</label>
                            <input type="text" name="team" class="form-control" value="{{ old('team') }}" placeholder="e.g. DHA Phase 8 Squad">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Employment Type</label>
                            <select name="employment_type" class="form-select">
                                <option value="full_time" {{ old('employment_type') === 'full_time' ? 'selected' : '' }}>Full Time</option>
                                <option value="part_time" {{ old('employment_type') === 'part_time' ? 'selected' : '' }}>Part Time</option>
                                <option value="contract" {{ old('employment_type') === 'contract' ? 'selected' : '' }}>Contract</option>
                                <option value="intern" {{ old('employment_type') === 'intern' ? 'selected' : '' }}>Intern</option>
                                <option value="probation" {{ old('employment_type') === 'probation' ? 'selected' : '' }}>Probation</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Joining Date</label>
                            <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Assigned Shift</label>
                            <select name="shift_id" class="form-select">
                                <option value="">Default Agency Shift</option>
                                @foreach(($shifts ?? collect()) as $sh)
                                    <option value="{{ $sh->id }}" {{ old('shift_id') == $sh->id ? 'selected' : '' }}>
                                        {{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(auth()->user()->isCompanyAdmin() || auth()->user()->hasPermission('payroll.manage') || auth()->user()->hasPermission('employees.manage'))
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Monthly Salary (PKR)</label>
                            <input type="number" step="0.01" min="0" name="base_salary" class="form-control" value="{{ old('base_salary') }}" placeholder="Optional">
                        </div>
                        @endif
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

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">3. Account Credentials &amp; Status</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Onboarding Method</label>
                            <select name="creation_mode" class="form-select" id="creationModeSelect" onchange="togglePasswordFields()">
                                <option value="password" {{ old('creation_mode', 'password') === 'password' ? 'selected' : '' }}>Set Temporary Password Now</option>
                                <option value="invite" {{ old('creation_mode') === 'invite' ? 'selected' : '' }}>Send Secure Invitation Link</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Account Status</label>
                            <select name="status" class="form-select">
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                <option value="pending_invitation" {{ old('status') === 'pending_invitation' ? 'selected' : '' }}>Pending Invitation</option>
                            </select>
                        </div>
                        <div class="col-md-6 password-field-group">
                            <label class="form-label small fw-bold text-muted">Temporary Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="empPassword" class="form-control" placeholder="Min 8 characters">
                        </div>
                        <div class="col-md-6 password-field-group">
                            <label class="form-label small fw-bold text-muted">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" id="empPasswordConf" class="form-control" placeholder="Repeat password">
                        </div>
                    </div>

                    <script>
                        function togglePasswordFields() {
                            const mode = document.getElementById('creationModeSelect').value;
                            const isInvite = mode === 'invite';
                            document.querySelectorAll('.password-field-group').forEach(el => {
                                el.style.display = isInvite ? 'none' : 'block';
                            });
                            document.getElementById('empPassword').required = !isInvite;
                            document.getElementById('empPasswordConf').required = !isInvite;
                        }
                        togglePasswordFields();
                    </script>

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

