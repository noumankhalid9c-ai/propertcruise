<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModeratePropertyRequest;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Services\Marketplace\PropertyModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyModerationController extends Controller
{
    public function __construct(protected PropertyModerationService $moderationService)
    {
    }

    /**
     * Get pending property listings moderation queue.
     */
    public function pending(Request $request): JsonResponse
    {
        $query = Property::pendingModeration()
            ->with(['location', 'primaryImage', 'company:id,name,slug', 'creator:id,name,email', 'moderationReviews']);

        $pending = $query->latest()->paginate($request->query('per_page', 25));

        return $this->success($pending);
    }

    /**
     * Perform moderation action on a property listing.
     */
    public function moderate(ModeratePropertyRequest $request, int $id): JsonResponse
    {
        $property = Property::withoutGlobalScopes()->findOrFail($id);
        $admin = $request->user();
        $action = $request->input('action');

        match($action) {
            'approve' => $this->moderationService->approve($property, $admin, $request->input('notes')),
            'reject' => $this->moderationService->reject(
                $property,
                $admin,
                $request->input('rejection_reason'),
                $request->input('notes', 'Listing does not adhere to quality guidelines.')
            ),
            'verify' => $this->moderationService->toggleVerifiedBadge($property, $admin, true),
            'unverify' => $this->moderationService->toggleVerifiedBadge($property, $admin, false),
            'feature' => $this->moderationService->toggleFeatured($property, true),
            'unfeature' => $this->moderationService->toggleFeatured($property, false),
        };

        return $this->success($property->fresh(['moderationReviews']), "Property moderation action '{$action}' applied successfully.");
    }

    /**
     * View reported listings queue.
     */
    public function reports(Request $request): JsonResponse
    {
        $reports = PropertyReport::with(['property.location', 'property.company', 'reporter:id,name,email'])
            ->where('status', 'pending')
            ->latest()
            ->paginate($request->query('per_page', 25));

        return $this->success($reports);
    }

    /**
     * Resolve or dismiss a reported property.
     */
    public function resolveReport(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => 'required|in:reviewed,dismissed,action_taken']);
        $report = PropertyReport::findOrFail($id);
        $report->update(['status' => $request->input('status')]);

        return $this->success($report, 'Report status updated.');
    }
}

