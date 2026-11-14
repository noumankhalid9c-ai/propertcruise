@extends('layouts.tenant')

@section('title', 'Login History — ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Sign-In History: {{ $user->name }}</h4>
            <p class="text-muted small mb-0">Detailed access logs, IP tracking, and authentication timestamps for this staff member.</p>
        </div>
        <a href="/workspace/users/{{ $user->id }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to User Profile
        </a>
    </div>

    <div class="card-box">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Login Timestamp</th>
                        <th>Device & Browser</th>
                        <th>Operating System</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Logout Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $item)
                        <tr>
                            <td class="ps-3 fw-semibold text-dark">
                                {{ $item->login_at->format('M d, Y · h:i:s A') }}
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $item->login_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <i class="fa-solid fa-desktop text-muted me-1"></i>
                                <span class="fw-medium">{{ $item->browser ?? 'Browser' }}</span>
                            </td>
                            <td>
                                <span class="text-secondary">{{ $item->platform ?? 'OS' }}</span>
                            </td>
                            <td>
                                <code class="text-primary">{{ $item->ip_address ?? '127.0.0.1' }}</code>
                            </td>
                            <td>
                                @if($item->status === 'successful')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-circle-check me-1"></i> Successful
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">
                                        <i class="fa-solid fa-circle-xmark me-1"></i> Failed ({{ $item->failure_reason ?? 'Denied' }})
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($item->logout_at)
                                    <span class="text-muted small">{{ $item->logout_at->format('M d, Y · h:i A') }}</span>
                                @else
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1">Session Ended / Unrecorded</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-clock fs-1 d-block mb-2 text-secondary"></i>
                                No sign-in activity recorded for this user yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($history->hasPages())
            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                {{ $history->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

