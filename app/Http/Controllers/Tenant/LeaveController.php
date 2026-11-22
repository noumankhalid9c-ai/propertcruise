<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\Operations\LeaveService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected LeaveService $leaveService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $status = $request->query('status');
        $userId = $request->query('user_id');

        $requests = $this->leaveService->getCompanyLeaveRequests($company, $status, $userId ? (int)$userId : null);

        return $this->success($requests);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'leave_type' => 'required|in:annual,sick,casual,unpaid',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        $leave = $this->leaveService->applyLeave($request->user(), $validated);

        return $this->success($leave, 'Leave application submitted successfully.', 201);
    }

    public function balance(Request $request): JsonResponse
    {
        $balance = $this->leaveService->getLeaveBalance($request->user());

        return $this->success($balance);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $leave = LeaveRequest::where('company_id', $company->id)->findOrFail($id);

        $approved = $this->leaveService->approveLeave($leave, $request->user());

        return $this->success($approved, 'Leave request approved successfully.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $leave = LeaveRequest::where('company_id', $company->id)->findOrFail($id);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:255',
        ]);

        $rejected = $this->leaveService->rejectLeave($leave, $request->user(), $validated['rejection_reason']);

        return $this->success($rejected, 'Leave request rejected.');
    }
}

