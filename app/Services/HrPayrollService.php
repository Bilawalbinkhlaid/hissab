<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class HrPayrollService
{
    /**
     * Seed starter Allowance & Deduction heads for a tenant on first visit if none exist.
     */
    public static function ensureDefaultComponents(int $tenantId): void
    {
        $exists = DB::table('hr_pay_components')->where('tenant_id', $tenantId)->exists();
        if ($exists) {
            return;
        }

        $defaults = [
            ['name' => 'House Rent Allowance', 'type' => 'allowance', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Medical Allowance', 'type' => 'allowance', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Transport / Fuel Allowance', 'type' => 'allowance', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Performance Bonus / Overtime', 'type' => 'allowance', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Income Tax Deduction', 'type' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Loan / Advance Recovery', 'type' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'EOBI / Provident Fund', 'type' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0.00],
            ['name' => 'Late / Absent Deduction', 'type' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0.00],
        ];

        $now = now();
        foreach ($defaults as $row) {
            DB::table('hr_pay_components')->insert([
                'tenant_id' => $tenantId,
                'name' => $row['name'],
                'type' => $row['type'],
                'calculation_type' => $row['calculation_type'],
                'default_value' => $row['default_value'],
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Resolve fixed/percentage allowance & deduction totals for an employee's recurring payroll setup.
     */
    public static function getEmployeePayrollBreakdown(int $tenantId, int $employeeId, float $basicSalary): array
    {
        $rows = DB::table('hr_employee_pay_components as epc')
            ->join('hr_pay_components as pc', 'epc.pay_component_id', '=', 'pc.id')
            ->where('epc.tenant_id', $tenantId)
            ->where('epc.employee_id', $employeeId)
            ->where('pc.status', 'active')
            ->select(
                'epc.id as assignment_id',
                'epc.pay_component_id',
                'epc.calculation_type',
                'epc.amount_or_rate',
                'pc.name',
                'pc.type'
            )
            ->orderBy('pc.type', 'asc')
            ->orderBy('pc.name', 'asc')
            ->get();

        $totalAllowances = 0.00;
        $totalDeductions = 0.00;
        $items = [];

        foreach ($rows as $row) {
            $rateOrAmount = (float)$row->amount_or_rate;
            $computed = ($row->calculation_type === 'percentage')
                ? round(($basicSalary * $rateOrAmount) / 100, 2)
                : round($rateOrAmount, 2);

            if ($row->type === 'allowance') {
                $totalAllowances += $computed;
            } else {
                $totalDeductions += $computed;
            }

            $items[] = (object)[
                'pay_component_id' => $row->pay_component_id,
                'name' => $row->name,
                'type' => $row->type,
                'calculation_type' => $row->calculation_type,
                'amount_or_rate' => $rateOrAmount,
                'computed_amount' => $computed,
            ];
        }

        $grossSalary = round($basicSalary + $totalAllowances, 2);
        $netSalary = round(max(0, $grossSalary - $totalDeductions), 2);

        return [
            'items' => $items,
            'total_allowances' => round($totalAllowances, 2),
            'total_deductions' => round($totalDeductions, 2),
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
        ];
    }

    /**
     * Disburse an individual salary slip via Cash or Bank and deduct from the selected account atomically.
     */
    public static function disbursePayrollItem(
        int $tenantId,
        int $itemId,
        string $paymentMode,
        ?int $accountId,
        string $paidDate,
        ?string $paymentRef = null
    ): void {
        DB::transaction(function () use ($tenantId, $itemId, $paymentMode, $accountId, $paidDate, $paymentRef) {
            $item = DB::table('hr_payroll_items')
                ->where('id', $itemId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (!$item) {
                throw new \Exception('Payroll salary slip not found.');
            }

            if ($item->payment_status === 'paid') {
                throw new \Exception("Salary slip {$item->slip_no} has already been paid.");
            }

            if (!in_array($paymentMode, ['cash', 'bank'], true)) {
                throw new \Exception('Invalid salary transfer mode. Select Cash or Bank.');
            }

            if ($paymentMode === 'cash' && !$accountId) {
                $account = DB::table('accounts')
                    ->where('tenant_id', $tenantId)
                    ->where('account_type', 'cash')
                    ->where('status', 'active')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->first();
            } else {
                $account = DB::table('accounts')
                    ->where('id', $accountId)
                    ->where('tenant_id', $tenantId)
                    ->where('account_type', $paymentMode)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();
            }

            if (!$account) {
                $label = $paymentMode === 'cash' ? 'Cash In Hand' : 'Bank';
                throw new \Exception("Valid active {$label} account is required to pay salary.");
            }

            $netSalary = (float)$item->net_salary;
            $payroll = DB::table('hr_payrolls')->where('id', $item->payroll_id)->where('tenant_id', $tenantId)->first();
            $emp = DB::table('hr_employees')->where('id', $item->employee_id)->where('tenant_id', $tenantId)->first();
            $empName = $emp ? $emp->name : 'Employee #' . $item->employee_id;
            $monthLabel = $payroll ? date('M Y', strtotime($payroll->payroll_month . '-01')) : date('M Y');

            if ($netSalary > 0) {
                // Deduct net salary from the selected Cash In Hand or Bank Account
                DB::table('accounts')
                    ->where('id', $account->id)
                    ->where('tenant_id', $tenantId)
                    ->decrement('current_balance', $netSalary);

                // Record double-entry accounting transaction for Cash Book / Bank Book / P&L consistency
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $item->branch_id ?: ($payroll->branch_id ?: active_branch_id()),
                    'voucher_no' => $item->slip_no,
                    'transaction_date' => $paidDate,
                    'reference_type' => 'payroll',
                    'reference_id' => $item->id,
                    'account_id' => $account->id,
                    'party_type' => 'none',
                    'party_id' => null,
                    'expense_head_id' => null,
                    'debit' => 0.00,
                    'credit' => $netSalary,
                    'description' => "Salary Paid [{$empName} — {$monthLabel}] via " . strtoupper($paymentMode) . " ({$account->account_name})" . ($paymentRef ? " Ref: {$paymentRef}" : ''),
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            DB::table('hr_payroll_items')
                ->where('id', $item->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'payment_mode' => $paymentMode,
                    'account_id' => $account->id,
                    'payment_status' => 'paid',
                    'paid_at' => $paidDate,
                    'paid_by' => auth()->id() ?: 1,
                    'payment_ref' => $paymentRef,
                    'updated_at' => now(),
                ]);

            self::recalculatePayrollHeader($tenantId, (int)$item->payroll_id);

            AuditService::log('pay', 'hr_payroll_items', $item->id, ['payment_status' => 'unpaid'], [
                'slip_no' => $item->slip_no,
                'employee' => $empName,
                'net_salary' => $netSalary,
                'payment_mode' => $paymentMode,
                'account_id' => $account->id,
                'account_name' => $account->account_name,
            ]);
        });
    }

    /**
     * Reverse a disbursed salary payment and restore Cash In Hand / Bank Account balance atomically.
     */
    public static function reversePayrollItemPayment(int $tenantId, int $itemId): void
    {
        DB::transaction(function () use ($tenantId, $itemId) {
            $item = DB::table('hr_payroll_items')
                ->where('id', $itemId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (!$item) {
                throw new \Exception('Payroll salary slip not found.');
            }

            if ($item->payment_status !== 'paid') {
                return;
            }

            $netSalary = (float)$item->net_salary;

            if ($item->account_id && $netSalary > 0) {
                DB::table('accounts')
                    ->where('id', $item->account_id)
                    ->where('tenant_id', $tenantId)
                    ->increment('current_balance', $netSalary);
            }

            DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'payroll')
                ->where('reference_id', $item->id)
                ->delete();

            DB::table('hr_payroll_items')
                ->where('id', $item->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'payment_status' => 'unpaid',
                    'paid_at' => null,
                    'paid_by' => null,
                    'updated_at' => now(),
                ]);

            self::recalculatePayrollHeader($tenantId, (int)$item->payroll_id);

            AuditService::log('reverse_payment', 'hr_payroll_items', $item->id, [
                'slip_no' => $item->slip_no,
                'net_salary' => $netSalary,
                'account_id' => $item->account_id,
            ], ['payment_status' => 'unpaid']);
        });
    }

    /**
     * Recompute parent payroll run summary amounts and payment status.
     */
    public static function recalculatePayrollHeader(int $tenantId, int $payrollId): void
    {
        $items = DB::table('hr_payroll_items')
            ->where('tenant_id', $tenantId)
            ->where('payroll_id', $payrollId)
            ->get();

        $totalEmployees = $items->count();
        $totalBasic = (float)$items->sum('basic_salary');
        $totalAllowances = (float)$items->sum('total_allowances');
        $totalDeductions = (float)$items->sum('total_deductions');
        $totalNet = (float)$items->sum('net_salary');
        $paidAmount = (float)$items->where('payment_status', 'paid')->sum('net_salary');
        $paidCount = $items->where('payment_status', 'paid')->count();

        $status = 'draft';
        if ($totalEmployees > 0 && $paidCount === $totalEmployees) {
            $status = 'paid';
        } elseif ($paidCount > 0) {
            $status = 'partial';
        }

        DB::table('hr_payrolls')
            ->where('id', $payrollId)
            ->where('tenant_id', $tenantId)
            ->update([
                'total_employees' => $totalEmployees,
                'total_basic' => $totalBasic,
                'total_allowances' => $totalAllowances,
                'total_deductions' => $totalDeductions,
                'total_net_salary' => $totalNet,
                'paid_amount' => $paidAmount,
                'status' => $status,
                'updated_at' => now(),
            ]);
    }
}
