<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\ExpensePostingService;
use App\Services\AuditService;

class ExpenseController extends BaseApiController
{
    /**
     * List Operating Expense Vouchers.
     * GET /api/v1/expenses
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expenses.view')) {
            return $this->permissionDeniedResponse('view expenses');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('expenses as e')
            ->leftJoin('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->leftJoin('accounts as a', 'e.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->select('e.*', 'eh.name as expense_head_name', 'a.account_name', 'a.account_type', 'b.name as branch_name')
            ->where('e.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('e.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('e.account_id', (int) $accountId);
        }

        if ($expenseHeadId = $request->query('expense_head_id')) {
            $query->whereExists(function ($sub) use ($expenseHeadId) {
                $sub->select(DB::raw(1))
                    ->from('expense_items as ei')
                    ->whereColumn('ei.expense_id', 'e.id')
                    ->where('ei.expense_head_id', (int) $expenseHeadId);
            });
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('e.expense_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('e.expense_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('e.voucher_no', 'like', "%{$search}%")
                  ->orWhere('e.description', 'like', "%{$search}%")
                  ->orWhere('eh.name', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('e.expense_date', 'desc')->orderBy('e.id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            $expenses = $query->get();
            $this->attachItems($expenses);
            return $this->successResponse($expenses);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);
        $itemsCollection = collect($paginated->items());
        $this->attachItems($itemsCollection);

        return $this->successResponse($itemsCollection->values(), null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Create Operating Expense Voucher.
     * POST /api/v1/expenses
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expenses.create')) {
            return $this->permissionDeniedResponse('create expenses');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'expense_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.expense_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        // Verify payment account belongs to tenant
        $account = DB::table('accounts')
            ->where('id', $request->account_id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid payment account selected.', 422);
        }

        // Verify all expense heads belong to tenant
        $headIds = collect($request->items)->pluck('expense_head_id')->unique()->values();
        $validHeadsCount = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $headIds)
            ->count();

        if ($validHeadsCount !== $headIds->count()) {
            return $this->errorResponse('One or more selected expense heads are invalid.', 422);
        }

        try {
            $postData = $request->all();
            $postData['tenant_id'] = $tenantId;
            $postData['branch_id'] = $branchId;

            $id = ExpensePostingService::postExpense($postData);
            $expense = $this->fetchSingleExpense($tenantId, $id);

            return $this->successResponse($expense, 'Expense voucher recorded successfully!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Expense Voucher Details.
     * GET /api/v1/expenses/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expenses.view')) {
            return $this->permissionDeniedResponse('view expenses');
        }

        $tenantId = $this->getTenantId($user, $request);
        $expense = $this->fetchSingleExpense($tenantId, $id, true);

        if (!$expense) {
            return $this->errorResponse('Expense voucher not found.', 404);
        }

        return $this->successResponse($expense);
    }

    /**
     * Update Operating Expense Voucher.
     * PUT /api/v1/expenses/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expenses.edit')) {
            return $this->permissionDeniedResponse('edit expenses');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'expense_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.expense_head_id' => 'required|integer',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        $account = DB::table('accounts')
            ->where('id', $request->account_id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid payment account selected.', 422);
        }

        $headIds = collect($request->items)->pluck('expense_head_id')->unique()->values();
        $validHeadsCount = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $headIds)
            ->count();

        if ($validHeadsCount !== $headIds->count()) {
            return $this->errorResponse('One or more selected expense heads are invalid.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $branchId, $request) {
                $expense = DB::table('expenses')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$expense) {
                    throw new \Exception('Expense voucher not found.');
                }

                $items = DB::table('expense_items')->where('expense_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $expense->voucher_no,
                    'total_amount' => (float) $expense->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $expense->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $expense->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'expense')->where('reference_id', $id)->delete();
                DB::table('expense_items')->where('expense_id', $id)->delete();

                $postData = $request->all();
                $postData['tenant_id'] = $tenantId;
                $postData['branch_id'] = $branchId ?: $expense->branch_id;
                $postData['old_audit_values'] = $oldAuditValues;

                ExpensePostingService::postExpense($postData, (int) $id, $expense->voucher_no);
            });

            $updated = $this->fetchSingleExpense($tenantId, $id);
            return $this->successResponse($updated, 'Expense voucher updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Operating Expense Voucher.
     * DELETE /api/v1/expenses/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expenses.delete')) {
            return $this->permissionDeniedResponse('delete expenses');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $expense = DB::table('expenses')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$expense) {
                    throw new \Exception('Expense voucher not found.');
                }
                $voucherNo = $expense->voucher_no;

                $items = DB::table('expense_items')->where('expense_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $expense->voucher_no,
                    'total_amount' => (float) $expense->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $expense->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $expense->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'expense')->where('reference_id', $id)->delete();
                DB::table('expense_items')->where('expense_id', $id)->delete();
                DB::table('expenses')->where('id', $id)->delete();

                AuditService::log('delete', 'expenses', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Expense voucher '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and head summary to expense records.
     */
    private function attachItems($expenses)
    {
        foreach ($expenses as $ex) {
            $items = DB::table('expense_items as ei')
                ->leftJoin('expense_heads as eh', 'ei.expense_head_id', '=', 'eh.id')
                ->select('ei.*', 'eh.name as expense_head_name')
                ->where('ei.expense_id', $ex->id)
                ->get();

            $ex->items = $items;

            if (count($items) === 1) {
                $ex->head_summary = $items[0]->expense_head_name ?: 'General';
            } elseif (count($items) > 1) {
                $ex->head_summary = count($items) . ' Line Items (Multiple Expense Heads)';
            } else {
                $ex->head_summary = $ex->expense_head_name ?: 'General';
            }
        }
    }

    /**
     * Fetch single expense voucher with items.
     */
    private function fetchSingleExpense($tenantId, $id, $withTransactions = false)
    {
        $expense = DB::table('expenses as e')
            ->leftJoin('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->leftJoin('accounts as a', 'e.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->select('e.*', 'eh.name as expense_head_name', 'a.account_name', 'a.account_type', 'b.name as branch_name')
            ->where('e.id', $id)
            ->where('e.tenant_id', $tenantId)
            ->first();

        if (!$expense) {
            return null;
        }

        $this->attachItems([$expense]);

        if ($withTransactions) {
            $expense->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'expense')
                ->where('reference_id', $id)
                ->get();
        }

        return $expense;
    }
}
