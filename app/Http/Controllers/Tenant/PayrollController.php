<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\User;
use App\Services\Operations\PayrollService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PayrollService $payrollService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Payroll::with(['user:id,name,designation,department']);

        if ($request->has('month')) {
            $query->where('month', $request->query('month'));
        }

        $payrolls = $query->latest()->paginate($request->query('per_page', 20));

        return $this->success($payrolls);
    }

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'basic_salary' => 'nullable|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'bonuses' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
        ]);

        $user = User::findOrFail($validated['user_id']);
        $payroll = $this->payrollService->generateMonthlyPayslip($user, $validated['month'], $validated);

        return $this->success($payroll, 'Payslip generated successfully.', 201);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $payroll = Payroll::findOrFail($id);
        $payroll->update([
            'status' => 'approved',
            'approved_by_user_id' => $request->user()->id,
        ]);

        return $this->success($payroll, 'Payslip approved.');
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'payment_method' => 'required|string',
            'payment_reference' => 'required|string',
        ]);

        $payroll = Payroll::findOrFail($id);
        $payroll->update([
            'status' => 'paid',
            'payment_date' => now()->toDateString(),
            'payment_method' => $request->input('payment_method'),
            'payment_reference' => $request->input('payment_reference'),
        ]);

        return $this->success($payroll, 'Salary marked as paid.');
    }
}

