<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class IncomeHeadController extends BaseApiController
{
    /**
     * List all income heads with usage statistics.
     * GET /api/v1/income-heads
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income_heads.view') && !$this->userHasPermission($user, 'income.view') && !$this->userHasPermission($user, 'income.manage')) {
            return $this->permissionDeniedResponse('view income heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        // Subquery for total amount received under this head
        $receivedSubquery = DB::table('incomes')
            ->select(DB::raw('COALESCE(SUM(amount), 0.00)'))
            ->whereColumn('income_head_id', 'ih.id')
            ->where('tenant_id', $tenantId)
            ->where('status', 'posted');

        $countSubquery = DB::table('incomes')
            ->select(DB::raw('COUNT(*)'))
            ->whereColumn('income_head_id', 'ih.id')
            ->where('tenant_id', $tenantId);

        $query = DB::table('income_heads as ih')
            ->where('ih.tenant_id', $tenantId)
            ->select(
                'ih.id',
                'ih.name',
                'ih.description',
                'ih.status',
                'ih.created_at',
                'ih.updated_at'
            )
            ->selectSub($receivedSubquery, 'total_received')
            ->selectSub($countSubquery, 'incomes_count');

        if ($request->filled('status')) {
            $query->where('ih.status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('ih.name', 'like', "%{$search}%")
                  ->orWhere('ih.description', 'like', "%{$search}%");
            });
        }

        $query->orderBy('ih.name', 'asc');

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
     * Get single income head details and recent incomes.
     * GET /api/v1/income-heads/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income_heads.view') && !$this->userHasPermission($user, 'income.view') && !$this->userHasPermission($user, 'income.manage')) {
            return $this->permissionDeniedResponse('view income head details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Income head not found.', 404);
        }

        $totals = DB::table('incomes')
            ->where('tenant_id', $tenantId)
            ->where('income_head_id', $id)
            ->selectRaw('COUNT(*) as total_vouchers, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        $head->total_vouchers = (int) ($totals ? $totals->total_vouchers : 0);
        $head->total_amount_received = (float) ($totals ? $totals->total_amount : 0.00);

        // Recent 10 income records
        $recentIncomes = DB::table('incomes')
            ->where('tenant_id', $tenantId)
            ->where('income_head_id', $id)
            ->orderBy('income_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $head->recent_incomes = $recentIncomes;

        return $this->successResponse($head);
    }

    /**
     * Create a new income head.
     * POST /api/v1/income-heads
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income_heads.create') && !$this->userHasPermission($user, 'income.create') && !$this->userHasPermission($user, 'income.manage')) {
            return $this->permissionDeniedResponse('create income heads');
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
        $exists = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Income head '{$name}' already exists in your organization.", 422, [
                'name' => ['Income head name must be unique.']
            ]);
        }

        $now = Carbon::now();
        $id = DB::table('income_heads')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $name,
            'description' => $request->description ? trim($request->description) : null,
            'status' => $request->input('status', 'active'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $head = DB::table('income_heads')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_create', 'income_heads', $id, null, [
            'name' => $head->name,
            'status' => $head->status,
        ]);

        return $this->successResponse($head, 'Income head created successfully.', 201);
    }

    /**
     * Update an existing income head.
     * PUT/PATCH /api/v1/income-heads/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income_heads.edit') && !$this->userHasPermission($user, 'income.edit') && !$this->userHasPermission($user, 'income.manage')) {
            return $this->permissionDeniedResponse('edit income heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Income head not found.', 404);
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

        $exists = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Income head '{$name}' already exists in your organization.", 422, [
                'name' => ['Income head name must be unique.']
            ]);
        }

        $oldValues = (array) $head;
        $now = Carbon::now();

        DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $name,
                'description' => $request->description ? trim($request->description) : null,
                'status' => $request->input('status', $head->status),
                'updated_at' => $now,
            ]);

        $updatedHead = DB::table('income_heads')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_update', 'income_heads', $id, $oldValues, [
            'name' => $updatedHead->name,
            'status' => $updatedHead->status,
        ]);

        return $this->successResponse($updatedHead, 'Income head updated successfully.');
    }

    /**
     * Delete an income head.
     * DELETE /api/v1/income-heads/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'income_heads.delete') && !$this->userHasPermission($user, 'income.delete') && !$this->userHasPermission($user, 'income.manage')) {
            return $this->permissionDeniedResponse('delete income heads');
        }

        $tenantId = $this->getTenantId($user, $request);

        $head = DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$head) {
            return $this->errorResponse('Income head not found.', 404);
        }

        // Safety check: is income head used in incomes table?
        $hasIncomes = DB::table('incomes')
            ->where('tenant_id', $tenantId)
            ->where('income_head_id', $id)
            ->exists();

        if ($hasIncomes) {
            return $this->errorResponse(
                'Cannot delete income head because direct income vouchers have already been recorded under this category. Please deactivate it instead.',
                400
            );
        }

        DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'income_heads', $id, [
            'name' => $head->name,
        ], null);

        return $this->successResponse(null, "Income head '{$head->name}' deleted successfully.");
    }
}
