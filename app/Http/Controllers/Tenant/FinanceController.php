<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Services\Analytics\ReportingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FinanceController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected ReportingService $reportingService
    ) {
    }

    public function accounts(): JsonResponse
    {
        $accounts = FinancialAccount::all();
        return $this->success($accounts);
    }

    public function transactions(Request $request): JsonResponse
    {
        $transactions = FinancialTransaction::with(['account', 'category', 'creator:id,name'])
            ->latest('transaction_date')
            ->paginate($request->query('per_page', 25));

        return $this->success($transactions);
    }

    public function storeTransaction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => 'required|exists:financial_accounts,id',
            'category_id' => 'nullable|exists:expense_categories,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:1',
            'transaction_date' => 'required|date',
            'payment_method' => 'required|string',
            'description' => 'nullable|string',
            'reference_number' => 'nullable|string',
        ]);

        $company = $this->tenantContext->getTenant();
        $voucher = 'VOUCH-' . strtoupper(Str::random(4)) . '-' . mt_rand(100, 999);

        $transaction = FinancialTransaction::create(array_merge($validated, [
            'company_id' => $company->id,
            'created_by_user_id' => $request->user()->id,
            'voucher_number' => $voucher,
            'currency' => 'PKR',
        ]));

        // Update account balance
        $account = FinancialAccount::find($validated['account_id']);
        if ($account) {
            if ($validated['type'] === 'income') {
                $account->increment('current_balance', $validated['amount']);
            } else {
                $account->decrement('current_balance', $validated['amount']);
            }
        }

        return $this->success($transaction, 'Financial transaction recorded.', 201);
    }

    public function profitAndLoss(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $kpis = $this->reportingService->getAgencyKpis(
            $company,
            $request->query('start_date'),
            $request->query('end_date')
        );

        return $this->success($kpis);
    }
}

