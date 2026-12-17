<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class CategoryController extends BaseApiController
{
    /**
     * List all product categories.
     * GET /api/v1/categories
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'categories.view')) {
            return $this->permissionDeniedResponse('view categories');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('categories as c')
            ->leftJoin('categories as p', 'c.parent_id', '=', 'p.id')
            ->where('c.tenant_id', $tenantId)
            ->select(
                'c.id',
                'c.name',
                'c.slug',
                'c.parent_id',
                'p.name as parent_name',
                'c.status',
                'c.created_at',
                'c.updated_at'
            );

        // Filter by status
        if ($request->filled('status')) {
            $query->where('c.status', $request->query('status'));
        }

        // Filter root categories or specific parent
        if ($request->has('parent_id')) {
            $parentId = $request->query('parent_id');
            if ($parentId === 'null' || $parentId === '' || $parentId === '0') {
                $query->whereNull('c.parent_id');
            } else {
                $query->where('c.parent_id', (int) $parentId);
            }
        }

        // Search by category name
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('c.name', 'like', "%{$search}%")
                  ->orWhere('c.slug', 'like', "%{$search}%");
            });
        }

        $query->orderBy('c.name', 'asc');

        if ($request->boolean('all')) {
            $categories = $query->get();
            return $this->successResponse($categories);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $categories = $query->forPage($page, $perPage)->get();

        return $this->successResponse($categories, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single category details.
     * GET /api/v1/categories/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'categories.view')) {
            return $this->permissionDeniedResponse('view category details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $category = DB::table('categories as c')
            ->leftJoin('categories as p', 'c.parent_id', '=', 'p.id')
            ->where('c.id', $id)
            ->where('c.tenant_id', $tenantId)
            ->select(
                'c.id',
                'c.name',
                'c.slug',
                'c.parent_id',
                'p.name as parent_name',
                'c.status',
                'c.created_at',
                'c.updated_at'
            )
            ->first();

        if (!$category) {
            return $this->errorResponse('Category not found.', 404);
        }

        $productsCount = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('category_id', $id)
            ->count();

        $subcategories = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->where('parent_id', $id)
            ->select('id', 'name', 'slug', 'status')
            ->get();

        $category->products_count = $productsCount;
        $category->subcategories = $subcategories;

        return $this->successResponse($category);
    }

    /**
     * Create a new category.
     * POST /api/v1/categories
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'categories.create')) {
            return $this->permissionDeniedResponse('create categories');
        }

        $tenantId = $this->getTenantId($user, $request);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'parent_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);
        $parentId = $request->filled('parent_id') ? (int) $request->parent_id : null;

        // If parent_id specified, check that parent belongs to this tenant
        if ($parentId) {
            $parentExists = DB::table('categories')
                ->where('id', $parentId)
                ->where('tenant_id', $tenantId)
                ->exists();

            if (!$parentExists) {
                return $this->errorResponse('Invalid parent category selected.', 422, [
                    'parent_id' => ['Selected parent category does not exist.']
                ]);
            }
        }

        // Unique name per tenant under same parent
        $exists = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->where('name', $name)
            ->where(function ($q) use ($parentId) {
                if ($parentId) {
                    $q->where('parent_id', $parentId);
                } else {
                    $q->whereNull('parent_id');
                }
            })
            ->exists();

        if ($exists) {
            return $this->errorResponse('A category with this name already exists at this level.', 422, [
                'name' => ['A category with this name already exists.']
            ]);
        }

        $now = Carbon::now();
        $id = DB::table('categories')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $name,
            'slug' => Str::slug($name),
            'parent_id' => $parentId,
            'status' => $request->input('status', 'active'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $category = DB::table('categories')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_create', 'categories', $id, null, [
            'name' => $category->name,
            'parent_id' => $category->parent_id,
            'status' => $category->status,
        ]);

        return $this->successResponse($category, 'Category created successfully.', 201);
    }

    /**
     * Update an existing category.
     * PUT/PATCH /api/v1/categories/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'categories.edit')) {
            return $this->permissionDeniedResponse('edit categories');
        }

        $tenantId = $this->getTenantId($user, $request);

        $category = DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$category) {
            return $this->errorResponse('Category not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'parent_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $name = trim($request->name);
        $parentId = $request->filled('parent_id') ? (int) $request->parent_id : null;

        // Prevent circular assignment (self as parent)
        if ($parentId && $parentId === (int) $id) {
            return $this->errorResponse('A category cannot be its own parent.', 422, [
                'parent_id' => ['A category cannot be its own parent.']
            ]);
        }

        if ($parentId) {
            $parentExists = DB::table('categories')
                ->where('id', $parentId)
                ->where('tenant_id', $tenantId)
                ->exists();

            if (!$parentExists) {
                return $this->errorResponse('Invalid parent category selected.', 422, [
                    'parent_id' => ['Selected parent category does not exist.']
                ]);
            }
        }

        // Unique check ignoring current record
        $exists = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('name', $name)
            ->where(function ($q) use ($parentId) {
                if ($parentId) {
                    $q->where('parent_id', $parentId);
                } else {
                    $q->whereNull('parent_id');
                }
            })
            ->exists();

        if ($exists) {
            return $this->errorResponse('A category with this name already exists at this level.', 422, [
                'name' => ['A category with this name already exists.']
            ]);
        }

        $oldValues = [
            'name' => $category->name,
            'parent_id' => $category->parent_id,
            'status' => $category->status,
        ];

        $now = Carbon::now();
        DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $name,
                'slug' => Str::slug($name),
                'parent_id' => $parentId,
                'status' => $request->input('status', $category->status),
                'updated_at' => $now,
            ]);

        $updatedCategory = DB::table('categories')->where('id', $id)->first();

        $this->logAudit($request, $user, $tenantId, null, 'api_update', 'categories', $id, $oldValues, [
            'name' => $updatedCategory->name,
            'parent_id' => $updatedCategory->parent_id,
            'status' => $updatedCategory->status,
        ]);

        return $this->successResponse($updatedCategory, 'Category updated successfully.');
    }

    /**
     * Delete a category.
     * DELETE /api/v1/categories/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'categories.delete')) {
            return $this->permissionDeniedResponse('delete categories');
        }

        $tenantId = $this->getTenantId($user, $request);

        $category = DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$category) {
            return $this->errorResponse('Category not found.', 404);
        }

        // Safety 1: check if referenced in products
        $hasProducts = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('category_id', $id)
            ->exists();

        if ($hasProducts) {
            return $this->errorResponse('Cannot delete category because it is associated with existing products. Deactivate it instead.', 400);
        }

        // Safety 2: check if has child categories
        $hasChildren = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->where('parent_id', $id)
            ->exists();

        if ($hasChildren) {
            return $this->errorResponse('Cannot delete category because it contains subcategories. Please reassign or delete subcategories first.', 400);
        }

        DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'categories', $id, [
            'name' => $category->name,
        ], null);

        return $this->successResponse(null, "Category '{$category->name}' deleted successfully.");
    }
}
