<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LeadDispute;
use App\Models\SubscriptionUsage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeResolutionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $disputes = LeadDispute::with(['company:id,name,slug', 'lead', 'claimant:id,name'])
            ->latest()
            ->paginate($request->query('per_page', 25));

        return $this->success($disputes);
    }

    public function resolve(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:approve_credit,reject',
            'admin_response' => 'required|string|max:1000',
        ]);

        $dispute = LeadDispute::findOrFail($id);
        $user = $request->user();

        if ($request->input('action') === 'approve_credit') {
            $dispute->update([
                'status' => 'approved_credited',
                'reviewer_user_id' => $user->id,
                'admin_response' => $request->input('admin_response'),
                'resolved_at' => now(),
            ]);

            // Refund 1 lead quota back to the company's monthly usage
            $startOfMonth = now()->startOfMonth()->toDateString();
            SubscriptionUsage::where('company_id', $dispute->company_id)
                ->where('metric_key', 'monthly_leads')
                ->where('period_start', $startOfMonth)
                ->where('current_value', '>', 0)
                ->decrement('current_value');

            return $this->success($dispute, 'Lead dispute approved. 1 lead quota refunded to agency.');
        }

        $dispute->update([
            'status' => 'rejected',
            'reviewer_user_id' => $user->id,
            'admin_response' => $request->input('admin_response'),
            'resolved_at' => now(),
        ]);

        return $this->success($dispute, 'Lead dispute rejected.');
    }
}

