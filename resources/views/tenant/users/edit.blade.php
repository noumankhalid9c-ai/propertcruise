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

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">1. Personal &amp; Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Employee ID</label>
                            <input type="text" class="form-control bg-light fw-bold" value="{{ $user->employee_id ?: 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT) }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-4">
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

                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">2. Company Roles &amp; Designation</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Assigned Roles (Select one or more)</label>
                            <div class="row g-2 p-3 rounded-3 border bg-light">
                                @php $currentRoleSlugs = old('roles', $user->roles->pluck('slug')->all()); @endphp
                                @foreach($roles as $role)
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-check d-flex align-items-center gap-2 small mb-0" style="cursor:pointer;">
                                            <input class="form-check-input mt-0" type="checkbox" name="roles[]" value="{{ $role->slug }}" {{ in_array($role->slug, $currentRoleSlugs, true) ? 'checked' : '' }}>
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
                            <label class="form-label small fw-bold text-muted">Team</label>
                            <input type="text" name="team" class="form-control" value="{{ old('team', $user->team) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Employment Type</label>
                            <select name="employment_type" class="form-select">
                                @foreach(['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'intern' => 'Intern', 'probation' => 'Probation'] as $etVal => $etLabel)
                                    <option value="{{ $etVal }}" {{ old('employment_type', $user->employment_type) === $etVal ? 'selected' : '' }}>{{ $etLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Joining Date</label>
                            <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', optional($user->joining_date)->toDateString()) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Assigned Shift</label>
                            <select name="shift_id" class="form-select">
                                <option value="">Default Agency Shift</option>
                                @foreach(($shifts ?? collect()) as $sh)
                                    <option value="{{ $sh->id }}" {{ old('shift_id', $user->shift_id) == $sh->id ? 'selected' : '' }}>
                                        {{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(auth()->user()->isCompanyAdmin() || auth()->user()->hasPermission('payroll.manage') || auth()->user()->hasPermission('employees.manage'))
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Monthly Salary (PKR)</label>
                            <input type="number" step="0.01" min="0" name="base_salary" class="form-control" value="{{ old('base_salary', $user->base_salary) }}">
                        </div>
                        @endif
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

