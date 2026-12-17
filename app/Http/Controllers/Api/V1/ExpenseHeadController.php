<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class ExpenseHeadController extends BaseApiController
{
    /**
     * List all expense heads with usage statistics.
     * GET /api/v1/expense-heads
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expense_heads.view') && !$this->userHasPermission($user, 'expenses.manage') && !$this->userHasPermission($user, 'expenses.heads')) {
            return $this->permissionDeniedResponse('view expense heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        // Subquery for total amount spent under this head
        $spentSubquery = DB::table('expenses')
            ->select(DB::raw('COALESCE(SUM(amount), 0.00)'))
            ->whereColumn('expense_head_id', 'eh.id')
            ->where('tenant_id', $tenantId)
            ->where('status', 'posted');

        $countSubquery = DB::table('expenses')
            ->select(DB::raw('COUNT(*)'))
            ->whereColumn('expense_head_id', 'eh.id')
            ->where('tenant_id', $tenantId);

        $query = DB::table('expense_heads as eh')
            ->where('eh.tenant_id', $tenantId)
            ->select(
                'eh.id',
                'eh.name',
                'eh.description',
                'eh.status',
                'eh.created_at',
                'eh.updated_at'
            )
            ->selectSub($spentSubquery, 'total_spent')
            ->selectSub($countSubquery, 'expenses_count');

        if ($request->filled('status')) {
            $query->where('eh.status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('eh.name', 'like', "%{$search}%")
                  ->orWhere('eh.description', 'like', "%{$search}%");
            });
        }

        $query->orderBy('eh.name', 'asc');

        if ($request->boolean('all')) {
            $heads = $query->get();
            return $this->successResponse($heads);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $heads = $query->forPage($page, $perPage)->get();

        return $this->successResponse($heads, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single expense head details and recent expenses.
     * GET /api/v1/expense-heads/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expense_heads.view') && !$this->userHasPermission($user, 'expenses.manage') && !$this->userHasPermission($user, 'expenses.heads')) {
            return $this->permissionDeniedResponse('view expense head details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('expense_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Expense head not found.', 404);
        }

        $totals = DB::table('expenses')
            ->where('tenant_id', $tenantId)
            ->where('expense_head_id', $id)
            ->selectRaw('COUNT(*) as total_vouchers, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        $head->total_vouchers = (int) ($totals ? $totals->total_vouchers : 0);
        $head->total_amount_spent = (float) ($totals ? $totals->total_amount : 0.00);

        // Recent 10 expense records
        $recentExpenses = DB::table('expenses')
            ->where('tenant_id', $tenantId)
            ->where('expense_head_id', $id)
            ->orderBy('expense_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $head->recent_expenses = $recentExpenses;

        return $this->successResponse($head);
    }

    /**
     * Create a new expense head.
     * POST /api/v1/expense-heads
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expense_heads.create') && !$this->userHasPermission($user, 'expenses.manage') && !$this->userHasPermission($user, 'expenses.heads')) {
            return $this->permissionDeniedResponse('create expense heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);

        // Unique name per tenant
        $exists = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Expense head '{$name}' already exists in your organization.", 422, [
                'name' => ['Expense head name must be unique.']
            ]);
        }

        $now = Carbon::now();
        $id = DB::table('expense_heads')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $name,
            'description' => $request->description ? trim($request->description) : null,
            'status' => $request->input('status', 'active'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $head = DB::table('expense_heads')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_create', 'expense_heads', $id, null, [
            'name' => $head->name,
            'status' => $head->status,
        ]);

        return $this->successResponse($head, 'Expense head created successfully.', 201);
    }

    /**
     * Update an existing expense head.
     * PUT/PATCH /api/v1/expense-heads/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expense_heads.edit') && !$this->userHasPermission($user, 'expenses.manage') && !$this->userHasPermission($user, 'expenses.heads')) {
            return $this->permissionDeniedResponse('edit expense heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('expense_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Expense head not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);

        $exists = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Expense head '{$name}' already exists in your organization.", 422, [
                'name' => ['Expense head name must be unique.']
            ]);
        }

        $oldValues = (array) $head;
        $now = Carbon::now();

        DB::table('expense_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $name,
                'description' => $request->description ? trim($request->description) : null,
                'status' => $request->input('status', $head->status),
                'updated_at' => $now,
            ]);

        $updatedHead = DB::table('expense_heads')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_update', 'expense_heads', $id, $oldValues, [
            'name' => $updatedHead->name,
            'status' => $updatedHead->status,
        ]);

        return $this->successResponse($updatedHead, 'Expense head updated successfully.');
    }

    /**
     * Delete an expense head.
     * DELETE /api/v1/expense-heads/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'expense_heads.delete') && !$this->userHasPermission($user, 'expenses.manage') && !$this->userHasPermission($user, 'expenses.heads')) {
            return $this->permissionDeniedResponse('delete expense heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('expense_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Expense head not found.', 404);
        }

        // Safety check: is expense head used in expenses table?
        $hasExpenses = DB::table('expenses')
            ->where('tenant_id', $tenantId)
            ->where('expense_head_id', $id)
            ->exists();

        if ($hasExpenses) {
            return $this->errorResponse(
                'Cannot delete expense head because expense vouchers have already been recorded under this category. Please deactivate it instead.',
                400
            );
        }

        DB::table('expense_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'expense_heads', $id, [
            'name' => $head->name,
        ], null);

        return $this->successResponse(null, "Expense head '{$head->name}' deleted successfully.");
    }
}
