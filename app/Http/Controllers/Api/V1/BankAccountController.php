<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Tenant\AccountController;

class BankAccountController extends BaseApiController
{
    /**
     * List all bank accounts with real-time balance.
     * GET /api/v1/bank-accounts
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'bank_accounts.view') && !$this->userHasPermission($user, 'accounts.view')) {
            return $this->permissionDeniedResponse('view bank accounts');
        }

        $tenantId = $this->getTenantId($user, $request);

        // Recalculate balances
        $accountIds = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->pluck('id');

        foreach ($accountIds as $accId) {
            AccountController::recalculateAccountBalance($tenantId, $accId);
        }

        $query = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('account_name', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $query->orderBy('account_name', 'asc');

        if ($request->boolean('all')) {
            $accounts = $query->get();
            return $this->successResponse($accounts);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $accounts = $query->forPage($page, $perPage)->get();

        return $this->successResponse($accounts, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single bank account details and statement transactions.
     * GET /api/v1/bank-accounts/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'bank_accounts.view') && !$this->userHasPermission($user, 'accounts.view')) {
            return $this->permissionDeniedResponse('view bank account details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $account = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->first();

        if (!$account) {
            return $this->errorResponse('Bank account not found.', 404);
        }

        $currentBal = AccountController::recalculateAccountBalance($tenantId, $account->id);
        $account->current_balance = $currentBal;

        $statement = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();

        $account->recent_transactions = $statement;

        return $this->successResponse($account);
    }

    /**
     * Create a new bank account.
     * POST /api/v1/bank-accounts
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'bank_accounts.create') && !$this->userHasPermission($user, 'accounts.manage')) {
            return $this->permissionDeniedResponse('create bank accounts');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $validator = Validator::make($request->all(), [
            'account_name' => 'required|string|max:150',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        // Unique account number per tenant
        $accNum = trim($request->account_number);
        $exists = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_number', $accNum)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Bank account number '{$accNum}' already exists in your records.", 422, [
                'account_number' => ['Account number must be unique within your organization.']
            ]);
        }

        $openingBalance = (float) ($request->opening_balance ?: 0.00);

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $accountId = DB::table('accounts')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'account_name' => trim($request->account_name),
                'bank_name' => trim($request->bank_name),
                'account_number' => $accNum,
                'account_type' => 'bank',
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
                    'created_by' => $user->id,
                    'created_at' => $now,
                ]);
            }

            AccountController::recalculateAccountBalance($tenantId, $accountId);
            $account = DB::table('accounts')->where('id', $accountId)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_create', 'accounts', $accountId, null, [
                'account_name' => $account->account_name,
                'account_type' => 'bank',
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($account, 'Bank account created successfully.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create bank account: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing bank account.
     * PUT/PATCH /api/v1/bank-accounts/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'bank_accounts.edit') && !$this->userHasPermission($user, 'accounts.manage')) {
            return $this->permissionDeniedResponse('edit bank accounts');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $account = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->first();

        if (!$account) {
            return $this->errorResponse('Bank account not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'account_name' => 'required|string|max:150',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $accNum = trim($request->account_number);

        // Check uniqueness ignoring current record
        $exists = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('account_number', $accNum)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Bank account number '{$accNum}' is already assigned to another account.", 422, [
                'account_number' => ['Account number must be unique within your organization.']
            ]);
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
                    'bank_name' => trim($request->bank_name),
                    'account_number' => $accNum,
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
                            'credit' => 0.00,
                            'description' => "Opening Balance for Bank Account [{$request->account_name}] ({$request->bank_name})",
                        ]);
                } else {
                    DB::table('financial_transactions')->where('id', $tx->id)->delete();
                }
            } elseif ($newOpening > 0) {
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $account->branch_id ?: $branchId,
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
                    'created_by' => $user->id,
                    'created_at' => $now,
                ]);
            }

            AccountController::recalculateAccountBalance($tenantId, $id);
            $updatedAccount = DB::table('accounts')->where('id', $id)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_update', 'accounts', $id, $oldValues, [
                'account_name' => $updatedAccount->account_name,
                'bank_name' => $updatedAccount->bank_name,
                'account_number' => $updatedAccount->account_number,
                'opening_balance' => $newOpening,
                'status' => $updatedAccount->status,
            ]);

            DB::commit();

            return $this->successResponse($updatedAccount, 'Bank account updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update bank account: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a bank account.
     * DELETE /api/v1/bank-accounts/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'bank_accounts.delete') && !$this->userHasPermission($user, 'accounts.manage')) {
            return $this->permissionDeniedResponse('delete bank accounts');
        }

        $tenantId = $this->getTenantId($user, $request);

        $account = DB::table('accounts')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->first();

        if (!$account) {
            return $this->errorResponse('Bank account not found.', 404);
        }

        // Safety check: check if active transactions exist beyond opening balance
        $hasActiveTransactions = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('account_id', $id)
            ->where('reference_type', '!=', 'opening_balance')
            ->exists();

        if ($hasActiveTransactions) {
            return $this->errorResponse(
                'Cannot delete bank account because active financial vouchers, payments, or receipts are linked to it. Please deactivate the account instead.',
                400
            );
        }

        DB::beginTransaction();
        try {
            DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('account_id', $id)
                ->delete();

            DB::table('accounts')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'accounts', $id, [
                'account_name' => $account->account_name,
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
            ], null);

            DB::commit();

            return $this->successResponse(null, "Bank account '{$account->account_name}' ({$account->bank_name}) deleted successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete bank account: ' . $e->getMessage(), 500);
        }
    }
}
