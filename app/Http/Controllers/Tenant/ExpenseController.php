<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ExpensePostingService;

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

        return view('tenant.expenses.index', compact('expenses'));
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
            'expense_head_id' => 'required|integer',
            'account_id' => 'required|integer',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            ExpensePostingService::postExpense($request->all());
            return redirect()->route('tenant.expenses.index')->with('success', 'Expense recorded and financial postings completed!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
