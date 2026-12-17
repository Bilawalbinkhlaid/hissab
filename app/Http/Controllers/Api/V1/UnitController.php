<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class UnitController extends BaseApiController
{
    /**
     * List all units of measurement.
     * GET /api/v1/units
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'units.view')) {
            return $this->permissionDeniedResponse('view measurement units');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('units')
            ->where('tenant_id', $tenantId);

        // Search by name or short_name
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('short_name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('name', 'asc');

        // Check if full list is requested (e.g. for dropdowns)
        if ($request->boolean('all')) {
            $units = $query->get();
            return $this->successResponse($units);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $units = $query->forPage($page, $perPage)->get();

        return $this->successResponse($units, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single unit details.
     * GET /api/v1/units/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'units.view')) {
            return $this->permissionDeniedResponse('view measurement unit details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $unit = DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$unit) {
            return $this->errorResponse('Measurement unit not found.', 404);
        }

        // Attach product usage count
        $productsCount = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('unit_id', $id)
            ->count();

        $unit->products_count = $productsCount;

        return $this->successResponse($unit);
    }

    /**
     * Create a new measurement unit.
     * POST /api/v1/units
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'units.create')) {
            return $this->permissionDeniedResponse('create measurement units');
        }

        $tenantId = $this->getTenantId($user, $request);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'short_name' => 'required|string|max:20',
            'allow_decimal' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        // Check unique unit name per tenant
        $exists = DB::table('units')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($request) {
                $q->where('name', trim($request->name))
                  ->orWhere('short_name', trim($request->short_name));
            })
            ->exists();

        if ($exists) {
            return $this->errorResponse('A unit with this name or short name already exists in your catalog.', 422, [
                'name' => ['A unit with this name or short name already exists.']
            ]);
        }

        $now = Carbon::now();
        $id = DB::table('units')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => trim($request->name),
            'short_name' => trim($request->short_name),
            'allow_decimal' => $request->boolean('allow_decimal') ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $unit = DB::table('units')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_create', 'units', $id, null, [
            'name' => $unit->name,
            'short_name' => $unit->short_name,
        ]);

        return $this->successResponse($unit, 'Measurement unit created successfully.', 201);
    }

    /**
     * Update an existing measurement unit.
     * PUT/PATCH /api/v1/units/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'units.edit')) {
            return $this->permissionDeniedResponse('edit measurement units');
        }

        $tenantId = $this->getTenantId($user, $request);

        $unit = DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$unit) {
            return $this->errorResponse('Measurement unit not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'short_name' => 'required|string|max:20',
            'allow_decimal' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        // Unique check ignoring current record
        $exists = DB::table('units')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where(function ($q) use ($request) {
                $q->where('name', trim($request->name))
                  ->orWhere('short_name', trim($request->short_name));
            })
            ->exists();

        if ($exists) {
            return $this->errorResponse('A unit with this name or short name already exists in your catalog.', 422, [
                'name' => ['A unit with this name or short name already exists.']
            ]);
        }

        $oldValues = [
            'name' => $unit->name,
            'short_name' => $unit->short_name,
            'allow_decimal' => $unit->allow_decimal,
        ];

        $now = Carbon::now();
        DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => trim($request->name),
                'short_name' => trim($request->short_name),
                'allow_decimal' => $request->boolean('allow_decimal') ? 1 : 0,
                'updated_at' => $now,
            ]);

        $updatedUnit = DB::table('units')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_update', 'units', $id, $oldValues, [
            'name' => $updatedUnit->name,
            'short_name' => $updatedUnit->short_name,
        ]);

        return $this->successResponse($updatedUnit, 'Measurement unit updated successfully.');
    }

    /**
     * Delete a measurement unit.
     * DELETE /api/v1/units/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'units.delete')) {
            return $this->permissionDeniedResponse('delete measurement units');
        }

        $tenantId = $this->getTenantId($user, $request);

        $unit = DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$unit) {
            return $this->errorResponse('Measurement unit not found.', 404);
        }

        // Safety check: is unit used by any product?
        $hasProducts = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('unit_id', $id)
            ->exists();

        if ($hasProducts) {
            return $this->errorResponse('Cannot delete unit because it is currently linked to catalog products. Please reassign the products first.', 400);
        }

        DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'units', $id, [
            'name' => $unit->name,
            'short_name' => $unit->short_name,
        ], null);

        return $this->successResponse(null, "Measurement unit '{$unit->name}' deleted successfully.");
    }
}
