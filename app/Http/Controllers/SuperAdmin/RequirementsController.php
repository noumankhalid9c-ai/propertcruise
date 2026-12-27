<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\InventoryProperty;
use App\Models\InventoryRequirementComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RequirementsController extends Controller
{
    public function index(Request $request): View
    {
        $baseQuery = InventoryProperty::query()
            ->whereNotNull('requirements')
            ->whereRaw("TRIM(requirements) != ''");

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where(function ($q) {
                $q->where('requirement_status', 'Open')->orWhereNull('requirement_status');
            })->count(),
            'in_progress' => (clone $baseQuery)->where('requirement_status', 'In Progress')->count(),
            'matched' => (clone $baseQuery)->where('requirement_status', 'Matched')->count(),
            'closed' => (clone $baseQuery)->where('requirement_status', 'Closed')->count(),
        ];

        $query = (clone $baseQuery)
            ->with([
                'requirementUpdatedBy:id,name',
                'requirementComments.user:id,name',
            ])
            ->withCount('requirementComments');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(COALESCE(requirements, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(remarks, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(phase, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(block, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(plot_no, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(dealer_name, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(estate, "")) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(phone_number, "")) LIKE ?', [$like]);
            });
        }

        if ($phase = trim((string) $request->input('phase', ''))) {
            $query->where('phase', $phase);
        }

        if ($reqStatus = trim((string) $request->input('requirement_status', ''))) {
            $query->where('requirement_status', $reqStatus);
        }

        if ($workingUserId = $request->input('working_user_id')) {
            $uid = (int) $workingUserId;
            $query->where(function ($q) use ($uid) {
                $q->where('requirement_updated_by', $uid)
                    ->orWhereHas('requirementComments', fn ($cq) => $cq->where('user_id', $uid));
            });
        }

        $items = $query
            ->orderByRaw('COALESCE(requirement_updated_at, updated_at) DESC')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $phases = (clone $baseQuery)
            ->whereNotNull('phase')
            ->where('phase', '!=', '')
            ->distinct()
            ->orderBy('phase')
            ->pluck('phase');

        $workerIds = InventoryRequirementComment::query()
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id')
            ->merge(
                (clone $baseQuery)->whereNotNull('requirement_updated_by')->distinct()->pluck('requirement_updated_by')
            )
            ->unique()
            ->values();

        $workers = User::query()
            ->whereIn('id', $workerIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.requirements.index', [
            'items' => $items,
            'stats' => $stats,
            'phases' => $phases,
            'workers' => $workers,
            'statuses' => InventoryProperty::REQUIREMENT_STATUSES,
        ]);
    }

    public function showHistory(int $id): JsonResponse
    {
        $property = InventoryProperty::with([
            'requirementUpdatedBy:id,name',
            'requirementComments.user:id,name',
        ])->findOrFail($id);

        return response()->json([
            'ok' => true,
            'property' => [
                'id' => $property->id,
                'sheet_date' => $property->sheet_date,
                'phase' => $property->phase,
                'block' => $property->block,
                'plot_no' => $property->plot_no,
                'demand' => $property->demand,
                'size' => $property->size,
                'corner_road' => $property->corner_road,
                'dealer_name' => $property->dealer_name,
                'estate' => $property->estate,
                'phone_number' => $property->phone_number,
                'remarks' => $property->remarks,
                'requirements' => $property->requirements,
                'requirement_status' => $property->requirement_status ?: 'Open',
                'requirement_updated_at' => optional($property->requirement_updated_at)->format('d M Y, h:i A'),
                'requirement_updated_by_name' => $property->requirementUpdatedBy?->name,
            ],
            'history' => $property->requirementComments->map(fn (InventoryRequirementComment $c) => $this->formatComment($c))->values(),
        ]);
    }

    public function storeComment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $property = InventoryProperty::findOrFail($id);

        $validated = $request->validate([
            'comment' => 'nullable|string|max:2000',
            'requirement_status' => 'nullable|string|in:' . implode(',', InventoryProperty::REQUIREMENT_STATUSES),
            'requirements' => 'nullable|string|max:2000',
        ]);

        $commentText = trim((string) ($validated['comment'] ?? ''));
        $newStatus = $validated['requirement_status'] ?? null;
        $hasNewReq = array_key_exists('requirements', $validated);
        $newReq = $hasNewReq ? trim((string) ($validated['requirements'] ?? '')) : null;

        $oldStatus = $property->requirement_status ?: 'Open';
        $oldReq = trim((string) ($property->requirements ?? ''));

        $statusChanged = $newStatus !== null && $newStatus !== $oldStatus;
        $reqChanged = $hasNewReq && $newReq !== $oldReq;

        if ($commentText === '' && ! $statusChanged && ! $reqChanged) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Please enter a comment or update the status/requirement.'], 422);
            }
            return back()->withErrors(['comment' => 'Please enter a comment or update the status/requirement.']);
        }

        $updates = [
            'requirement_updated_at' => now(),
            'requirement_updated_by' => Auth::id(),
        ];

        if ($statusChanged) {
            $updates['requirement_status'] = $newStatus;
        }
        if ($reqChanged) {
            $updates['requirements'] = $newReq;
        }

        $property->update($updates);

        if ($reqChanged) {
            InventoryRequirementComment::create([
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'requirement_updated',
                'old_value' => $oldReq !== '' ? $oldReq : null,
                'new_value' => $newReq !== '' ? $newReq : null,
                'comment' => $newReq !== '' ? "Updated requirement: {$newReq}" : 'Cleared requirement.',
            ]);
        }

        if ($statusChanged) {
            InventoryRequirementComment::create([
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'status_changed',
                'old_value' => $oldStatus,
                'new_value' => $newStatus,
                'comment' => "Changed status from {$oldStatus} to {$newStatus}",
            ]);
        }

        if ($commentText !== '') {
            InventoryRequirementComment::create([
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'comment',
                'comment' => $commentText,
            ]);
        }

        $property->load(['requirementUpdatedBy:id,name', 'requirementComments.user:id,name']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Comment & history saved.',
                'requirement_status' => $property->requirement_status ?: 'Open',
                'requirements' => $property->requirements,
                'requirement_updated_by_name' => $property->requirementUpdatedBy?->name,
                'requirement_updated_at' => optional($property->requirement_updated_at)->format('d M Y, h:i A'),
                'history' => $property->requirementComments->map(fn (InventoryRequirementComment $c) => $this->formatComment($c))->values(),
            ]);
        }

        return back()->with('success', 'Comment & history saved.');
    }

    private function formatComment(InventoryRequirementComment $c): array
    {
        return [
            'id' => $c->id,
            'action' => $c->action,
            'user_name' => $c->user?->name ?? 'System',
            'comment' => $c->comment,
            'old_value' => $c->old_value,
            'new_value' => $c->new_value,
            'created_at' => optional($c->created_at)->format('d M Y, h:i A'),
            'created_ago' => optional($c->created_at)->diffForHumans(),
        ];
    }
}
