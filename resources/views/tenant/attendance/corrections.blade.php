@extends('layouts.tenant')

@section('title', 'Attendance Corrections')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Attendance Corrections &amp; Approvals</h4>
    <p class="text-muted small mb-0">Submit missing check-in/check-out requests. All approved edits preserve original timestamps in the audit log.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-box">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Request Attendance Correction</h6>
            <form method="POST" action="{{ route('workspace.attendance.corrections.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Date</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Requested Check In</label>
                        <input type="time" name="requested_check_in" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Requested Check Out</label>
                        <input type="time" name="requested_check_out" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Reason</label>
                    <textarea name="reason" class="form-control form-control-sm" rows="3" required></textarea>
                </div>
                <button class="btn btn-primary btn-sm w-100 rounded-pill fw-bold">Submit Correction Request</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-box">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Correction Requests</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Requested</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($corrections as $c)
                            <tr>
                                <td class="fw-semibold">{{ $c->user?->name }}</td>
                                <td>{{ $c->date->format('d M Y') }}</td>
                                <td class="small">
                                    In: {{ $c->requested_check_in_at?->format('H:i') ?? '—' }} /
                                    Out: {{ $c->requested_check_out_at?->format('H:i') ?? '—' }}
                                </td>
                                <td class="small">{{ $c->reason }}</td>
                                <td>
                                    <span class="badge {{ $c->status === 'approved' ? 'bg-success' : ($c->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">
                                        {{ $c->status }}
                                    </span>
                                </td>
                                <td>
                                    @if($isHr && $c->status === 'pending')
                                        <form method="POST" action="{{ route('workspace.attendance.corrections.action', $c->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-xs btn-success py-0 px-2">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('workspace.attendance.corrections.action', $c->id) }}" class="d-inline">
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
                            <tr><td colspan="6" class="text-center text-muted py-4">No correction requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $corrections->links() }}</div>
        </div>
    </div>
</div>
@endsection
