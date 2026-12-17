<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ExpensePostingService;
use App\Services\AuditService;

class ExpenseController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $expenses = DB::table('expenses as e')
            ->leftJoin('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->leftJoin('accounts as a', 'e.account_id', '=', 'a.id')
            ->select('e.*', 'eh.name as expense_head_name', 'a.account_name')
            ->where('e.tenant_id', $tenantId)
            ->orderBy('e.id', 'desc')
            ->get();

        foreach ($expenses as $ex) {
            $items = DB::table('expense_items as ei')
                ->join('expense_heads as eh', 'ei.expense_head_id', '=', 'eh.id')
                ->select('ei.*', 'eh.name as expense_head_name')
                ->where('ei.expense_id', $ex->id)
                ->get();
            $ex->items = $items;

            if (count($items) === 1) {
                $ex->head_summary = $items[0]->expense_head_name;
            } elseif (count($items) > 1) {
                $ex->head_summary = count($items) . ' Line Items (Multiple Expense Heads)';
            } else {
                $ex->head_summary = $ex->expense_head_name ?: 'General';
            }
        }

        $expenseHeads = DB::table('expense_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.expenses.index', compact('expenses', 'expenseHeads', 'accounts'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();

        $expenseHeads = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        $accounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        return view('tenant.expenses.create', compact('expenseHeads', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'expense_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.expense_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            ExpensePostingService::postExpense($request->all());

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.expenses.create')->with('success', 'Expense voucher recorded successfully! Form is ready for a new expense.');
            }

            return redirect()->route('tenant.expenses.index')->with('success', 'Expense voucher recorded successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $expense = DB::table('expenses')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$expense) {
            return redirect()->route('tenant.expenses.index')->with('error', 'Expense voucher not found.');
        }

        $items = DB::table('expense_items')->where('expense_id', $id)->get();

        $expenseHeads = DB::table('expense_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.expenses.edit', compact('expense', 'items', 'expenseHeads', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'expense_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.expense_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $expense = DB::table('expenses')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$expense) throw new \Exception("Expense record not found.");

                $items = DB::table('expense_items')->where('expense_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $expense->voucher_no,
                    'total_amount' => (float)$expense->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $expense->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $expense->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'expense')->where('reference_id', $id)->delete();
                DB::table('expense_items')->where('expense_id', $id)->delete();

                $postData = $request->all();
                $postData['old_audit_values'] = $oldAuditValues;

                ExpensePostingService::postExpense($postData, $id, $expense->voucher_no);
            });

            return redirect()->route('tenant.expenses.index')->with('success', 'Expense voucher updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $expense = DB::table('expenses')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$expense) throw new \Exception("Expense record not found.");

                $items = DB::table('expense_items')->where('expense_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $expense->voucher_no,
                    'total_amount' => (float)$expense->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $expense->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $expense->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'expense')->where('reference_id', $id)->delete();
                DB::table('expense_items')->where('expense_id', $id)->delete();
                DB::table('expenses')->where('id', $id)->delete();

                AuditService::log('delete', 'expenses', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.expenses.index')->with('success', 'Expense record deleted and account reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
