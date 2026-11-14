@extends('layouts.tenant')

@section('title', 'Permission Matrix — ' . $role->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-table-cells text-primary me-2"></i>Permission Matrix: {{ $role->name }}</h4>
            <p class="text-muted small mb-0">Granular module-by-module matrix control for custom agency role authorizations.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/workspace/roles" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles
            </a>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="toggleAllMatrix(true)">Select All</button>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="toggleAllMatrix(false)">Deselect All</button>
        </div>
    </div>

    <div class="card-box">
        <form action="/workspace/roles/{{ $role->id }}/permissions" method="POST" id="matrixForm">
            @csrf

            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle mb-0 text-center">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-start ps-3" style="width: 200px;">Module</th>
                            <th style="width: 80px;">View</th>
                            <th style="width: 80px;">Create</th>
                            <th style="width: 80px;">Edit</th>
                            <th style="width: 80px;">Delete</th>
                            <th style="width: 80px;">Approve</th>
                            <th style="width: 80px;">Assign</th>
                            <th style="width: 80px;">Transfer</th>
                            <th style="width: 80px;">Export</th>
                            <th style="width: 80px;">Manage</th>
                            <th style="width: 100px;">Row Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $actions = ['view', 'create', 'edit', 'delete', 'approve', 'assign', 'transfer', 'export', 'manage'];
                        @endphp

                        @foreach($modules as $mod)
                            <tr>
                                <td class="text-start ps-3 fw-bold text-dark text-capitalize bg-light">
                                    <i class="fa-solid fa-folder me-2 text-primary"></i> {{ $mod }}
                                </td>

                                @foreach($actions as $action)
                                    @php
                                        $slug = "{$mod}.{$action}";
                                        $permExists = $allPermissions->firstWhere('slug', $slug);
                                        $isChecked = in_array($slug, $assignedSlugs);
                                    @endphp
                                    <td>
                                        @if($permExists)
                                            <input type="checkbox" name="permissions[]" value="{{ $slug }}" class="form-check-input matrix-box row-{{ $mod }}" {{ $isChecked ? 'checked' : '' }} style="cursor: pointer; transform: scale(1.15);">
                                        @else
                                            <span class="text-muted opacity-25">—</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.7rem;" onclick="toggleRow('{{ $mod }}')">
                                        Toggle
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <span class="text-muted small">
                    <i class="fa-solid fa-info-circle me-1 text-info"></i> Changes take effect immediately across all users assigned to this role.
                </span>
                <div class="d-flex gap-2">
                    <a href="/workspace/roles" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                        <i class="fa-solid fa-shield-check me-2"></i> Save Permission Matrix
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleAllMatrix(state) {
        document.querySelectorAll('.matrix-box').forEach(cb => cb.checked = state);
    }
    function toggleRow(mod) {
        const boxes = document.querySelectorAll('.row-' + mod);
        if (boxes.length === 0) return;
        const allChecked = Array.from(boxes).every(cb => cb.checked);
        boxes.forEach(cb => cb.checked = !allChecked);
    }
</script>
@endsection

