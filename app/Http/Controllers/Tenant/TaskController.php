<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AgencyTask;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = AgencyTask::with(['assignedUser:id,name', 'lead:id,customer_name', 'property:id,title']);

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        $tasks = $query->orderBy('due_date')->paginate($request->query('per_page', 20));

        return $this->success($tasks);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_user_id' => 'nullable|exists:users,id',
            'lead_id' => 'nullable|exists:leads,id',
            'property_id' => 'nullable|exists:properties,id',
            'deal_id' => 'nullable|exists:deals,id',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
        ]);

        $company = $this->tenantContext->getTenant();
        $task = AgencyTask::create(array_merge($validated, [
            'company_id' => $company->id,
            'created_by_user_id' => $request->user()->id,
            'status' => 'pending',
        ]));

        return $this->success($task, 'Task created successfully.', 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => 'required|in:pending,in_progress,completed,cancelled']);
        $task = AgencyTask::findOrFail($id);

        $task->update([
            'status' => $request->input('status'),
            'completed_at' => $request->input('status') === 'completed' ? now() : null,
        ]);

        return $this->success($task, 'Task status updated.');
    }
}

