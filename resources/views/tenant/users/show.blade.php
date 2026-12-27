@extends('layouts.tenant')

@section('title', $user->name . ' — Employee Profile')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-id-badge text-primary me-2"></i>Employee Details</h4>
            <p class="text-muted small mb-0">Overview of staff credentials, operational assignments, and activity logs.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/workspace/users" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Staff List
            </a>
            <a href="/workspace/users/{{ $user->id }}/edit" class="btn btn-primary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Profile
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- LEFT COLUMN: USER CARD -->
        <div class="col-lg-4">
            <div class="card-box text-center p-4">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center fw-bold fs-2 mb-3" style="width: 80px; height: 80px;">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $user->name }}</h5>
                <p class="text-muted small mb-2">{{ $user->designation ?? 'Real Estate Consultant' }}</p>

                <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                    @foreach($user->roles as $role)
                        <span class="badge bg-primary rounded-pill px-3 py-1">{{ $role->name }}</span>
                    @endforeach
                    @if($user->status === 'active' || ($user->is_active && $user->status !== 'suspended'))
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                    @elseif($user->status === 'suspended')
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Suspended</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Inactive</span>
                    @endif
                </div>

                <hr>

                <!-- STATUS ACTIONS -->
                <h6 class="fw-bold text-dark text-start mb-3 small">Account Actions</h6>
                <div class="d-grid gap-2">
                    @if($user->status !== 'suspended')
                        <form action="/workspace/users/{{ $user->id }}/status" method="POST" onsubmit="return confirm('Are you sure you want to suspend this employee?');">
                            @csrf
                            <input type="hidden" name="status" value="suspended">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill">
                                <i class="fa-solid fa-ban me-1"></i> Suspend Account
                            </button>
                        </form>
                    @else
                        <form action="/workspace/users/{{ $user->id }}/status" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="btn btn-outline-success btn-sm w-100 rounded-pill">
                                <i class="fa-solid fa-check me-1"></i> Reactivate Account
                            </button>
                        </form>
                    @endif

                    @if($user->is_active && $user->status !== 'inactive')
                        <form action="/workspace/users/{{ $user->id }}/status" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="inactive">
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100 rounded-pill">
                                <i class="fa-solid fa-user-lock me-1"></i> Deactivate Account
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: METRICS & DETAILS -->
        <div class="col-lg-8">
            <div class="card-box mb-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Employment Information</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Official Email</span>
                        <span class="fw-semibold text-dark">{{ $user->email }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Phone / WhatsApp</span>
                        <span class="fw-semibold text-dark">{{ $user->phone ?? '—' }} / {{ $user->whatsapp ?? '—' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Department</span>
                        <span class="fw-semibold text-dark">{{ $user->department ?? 'General' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Branch</span>
                        <span class="fw-semibold text-dark">{{ $user->branch ?? 'Main Branch' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Reports To</span>
                        <span class="fw-semibold text-dark">{{ $user->manager->name ?? 'Direct Agency Report' }}</span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted small d-block">Joining Date</span>
                        <span class="fw-semibold text-dark">{{ $user->joining_date ? $user->joining_date->format('M d, Y') : 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <!-- RECENT LOGIN AUDIT -->
            <div class="card-box">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="fw-bold text-dark mb-0">Recent Sign-In History</h6>
                    <a href="/workspace/users/{{ $user->id }}/login-history" class="small text-primary text-decoration-none fw-bold">
                        View All Logs <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Device / Browser</th>
                                <th>IP Address</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($loginHistory as $log)
                                <tr>
                                    <td class="small">{{ $log->login_at->format('M d, Y · h:i A') }}</td>
                                    <td class="small">{{ $log->browser }} ({{ $log->platform }})</td>
                                    <td class="small"><code>{{ $log->ip_address }}</code></td>
                                    <td>
                                        @if($log->status === 'successful')
                                            <span class="badge bg-success-subtle text-success small">Success</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger small">Failed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted small">No sign-in records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

