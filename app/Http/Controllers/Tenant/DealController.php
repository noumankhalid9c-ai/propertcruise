<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\DealInstallment;
use App\Services\Operations\CommissionCalculationService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DealController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected CommissionCalculationService $commissionService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $deals = Deal::with(['property', 'agent:id,name', 'installments', 'commissions'])
            ->latest()
            ->paginate($request->query('per_page', 20));

        return $this->success($deals);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'property_id' => 'nullable|exists:properties,id',
            'lead_id' => 'nullable|exists:leads,id',
            'agent_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'deal_value' => 'required|numeric|min:1',
            'booking_amount' => 'nullable|numeric|min:0',
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'required|string|max:50',
            'buyer_cnic' => 'nullable|string|max:20',
            'seller_name' => 'required|string|max:255',
            'seller_phone' => 'required|string|max:50',
            'seller_cnic' => 'nullable|string|max:20',
            'closing_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $company = $this->tenantContext->getTenant();
        $dealCode = 'DEAL-' . strtoupper(Str::random(4)) . '-' . mt_rand(100, 999);

        $deal = Deal::create(array_merge($validated, [
            'company_id' => $company->id,
            'deal_code' => $dealCode,
            'status' => 'submitted',
        ]));

        return $this->success($deal, 'Transaction / Deal submitted for review.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $deal = Deal::with(['property', 'agent', 'installments', 'commissions.user'])->findOrFail($id);
        return $this->success($deal);
    }

    /**
     * Approve deal and trigger commission calculations.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $deal = Deal::findOrFail($id);
        $user = $request->user();

        $deal->update([
            'status' => 'completed',
            'approved_by_user_id' => $user->id,
            'closing_date' => $deal->closing_date ?? now()->toDateString(),
        ]);

        // Auto-generate itemized agent & manager commissions
        $commissions = $this->commissionService->generateForDeal($deal);

        return $this->success([
            'deal' => $deal->fresh(),
            'commissions' => $commissions,
        ], 'Deal approved and commissions credited.');
    }

    /**
     * Add installment payment schedule.
     */
    public function addInstallment(Request $request, int $dealId): JsonResponse
    {
        $deal = Deal::findOrFail($dealId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'due_date' => 'required|date',
            'payment_method' => 'nullable|string',
        ]);

        $installment = $deal->installments()->create($validated);

        return $this->success($installment, 'Installment schedule added.', 201);
    }
}

