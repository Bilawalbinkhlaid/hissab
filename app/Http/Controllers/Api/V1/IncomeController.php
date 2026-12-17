<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\IncomePostingService;
use App\Services\AuditService;

class IncomeController extends BaseApiController
{
    /**
     * List Direct Income Vouchers.
     * GET /api/v1/incomes
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income.view')) {
            return $this->permissionDeniedResponse('view incomes');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('incomes as i')
            ->leftJoin('income_heads as ih', 'i.income_head_id', '=', 'ih.id')
            ->leftJoin('accounts as a', 'i.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'i.branch_id', '=', 'b.id')
            ->select('i.*', 'ih.name as income_head_name', 'a.account_name', 'a.account_type', 'b.name as branch_name')
            ->where('i.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('i.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('i.account_id', (int) $accountId);
        }

        if ($incomeHeadId = $request->query('income_head_id')) {
            $query->whereExists(function ($sub) use ($incomeHeadId) {
                $sub->select(DB::raw(1))
                    ->from('income_items as ii')
                    ->whereColumn('ii.income_id', 'i.id')
                    ->where('ii.income_head_id', (int) $incomeHeadId);
            });
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('i.income_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('i.income_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('i.voucher_no', 'like', "%{$search}%")
                  ->orWhere('i.description', 'like', "%{$search}%")
                  ->orWhere('ih.name', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('i.income_date', 'desc')->orderBy('i.id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            $incomes = $query->get();
            $this->attachItems($incomes);
            return $this->successResponse($incomes);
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
     * Create Direct Income Voucher.
     * POST /api/v1/incomes
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income.create')) {
            return $this->permissionDeniedResponse('create incomes');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'income_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.income_head_id' => 'required|integer',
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

        // Verify receiving account belongs to tenant
        $account = DB::table('accounts')
            ->where('id', $request->account_id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid receiving account selected.', 422);
        }

        // Verify all income heads belong to tenant
        $headIds = collect($request->items)->pluck('income_head_id')->unique()->values();
        $validHeadsCount = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $headIds)
            ->count();

        if ($validHeadsCount !== $headIds->count()) {
            return $this->errorResponse('One or more selected income heads are invalid.', 422);
        }

        try {
            $postData = $request->all();
            $postData['tenant_id'] = $tenantId;
            $postData['branch_id'] = $branchId;

            $id = IncomePostingService::postIncome($postData);
            $income = $this->fetchSingleIncome($tenantId, $id);

            return $this->successResponse($income, 'Direct income recorded successfully!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Income Voucher Details.
     * GET /api/v1/incomes/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income.view')) {
            return $this->permissionDeniedResponse('view incomes');
        }

        $tenantId = $this->getTenantId($user, $request);
        $income = $this->fetchSingleIncome($tenantId, $id, true);

        if (!$income) {
            return $this->errorResponse('Income record not found.', 404);
        }

        return $this->successResponse($income);
    }

    /**
     * Update Direct Income Voucher.
     * PUT /api/v1/incomes/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income.edit')) {
            return $this->permissionDeniedResponse('edit incomes');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'income_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.income_head_id' => 'required|integer',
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
            return $this->errorResponse('Invalid receiving account selected.', 422);
        }

        $headIds = collect($request->items)->pluck('income_head_id')->unique()->values();
        $validHeadsCount = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $headIds)
            ->count();

        if ($validHeadsCount !== $headIds->count()) {
            return $this->errorResponse('One or more selected income heads are invalid.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $branchId, $request) {
                $income = DB::table('incomes')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$income) {
                    throw new \Exception('Income record not found.');
                }

                $items = DB::table('income_items')->where('income_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $income->voucher_no,
                    'total_amount' => (float) $income->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $income->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $income->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'income')->where('reference_id', $id)->delete();
                DB::table('income_items')->where('income_id', $id)->delete();

                $postData = $request->all();
                $postData['tenant_id'] = $tenantId;
                $postData['branch_id'] = $branchId ?: $income->branch_id;
                $postData['old_audit_values'] = $oldAuditValues;

                IncomePostingService::postIncome($postData, (int) $id, $income->voucher_no);
            });

            $updated = $this->fetchSingleIncome($tenantId, $id);
            return $this->successResponse($updated, 'Direct income record updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Direct Income Voucher.
     * DELETE /api/v1/incomes/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income.delete')) {
            return $this->permissionDeniedResponse('delete incomes');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $income = DB::table('incomes')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$income) {
                    throw new \Exception('Income record not found.');
                }
                $voucherNo = $income->voucher_no;

                $items = DB::table('income_items')->where('income_id', $id)->get();

                $oldAuditValues = [
                    'voucher_no' => $income->voucher_no,
                    'total_amount' => (float) $income->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $income->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $income->amount);
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'income')->where('reference_id', $id)->delete();
                DB::table('income_items')->where('income_id', $id)->delete();
                DB::table('incomes')->where('id', $id)->delete();

                AuditService::log('delete', 'incomes', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Income record '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and head summary to income records.
     */
    private function attachItems($incomes)
    {
        foreach ($incomes as $inc) {
            $items = DB::table('income_items as ii')
                ->leftJoin('income_heads as ih', 'ii.income_head_id', '=', 'ih.id')
                ->select('ii.*', 'ih.name as income_head_name')
                ->where('ii.income_id', $inc->id)
                ->get();

            $inc->items = $items;

            if (count($items) === 1) {
                $inc->head_summary = $items[0]->income_head_name ?: 'General';
            } elseif (count($items) > 1) {
                $inc->head_summary = count($items) . ' Line Items (Multiple Income Heads)';
            } else {
                $inc->head_summary = $inc->income_head_name ?: 'General';
            }
        }
    }

    /**
     * Fetch single income voucher with items.
     */
    private function fetchSingleIncome($tenantId, $id, $withTransactions = false)
    {
        $income = DB::table('incomes as i')
            ->leftJoin('income_heads as ih', 'i.income_head_id', '=', 'ih.id')
            ->leftJoin('accounts as a', 'i.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'i.branch_id', '=', 'b.id')
            ->select('i.*', 'ih.name as income_head_name', 'a.account_name', 'a.account_type', 'b.name as branch_name')
            ->where('i.id', $id)
            ->where('i.tenant_id', $tenantId)
            ->first();

        if (!$income) {
            return null;
        }

        $this->attachItems([$income]);

        if ($withTransactions) {
            $income->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'income')
                ->where('reference_id', $id)
                ->get();
        }

        return $income;
    }
}
