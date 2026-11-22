<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\CommissionRule;
use App\Services\Operations\CommissionCalculationService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommissionWebController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected CommissionCalculationService $commissionService
    ) {
    }

    public function rules(): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $rules = CommissionRule::where('company_id', $company->id)->orderBy('priority', 'desc')->get();

        return $this->success($rules);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'rule_type' => 'required|in:fixed,percentage_sale,percentage_pool,agent_split,manager_override,team_split,referral,agency_retained,custom',
            'recipient_role' => 'required|string|max:50',
            'percentage' => 'nullable|numeric|min:0|max:100',
            'fixed_amount' => 'nullable|numeric|min:0',
            'property_type' => 'nullable|string',
            'min_deal_value' => 'nullable|numeric|min:0',
            'max_deal_value' => 'nullable|numeric|min:0',
            'priority' => 'nullable|integer',
            'notes' => 'nullable|string|max:255',
        ]);

        $rule = CommissionRule::create(array_merge($validated, [
            'company_id' => $company->id,
            'is_active' => true,
        ]));

        return $this->success($rule, 'Commission rule created successfully.', 201);
    }

    public function statement(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = $request->query('month');

        $statement = $this->commissionService->getCommissionStatement($user, $month);

        return $this->success($statement);
    }

    public function report(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $month = $request->query('month', now()->format('Y-m'));

        $report = $this->commissionService->getMonthlyCommissionReport($company, $month);

        return $this->success($report);
    }
}

