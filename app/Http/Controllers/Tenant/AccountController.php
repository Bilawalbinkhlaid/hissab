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
     * Recalculate and synchronize account current_balance from financial_transactions
     */
    public static function recalculateAccountBalance($tenantId, $accountId)
    {
        $account = DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->first();
        if (!$account) return 0.00;

        $opBal = (float)$account->opening_balance;
        $hasOpbTx = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'opening_balance')
            ->where('account_id', $accountId)
            ->exists();

        if ($opBal > 0 && !$hasOpbTx) {
            $prefix = $account->account_type === 'bank' ? 'OPB-BANK-' : 'OPB-CASH-';
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $account->branch_id ?: active_branch_id(),
                'voucher_no' => $prefix . str_pad($accountId, 5, '0', STR_PAD_LEFT),
                'transaction_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $accountId,
                'account_id' => $accountId,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $opBal,
                'credit' => 0.00,
                'description' => "Opening Balance for " . ucfirst($account->account_type) . " Account [{$account->account_name}]",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);
        }

        $totals = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $calculatedBalance = (float)(($totals->total_debit ?? 0) - ($totals->total_credit ?? 0));

        DB::table('accounts')
            ->where('id', $accountId)
            ->where('tenant_id', $tenantId)
            ->update([
                'current_balance' => $calculatedBalance,
                'updated_at' => now(),
            ]);

        return $calculatedBalance;
    }

    /**
     * Display Cash Accounts Listing
     */
    public function cashIndex()
    {
        $tenantId = active_tenant_id();

        $accountIds = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->pluck('id');
        foreach ($accountIds as $accId) {
            self::recalculateAccountBalance($tenantId, $accId);
        }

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

        $accountIds = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->pluck('id');
        foreach ($accountIds as $accId) {
            self::recalculateAccountBalance($tenantId, $accId);
        }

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
        $tenantId = active_tenant_id();

        $existingCash = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->exists();
        if ($existingCash) {
            return redirect()->route('tenant.cash-accounts.index')
                ->with('error', 'Primary Cash Account already exists. Adding additional cash accounts is disabled.');
        }

        $request->validate([
            'account_name' => 'required|string|max:150',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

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

        self::recalculateAccountBalance($tenantId, $accountId);

        if ($request->ajax() || $request->wantsJson()) {
            $acc = DB::table('accounts')->where('id', $accountId)->first();
            return response()->json(['success' => true, 'account' => $acc]);
        }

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

        self::recalculateAccountBalance($tenantId, $accountId);

        if ($request->ajax() || $request->wantsJson()) {
            $acc = DB::table('accounts')->where('id', $accountId)->first();
            return response()->json(['success' => true, 'account' => $acc]);
        }

        if ($request->input('action') === 'save_and_new') {
            return redirect()->route('tenant.bank-accounts.index')
                ->with('success', "Bank Account '{$request->account_name}' ({$request->bank_name}) created successfully! Ready to add another.")
                ->with('open_modal', '#addBankModal');
        }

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

    public function updateCash(Request $request, $id)
    {
        $request->validate([
            'account_name' => 'required|string|max:150',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $tenantId = active_tenant_id();

        $account = DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$account || $account->account_type !== 'cash') {
            return redirect()->back()->with('error', 'Cash Account not found.');
        }

        $newOpening = (float)($request->opening_balance ?? 0.00);

        DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'account_name' => $request->account_name,
            'opening_balance' => $newOpening,
            'status' => $request->status ?? 'active',
            'updated_at' => now(),
        ]);

        $tx = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'opening_balance')
            ->where(function($q) use ($id) {
                $q->where('reference_id', $id)->orWhere('account_id', $id);
            })
            ->first();

        if ($tx) {
            if ($newOpening > 0) {
                DB::table('financial_transactions')
                    ->where('id', $tx->id)
                    ->update([
                        'account_id' => $id,
                        'reference_id' => $id,
                        'debit' => $newOpening,
                        'description' => "Opening Balance for Cash Account [{$request->account_name}]",
                    ]);
            } else {
                DB::table('financial_transactions')->where('id', $tx->id)->delete();
            }
        } elseif ($newOpening > 0) {
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $account->branch_id ?: active_branch_id(),
                'voucher_no' => 'OPB-CASH-' . str_pad($id, 5, '0', STR_PAD_LEFT),
                'transaction_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $id,
                'account_id' => $id,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $newOpening,
                'credit' => 0.00,
                'description' => "Opening Balance for Cash Account [{$request->account_name}]",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);
        }

        self::recalculateAccountBalance($tenantId, $id);

        return redirect()->route('tenant.cash-accounts.index')->with('success', 'Cash account updated successfully.');
    }

    public function updateBank(Request $request, $id)
    {
        $request->validate([
            'account_name' => 'required|string|max:150',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $tenantId = active_tenant_id();
        $account = DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$account) abort(404);

        $newOpening = (float)($request->opening_balance ?? 0.00);

        DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'account_name' => $request->account_name,
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'opening_balance' => $newOpening,
            'status' => $request->status ?? 'active',
            'updated_at' => now(),
        ]);

        $tx = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'opening_balance')
            ->where(function($q) use ($id) {
                $q->where('reference_id', $id)->orWhere('account_id', $id);
            })
            ->first();

        if ($tx) {
            if ($newOpening > 0) {
                DB::table('financial_transactions')->where('id', $tx->id)->update([
                    'account_id' => $id,
                    'reference_id' => $id,
                    'debit' => $newOpening,
                    'credit' => 0.00,
                    'description' => "Opening Balance for Bank Account [{$request->account_name}] ({$request->bank_name})",
                ]);
            } else {
                DB::table('financial_transactions')->where('id', $tx->id)->delete();
            }
        } elseif ($newOpening > 0) {
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $account->branch_id ?: active_branch_id(),
                'voucher_no' => 'OPB-BANK-' . str_pad($id, 5, '0', STR_PAD_LEFT),
                'transaction_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $id,
                'account_id' => $id,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $newOpening,
                'credit' => 0.00,
                'description' => "Opening Balance for Bank Account [{$request->account_name}] ({$request->bank_name})",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);
        }

        self::recalculateAccountBalance($tenantId, $id);

        return redirect()->route('tenant.bank-accounts.index')->with('success', 'Bank account updated successfully.');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $account = DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$account) throw new \Exception("Account not found.");

                if ($account->account_type === 'cash') {
                    throw new \Exception("Default Cash Account cannot be deleted.");
                }

                DB::table('financial_transactions')->where('account_id', $id)->where('tenant_id', $tenantId)->delete();
                DB::table('accounts')->where('id', $id)->where('tenant_id', $tenantId)->delete();
            });

            return redirect()->back()->with('success', 'Account deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Cannot delete account: ' . $e->getMessage());
        }
    }
}
