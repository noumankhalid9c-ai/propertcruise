<?php

namespace App\Services\Operations;

use App\Models\Commission;
use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Payroll;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinancialAccountingService
{
    /**
     * Record a financial transaction voucher (Receipt Voucher, Payment Voucher, Transfer).
     */
    public function recordVoucher(Company $company, User $creator, array $data): FinancialTransaction
    {
        return DB::transaction(function () use ($company, $creator, $data) {
            $account = FinancialAccount::where('company_id', $company->id)->findOrFail($data['account_id']);
            $type = $data['type']; // income, expense, transfer
            $amount = (float)$data['amount'];

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Transaction amount must be greater than zero.'],
                ]);
            }

            // Generate Sequential Voucher Code (e.g. RV-2026-0001 or PV-2026-0001)
            $prefix = match ($type) {
                'income' => 'RV',
                'expense' => 'PV',
                'transfer' => 'JV',
                default => 'TX',
            };
            $year = now()->format('Y');
            $count = FinancialTransaction::where('company_id', $company->id)->where('type', $type)->count() + 1;
            $voucherNumber = "{$prefix}-{$year}-" . str_pad((string)$count, 4, '0', STR_PAD_LEFT);

            // Update Account Balance
            if ($type === 'income') {
                $account->increment('current_balance', $amount);
            } elseif ($type === 'expense') {
                $account->decrement('current_balance', $amount);
            }

            $transaction = FinancialTransaction::create([
                'company_id' => $company->id,
                'account_id' => $account->id,
                'category_id' => $data['category_id'] ?? null,
                'created_by_user_id' => $creator->id,
                'voucher_number' => $voucherNumber,
                'type' => $type,
                'amount' => $amount,
                'currency' => $data['currency'] ?? ($account->currency ?: 'PKR'),
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_number' => $data['reference_number'] ?? $voucherNumber,
                'description' => $data['description'] ?? null,
            ]);

            AuditLogger::log(
                event: 'financial_voucher_recorded',
                auditableType: FinancialTransaction::class,
                auditableId: $transaction->id,
                description: "Voucher {$voucherNumber} ({$type} PKR " . number_format($amount) . ") recorded for {$account->name}."
            );

            return $transaction;
        });
    }

    /**
     * Record an employee commission payout disbursement.
     */
    public function recordCommissionPayout(
        Commission $commission,
        FinancialAccount $account,
        User $payer,
        string $paymentMethod = 'bank_transfer'
    ): FinancialTransaction {
        return DB::transaction(function () use ($commission, $account, $payer, $paymentMethod) {
            $company = Company::findOrFail($commission->company_id);

            // 1. Record Payment Voucher
            $tx = $this->recordVoucher($company, $payer, [
                'account_id' => $account->id,
                'type' => 'expense',
                'amount' => $commission->amount,
                'currency' => $commission->currency,
                'transaction_date' => now()->toDateString(),
                'payment_method' => $paymentMethod,
                'reference_number' => "COMM-{$commission->id}",
                'description' => "Commission payout for Deal #{$commission->deal_id} to {$commission->user?->name}",
            ]);

            // 2. Mark Commission as Paid
            $commission->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_voucher_ref' => $tx->voucher_number,
            ]);

            return $tx;
        });
    }

    /**
     * Record monthly payroll disbursement.
     */
    public function recordPayrollPayout(
        Payroll $payroll,
        FinancialAccount $account,
        User $payer,
        string $paymentMethod = 'bank_transfer'
    ): FinancialTransaction {
        return DB::transaction(function () use ($payroll, $account, $payer, $paymentMethod) {
            $company = Company::findOrFail($payroll->company_id);

            $tx = $this->recordVoucher($company, $payer, [
                'account_id' => $account->id,
                'type' => 'expense',
                'amount' => $payroll->net_salary,
                'currency' => $payroll->currency,
                'transaction_date' => now()->toDateString(),
                'payment_method' => $paymentMethod,
                'reference_number' => $payroll->payslip_code,
                'description' => "Payroll disbursement for {$payroll->month} to {$payroll->user?->name}",
            ]);

            $payroll->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            return $tx;
        });
    }

    /**
     * Get account ledger with balance calculations.
     */
    public function getAccountLedger(FinancialAccount $account, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = FinancialTransaction::where('account_id', $account->id)
            ->with(['category', 'creator:id,name']);

        if ($startDate && $endDate) {
            $query->whereBetween('transaction_date', [$startDate, $endDate]);
        }

        $transactions = $query->orderBy('transaction_date', 'asc')->get();

        $totalIncome = (float)$transactions->where('type', 'income')->sum('amount');
        $totalExpense = (float)$transactions->where('type', 'expense')->sum('amount');

        return [
            'account' => $account,
            'current_balance' => (float)$account->current_balance,
            'period_income' => $totalIncome,
            'period_expense' => $totalExpense,
            'net_flow' => $totalIncome - $totalExpense,
            'transactions' => $transactions,
        ];
    }
}

