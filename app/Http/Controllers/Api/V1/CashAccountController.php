<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Tenant\AccountController;

class CashAccountController extends BaseApiController
{
    /**
     * Get or list the primary Cash Account.
     * GET /api/v1/cash-accounts
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'cash_accounts.view') && !$this->userHasPermission($user, 'accounts.view')) {
            return $this->permissionDeniedResponse('view cash accounts');
        }

        $tenantId = $this->getTenantId($user, $request);

        $cashAccount = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->first();

        if ($cashAccount) {
            // Synchronize balance from financial transactions
            $currentBal = AccountController::recalculateAccountBalance($tenantId, $cashAccount->id);
            $cashAccount->current_balance = $currentBal;

            $recentTransactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('account_id', $cashAccount->id)
                ->orderBy('transaction_date', 'desc')
                ->orderBy('id', 'desc')
                ->limit(10)
                ->get();

            $cashAccount->recent_transactions = $recentTransactions;
        }

        return $this->successResponse([
            'cash_account' => $cashAccount,
            'has_account' => (bool) $cashAccount,
            'max_allowed' => 1,
        ]);
    }

    /**
     * Get single cash account details.
     * GET /api/v1/cash-accounts/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'cash_accounts.view') && !$this->userHasPermission($user, 'accounts.view')) {
            return $this->permissionDeniedResponse('view cash account details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $cashAccount = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->first();

        if (!$cashAccount) {
            return $this->errorResponse('Cash account not found.', 404);
        }

        $currentBal = AccountController::recalculateAccountBalance($tenantId, $cashAccount->id);
        $cashAccount->current_balance = $currentBal;

        $transactions = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $cashAccount->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();

        $cashAccount->recent_transactions = $transactions;

        return $this->successResponse($cashAccount);
    }

    /**
     * Create a Cash Account (Allowed only if none exists).
     * POST /api/v1/cash-accounts
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'cash_accounts.create') && !$this->userHasPermission($user, 'accounts.manage')) {
            return $this->permissionDeniedResponse('create cash accounts');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        // Enforcement: Only one cash account is allowed per tenant!
        $existingCash = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->first();

        if ($existingCash) {
            return $this->errorResponse(
                'Primary Cash Account already exists. Only one cash account is allowed per organization. Please edit the existing cash account.',
                400,
                ['account' => ['A primary cash account is already registered for this tenant.']]
            );
        }

        $validator = Validator::make($request->all(), [
            'account_name' => 'required|string|max:150',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $openingBalance = (float) ($request->opening_balance ?: 0.00);

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $accountId = DB::table('accounts')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'account_name' => trim($request->account_name),
                'account_number' => null,
                'account_type' => 'cash',
                'bank_name' => null,
                'opening_balance' => $openingBalance,
                'current_balance' => $openingBalance,
                'status' => $request->input('status', 'active'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($openingBalance > 0 && $branchId) {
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
                    'created_by' => $user->id,
                    'created_at' => $now,
                ]);
            }

            AccountController::recalculateAccountBalance($tenantId, $accountId);
            $account = DB::table('accounts')->where('id', $accountId)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_create', 'accounts', $accountId, null, [
                'account_name' => $account->account_name,
                'account_type' => 'cash',
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($account, 'Cash account created successfully.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create cash account: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update the Cash Account.
     * PUT/PATCH /api/v1/cash-accounts/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'cash_accounts.edit') && !$this->userHasPermission($user, 'accounts.manage')) {
            return $this->permissionDeniedResponse('edit cash accounts');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $account = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->first();

        if (!$account) {
            return $this->errorResponse('Cash account not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'account_name' => 'required|string|max:150',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $oldValues = (array) $account;
        $newOpening = (float) ($request->opening_balance ?: 0.00);

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            DB::table('accounts')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'account_name' => trim($request->account_name),
                    'opening_balance' => $newOpening,
                    'status' => $request->input('status', $account->status),
                    'updated_at' => $now,
                ]);

            // Sync opening balance in financial_transactions
            $tx = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'opening_balance')
                ->where(function ($q) use ($id) {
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
                    'branch_id' => $account->branch_id ?: $branchId,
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
                    'created_by' => $user->id,
                    'created_at' => $now,
                ]);
            }

            AccountController::recalculateAccountBalance($tenantId, $id);
            $updatedAccount = DB::table('accounts')->where('id', $id)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_update', 'accounts', $id, $oldValues, [
                'account_name' => $updatedAccount->account_name,
                'opening_balance' => $newOpening,
                'status' => $updatedAccount->status,
            ]);

            DB::commit();

            return $this->successResponse($updatedAccount, 'Cash account updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update cash account: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete Cash Account (Prohibited).
     * DELETE /api/v1/cash-accounts/{id}
     */
    public function destroy(Request $request, $id)
    {
        return $this->errorResponse(
            'Default Cash Account cannot be deleted as it is required by the system for all cash receipt and payment operations.',
            400
        );
    }
}
