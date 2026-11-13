<?php

namespace App\Services\Operations;

use App\Models\Commission;
use App\Models\Company;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Support\Str;

class PayrollService
{
    /**
     * Generate monthly payroll payslip for an employee.
     */
    public function generateMonthlyPayslip(User $user, string $month, array $overrides = []): Payroll
    {
        $company = $user->company;

        // Base salary (default or overridden)
        $basicSalary = (float)($overrides['basic_salary'] ?? 50000.00);

        // Sum approved commissions earned during this month
        $startOfMonth = "{$month}-01 00:00:00";
        $endOfMonth = date('Y-m-t 23:59:59', strtotime($startOfMonth));

        $commissionEarned = (float)Commission::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereBetween('approved_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $allowances = (float)($overrides['allowances'] ?? 5000.00); // Fuel, mobile allowance
        $bonuses = (float)($overrides['bonuses'] ?? 0);
        $deductions = (float)($overrides['deductions'] ?? 0);
        $advances = (float)($overrides['advances_deducted'] ?? 0);

        $netSalary = ($basicSalary + $commissionEarned + $allowances + $bonuses) - ($deductions + $advances);

        $code = 'PAY-' . str_replace('-', '', $month) . '-' . strtoupper(Str::random(4));

        return Payroll::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $user->id, 'month' => $month],
            [
                'payslip_code' => $code,
                'basic_salary' => $basicSalary,
                'commission_amount' => $commissionEarned,
                'allowances' => $allowances,
                'bonuses' => $bonuses,
                'deductions' => $deductions,
                'advances_deducted' => $advances,
                'net_salary' => $netSalary,
                'currency' => 'PKR',
                'status' => 'draft',
            ]
        );
    }
}

