@extends('layouts.tenant')

@section('title', 'Edit Role — ' . $role->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Role: {{ $role->name }}</h4>
            <p class="text-muted small mb-0">Update role name, description, and module authorizations.</p>
        </div>
        <a href="/workspace/roles" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles
        </a>
    </div>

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

        <form action="/workspace/roles/{{ $role->id }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted">Role Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $role->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted">Description</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description', $role->description) }}">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h6 class="fw-bold text-dark mb-0">Assigned Module Permissions</h6>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="toggleAllCheckboxes(true)">Select All</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" onclick="toggleAllCheckboxes(false)">Deselect All</button>
                </div>
            </div>

            <div class="row g-4 mb-4">
                @foreach($permissionsByModule as $module => $perms)
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 border rounded-3 bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                <span class="fw-bold text-uppercase small text-dark"><i class="fa-solid fa-folder me-1 text-primary"></i> {{ $module }}</span>
                                <input type="checkbox" class="form-check-input module-master" data-module="{{ $module }}" onchange="toggleModule(this, '{{ $module }}')">
                            </div>
                            <div class="d-flex flex-column gap-2">
                                @foreach($perms as $perm)
                                    <div class="form-check">
                                        <input class="form-check-input perm-box perm-{{ $module }}" type="checkbox" name="permissions[]" value="{{ $perm->slug }}" id="perm_{{ $perm->id }}" {{ in_array($perm->slug, old('permissions', $assignedPermissionSlugs)) ? 'checked' : '' }}>
                                        <label class="form-check-label small text-dark" for="perm_{{ $perm->id }}">
                                            {{ $perm->name }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="/workspace/roles" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class="fa-solid fa-save me-2"></i> Update Role
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleAllCheckboxes(status) {
        document.querySelectorAll('.perm-box').forEach(cb => cb.checked = status);
        document.querySelectorAll('.module-master').forEach(cb => cb.checked = status);
    }
    function toggleModule(master, module) {
        document.querySelectorAll('.perm-' + module).forEach(cb => cb.checked = master.checked);
    }
</script>
@endsection

