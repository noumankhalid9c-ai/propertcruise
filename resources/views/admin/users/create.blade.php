@extends('layouts.admin')

@section('title', 'Create User / Assign to Agency — Super Admin')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-extrabold text-white mb-1"><i class="fa-solid fa-user-plus text-primary me-2"></i>Create User / Agency Staff</h3>
            <p class="text-secondary small mb-0">Provision credentials and assign an employee to an agency workspace or platform management.</p>
        </div>
        <a href="/admin/users" class="btn btn-outline-light rounded-pill px-3 btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to User Directory
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger p-3 mb-4 rounded-3 small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="admin-card">
                <form action="/admin/users" method="POST">
                    @csrf

                    <!-- 1. AGENCY ASSIGNMENT & ACCOUNT TYPE -->
                    <h5 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2">
                        <i class="fa-solid fa-building text-info me-2"></i>1. Agency Workspace Assignment
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Target Agency / Company <span class="text-danger">*</span></label>
                            <select name="company_id" class="form-select bg-dark border-secondary text-white" required>
                                <option value="">-- Select Agency --</option>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}" {{ (old('company_id', $selectedCompanyId) == $company->id) ? 'selected' : '' }}>
                                        🏢 {{ $company->name }} ({{ $company->agency_code ?? ('PC-00' . $company->id) }}) — {{ $company->city }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-secondary small">The user will be created inside this agency's isolated workspace.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Account Type <span class="text-danger">*</span></label>
                            <select name="user_type" class="form-select bg-dark border-secondary text-white" required>
                                <option value="tenant_staff" {{ old('user_type', 'tenant_staff') === 'tenant_staff' ? 'selected' : '' }}>Agency Staff / Employee</option>
                                <option value="platform" {{ old('user_type') === 'platform' ? 'selected' : '' }}>Platform Staff (Super Admin Support)</option>
                                <option value="public_user" {{ old('user_type') === 'public_user' ? 'selected' : '' }}>Public Buyer / Seller</option>
                            </select>
                        </div>
                    </div>

                    <!-- 2. USER DETAILS -->
                    <h5 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2">
                        <i class="fa-solid fa-id-card text-warning me-2"></i>2. User Profile & Role
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Tariq Mahmood" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Login Username / Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="tariq@agency.pk" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Phone / WhatsApp</label>
                            <input type="text" name="phone" class="form-control bg-dark border-secondary text-white" placeholder="+92 300 1234567" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Role <span class="text-danger">*</span></label>
                            <select name="role_id" class="form-select bg-dark border-secondary text-white" required>
                                <option value="">-- Select Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }} {{ $role->is_system ? '(System Role)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Designation</label>
                            <input type="text" name="designation" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Senior Real Estate Agent" value="{{ old('designation') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Department</label>
                            <input type="text" name="department" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Sales / Commercial" value="{{ old('department', 'Sales') }}">
                        </div>
                    </div>

                    <!-- 3. ACCESS PASSWORD -->
                    <h5 class="fw-bold text-white mb-3 border-bottom border-secondary pb-2">
                        <i class="fa-solid fa-key text-success me-2"></i>3. Login Password
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="userPasswordInput" name="password" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="Min 6 characters" minlength="6" required>
                                <button type="button" class="btn btn-outline-info" onclick="generateUserPass()">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate
                                </button>
                            </div>
                            <div class="form-text text-secondary small">Click Generate to automatically create a secure password.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top border-secondary">
                        <a href="/admin/users" class="btn btn-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-5 fw-bold">
                            <i class="fa-solid fa-check me-2"></i> Create User Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function generateUserPass() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
        let pass = '';
        for (let i = 0; i < 10; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('userPasswordInput').value = pass;
    }
</script>
@endsection

