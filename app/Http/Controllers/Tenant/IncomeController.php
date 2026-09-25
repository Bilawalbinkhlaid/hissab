<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\IncomePostingService;

class IncomeController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $incomes = DB::table('incomes as i')
            ->leftJoin('income_heads as ih', 'i.income_head_id', '=', 'ih.id')
            ->leftJoin('accounts as a', 'i.account_id', '=', 'a.id')
            ->select('i.*', 'ih.name as income_head_name', 'a.account_name')
            ->where('i.tenant_id', $tenantId)
            ->orderBy('i.id', 'desc')
            ->get();

        return view('tenant.incomes.index', compact('incomes'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();

        $incomeHeads = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        $accounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        return view('tenant.incomes.create', compact('incomeHeads', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'income_head_id' => 'required|integer',
            'account_id' => 'required|integer',
            'income_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            IncomePostingService::postIncome($request->all());
            return redirect()->route('tenant.incomes.index')->with('success', 'Direct Income recorded and financial postings completed!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
