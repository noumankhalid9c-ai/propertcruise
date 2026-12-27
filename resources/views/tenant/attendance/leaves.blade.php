@extends('layouts.tenant')

@section('title', 'Leave Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-plane-departure text-primary me-2"></i>Leave Management</h4>
        <p class="text-muted small mb-0">Apply for leave, track balances, and manage approvals in {{ $tenant->name }}</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-box mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Apply for Leave</h6>
            <form method="POST" action="{{ route('workspace.attendance.leaves.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Leave Type</label>
                    <select name="leave_type" class="form-select form-select-sm" required>
                        <option value="annual">Annual Leave</option>
                        <option value="sick">Sick Leave</option>
                        <option value="casual">Casual Leave</option>
                        <option value="emergency">Emergency Leave</option>
                        <option value="unpaid">Unpaid Leave</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Start Date</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">End Date</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Reason</label>
                    <textarea name="reason" class="form-control form-control-sm" rows="2" required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Supporting Document (Optional)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm">
                </div>
                <button class="btn btn-primary btn-sm w-100 rounded-pill fw-bold">Submit Leave Request</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-box">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Leave Requests</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Dates</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $lr)
                            <tr>
                                <td class="fw-semibold">{{ $lr->user?->name }}</td>
                                <td class="text-capitalize">{{ $lr->leave_type }}</td>
                                <td class="small">{{ $lr->start_date->format('d M') }} – {{ $lr->end_date->format('d M Y') }}</td>
                                <td>{{ $lr->total_days }}</td>
                                <td>
                                    <span class="badge {{ $lr->status === 'approved' ? 'bg-success' : ($lr->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">
                                        {{ $lr->status }}
                                    </span>
                                </td>
                                <td>
                                    @if($isHr && $lr->status === 'pending')
                                        <form method="POST" action="{{ route('workspace.attendance.leaves.action', $lr->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('workspace.attendance.leaves.action', $lr->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button class="btn btn-xs btn-outline-danger py-0 px-2">Reject</button>
                                        </form>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No leave requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $requests->links() }}</div>
        </div>
    </div>
</div>
@endsection
