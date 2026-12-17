<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class BrandController extends BaseApiController
{
    /**
     * List all product brands.
     * GET /api/v1/brands
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'brands.view')) {
            return $this->permissionDeniedResponse('view brands');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('brands')
            ->where('tenant_id', $tenantId);

        // Filter by status (active / inactive)
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        // Search by brand name
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $query->orderBy('name', 'asc');

        // Full list for selectors
        if ($request->boolean('all')) {
            $brands = $query->get();
            return $this->successResponse($brands);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $brands = $query->forPage($page, $perPage)->get();

        return $this->successResponse($brands, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single brand details.
     * GET /api/v1/brands/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'brands.view')) {
            return $this->permissionDeniedResponse('view brand details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $brand = DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$brand) {
            return $this->errorResponse('Brand not found.', 404);
        }

        $productsCount = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('brand_id', $id)
            ->count();

        $brand->products_count = $productsCount;

        return $this->successResponse($brand);
    }

    /**
     * Create a new brand.
     * POST /api/v1/brands
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'brands.create')) {
            return $this->permissionDeniedResponse('create brands');
        }

        $tenantId = $this->getTenantId($user, $request);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);

        // Check uniqueness per tenant
        $exists = DB::table('brands')
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse('A brand with this name already exists in your catalog.', 422, [
                'name' => ['A brand with this name already exists.']
            ]);
        }

        $now = Carbon::now();
        $id = DB::table('brands')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $name,
            'slug' => Str::slug($name),
            'status' => $request->input('status', 'active'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $brand = DB::table('brands')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_create', 'brands', $id, null, [
            'name' => $brand->name,
            'status' => $brand->status,
        ]);

        return $this->successResponse($brand, 'Brand registered successfully.', 201);
    }

    /**
     * Update an existing brand.
     * PUT/PATCH /api/v1/brands/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'brands.edit')) {
            return $this->permissionDeniedResponse('edit brands');
        }

        $tenantId = $this->getTenantId($user, $request);

        $brand = DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$brand) {
            return $this->errorResponse('Brand not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);

        $exists = DB::table('brands')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return $this->errorResponse('A brand with this name already exists in your catalog.', 422, [
                'name' => ['A brand with this name already exists.']
            ]);
        }

        $oldValues = [
            'name' => $brand->name,
            'status' => $brand->status,
        ];

        $now = Carbon::now();
        DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $name,
                'slug' => Str::slug($name),
                'status' => $request->input('status', $brand->status),
                'updated_at' => $now,
            ]);

        $updatedBrand = DB::table('brands')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_update', 'brands', $id, $oldValues, [
            'name' => $updatedBrand->name,
            'status' => $updatedBrand->status,
        ]);

        return $this->successResponse($updatedBrand, 'Brand updated successfully.');
    }

    /**
     * Delete a brand.
     * DELETE /api/v1/brands/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'brands.delete')) {
            return $this->permissionDeniedResponse('delete brands');
        }

        $tenantId = $this->getTenantId($user, $request);

        $brand = DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$brand) {
            return $this->errorResponse('Brand not found.', 404);
        }

        // Safety check: is brand used by products?
        $hasProducts = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('brand_id', $id)
            ->exists();

        if ($hasProducts) {
            return $this->errorResponse('Cannot delete brand because it is associated with existing products. Deactivate it instead by changing status to inactive.', 400);
        }

        DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'brands', $id, [
            'name' => $brand->name,
        ], null);

        return $this->successResponse(null, "Brand '{$brand->name}' deleted successfully.");
    }
}
