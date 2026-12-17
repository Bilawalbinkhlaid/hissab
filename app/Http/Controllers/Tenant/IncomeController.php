<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\IncomePostingService;
use App\Services\AuditService;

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

        foreach ($incomes as $inc) {
            $items = DB::table('income_items as ii')
                ->join('income_heads as ih', 'ii.income_head_id', '=', 'ih.id')
                ->select('ii.*', 'ih.name as income_head_name')
                ->where('ii.income_id', $inc->id)
                ->get();
            $inc->items = $items;

            if (count($items) === 1) {
                $inc->head_summary = $items[0]->income_head_name;
            } elseif (count($items) > 1) {
                $inc->head_summary = count($items) . ' Line Items (Multiple Income Heads)';
            } else {
                $inc->head_summary = $inc->income_head_name ?: 'General';
            }
        }

        $incomeHeads = DB::table('income_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.incomes.index', compact('incomes', 'incomeHeads', 'accounts'));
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
            'account_id' => 'required|integer',
            'income_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.income_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            IncomePostingService::postIncome($request->all());

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.incomes.create')->with('success', 'Direct Income recorded successfully! Form is ready for a new income.');
            }

            return redirect()->route('tenant.incomes.index')->with('success', 'Direct Income recorded successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $income = DB::table('incomes')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$income) {
            return redirect()->route('tenant.incomes.index')->with('error', 'Income record not found.');
        }

        $items = DB::table('income_items')->where('income_id', $id)->get();

        $incomeHeads = DB::table('income_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.incomes.edit', compact('income', 'items', 'incomeHeads', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'income_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.income_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $income = DB::table('incomes')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$income) throw new \Exception("Income record not found.");

                $items = DB::table('income_items')->where('income_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $income->voucher_no,
                    'total_amount' => (float)$income->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $income->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $income->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'income')->where('reference_id', $id)->delete();
                DB::table('income_items')->where('income_id', $id)->delete();

                $postData = $request->all();
                $postData['old_audit_values'] = $oldAuditValues;

                IncomePostingService::postIncome($postData, $id, $income->voucher_no);
            });

            return redirect()->route('tenant.incomes.index')->with('success', 'Direct Income record updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $income = DB::table('incomes')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$income) throw new \Exception("Income record not found.");

                $items = DB::table('income_items')->where('income_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $income->voucher_no,
                    'total_amount' => (float)$income->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $income->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $income->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'income')->where('reference_id', $id)->delete();
                DB::table('income_items')->where('income_id', $id)->delete();
                DB::table('incomes')->where('id', $id)->delete();

                AuditService::log('delete', 'incomes', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.incomes.index')->with('success', 'Income record deleted and account reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
