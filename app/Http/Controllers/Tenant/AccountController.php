<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class AccountController extends Controller
{
    /**
     * Default index redirect to Cash Accounts
     */
    public function index()
    {
        return redirect()->route('tenant.cash-accounts.index');
    }

    /**
     * Display Cash Accounts Listing
     */
    public function cashIndex()
    {
        $tenantId = active_tenant_id();

        $accounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->orderBy('id', 'desc')
            ->get();

        $totalBalance = (float)$accounts->sum('current_balance');
        $totalOpening = (float)$accounts->sum('opening_balance');

        return view('tenant.accounts.cash', compact('accounts', 'totalBalance', 'totalOpening'));
    }

    /**
     * Display Bank Accounts Listing
     */
    public function bankIndex()
    {
        $tenantId = active_tenant_id();

        $accounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->orderBy('id', 'desc')
            ->get();

        $totalBalance = (float)$accounts->sum('current_balance');
        $totalOpening = (float)$accounts->sum('opening_balance');

        return view('tenant.accounts.bank', compact('accounts', 'totalBalance', 'totalOpening'));
    }

    /**
     * Store a new Cash Account with Opening Balance
     */
    public function storeCash(Request $request)
    {
        $request->validate([
            'account_name' => 'required|string|max:150',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $tenantId = active_tenant_id();
        $branchId = active_branch_id();
        $openingBalance = (float)($request->opening_balance ?? 0.00);

        $accountId = DB::table('accounts')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'account_name' => $request->account_name,
            'account_number' => null,
            'account_type' => 'cash',
            'bank_name' => null,
            'opening_balance' => $openingBalance,
            'current_balance' => $openingBalance,
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($openingBalance > 0) {
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => 'OPB-CASH-' . str_pad($accountId, 5, '0', STR_PAD_LEFT),
                'transaction_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $accountId,
                'account_id' => $accountId,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $openingBalance,
                'credit' => 0.00,
                'description' => "Opening Balance for Cash Account [{$request->account_name}]",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);
        }

        AuditService::log('create', 'accounts', $accountId, null, [
            'account_name' => $request->account_name,
            'account_type' => 'cash',
            'opening_balance' => $openingBalance
        ]);

        return redirect()->route('tenant.cash-accounts.index')
            ->with('success', "Cash Account '{$request->account_name}' created successfully with opening balance PKR " . number_format($openingBalance, 2));
    }

    /**
     * Store a new Bank Account with Opening Balance
     */
    public function storeBank(Request $request)
    {
        $request->validate([
            'account_name' => 'required|string|max:150',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $tenantId = active_tenant_id();
        $branchId = active_branch_id();
        $openingBalance = (float)($request->opening_balance ?? 0.00);

        $accountId = DB::table('accounts')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'account_name' => $request->account_name,
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'account_type' => 'bank',
            'opening_balance' => $openingBalance,
            'current_balance' => $openingBalance,
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($openingBalance > 0) {
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => 'OPB-BANK-' . str_pad($accountId, 5, '0', STR_PAD_LEFT),
                'transaction_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $accountId,
                'account_id' => $accountId,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $openingBalance,
                'credit' => 0.00,
                'description' => "Opening Balance for Bank Account [{$request->account_name}] ({$request->bank_name})",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);
        }

        AuditService::log('create', 'accounts', $accountId, null, [
            'account_name' => $request->account_name,
            'account_type' => 'bank',
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'opening_balance' => $openingBalance
        ]);

        return redirect()->route('tenant.bank-accounts.index')
            ->with('success', "Bank Account '{$request->account_name}' ({$request->bank_name}) created successfully with opening balance PKR " . number_format($openingBalance, 2));
    }

    /**
     * Account Statement
     */
    public function statement($id)
    {
        $tenantId = active_tenant_id();

        $account = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$account) {
            abort(404, 'Account not found.');
        }

        $transactions = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $id)
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('tenant.accounts.statement', compact('account', 'transactions'));
    }
}
