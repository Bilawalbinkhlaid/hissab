<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class VendorController extends BaseApiController
{
    /**
     * List all vendors with current balance.
     * GET /api/v1/vendors
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vendors.view')) {
            return $this->permissionDeniedResponse('view vendors');
        }

        $tenantId = $this->getTenantId($user, $request);

        // Subquery for real-time running balance: (credit - debit) -> positive means payable to vendor
        $balanceSubquery = DB::table('vendor_ledger')
            ->select(DB::raw('COALESCE(SUM(credit) - SUM(debit), 0.00)'))
            ->whereColumn('vendor_id', 'v.id')
            ->where('tenant_id', $tenantId);

        $query = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select(
                'v.id',
                'v.vendor_code',
                'v.name',
                'v.contact_person',
                'v.phone',
                'v.alt_phone',
                'v.email',
                'v.city',
                'v.address',
                'v.tax_no',
                'v.opening_balance',
                'v.opening_balance_type',
                'v.credit_limit',
                'v.status',
                'v.created_at',
                'v.updated_at'
            )
            ->selectSub($balanceSubquery, 'current_balance');

        if ($request->filled('status')) {
            $query->where('v.status', $request->query('status'));
        }

        if ($request->filled('city')) {
            $query->where('v.city', $request->query('city'));
        }

        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('v.name', 'like', "%{$search}%")
                  ->orWhere('v.phone', 'like', "%{$search}%")
                  ->orWhere('v.vendor_code', 'like', "%{$search}%")
                  ->orWhere('v.city', 'like', "%{$search}%");
            });
        }

        $query->orderBy('v.name', 'asc');

        if ($request->boolean('all')) {
            $vendors = $query->get();
            return $this->successResponse($vendors);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $vendors = $query->forPage($page, $perPage)->get();

        return $this->successResponse($vendors, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single vendor details with ledger and purchases summary.
     * GET /api/v1/vendors/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vendors.view')) {
            return $this->permissionDeniedResponse('view vendor details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $vendor = DB::table('vendors')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$vendor) {
            return $this->errorResponse('Vendor not found.', 404);
        }

        // Calculate real-time balance
        $ledgerTotals = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $id)
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit, COALESCE(SUM(debit), 0) as total_debit')
            ->first();

        $currentBalance = (float) (($ledgerTotals ? $ledgerTotals->total_credit : 0) - ($ledgerTotals ? $ledgerTotals->total_debit : 0));

        $vendor->current_balance = $currentBalance;
        $vendor->balance_status = $currentBalance > 0 ? 'Payable (We Owe Vendor)' : ($currentBalance < 0 ? 'Advance (Paid in Advance)' : 'Clear');

        // Purchases summary
        $purchasesSummary = DB::table('purchases')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $id)
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(net_amount), 0) as total_purchased')
            ->first();

        $vendor->purchases_summary = [
            'total_bills' => (int) ($purchasesSummary ? $purchasesSummary->total_orders : 0),
            'total_purchased' => (float) ($purchasesSummary ? $purchasesSummary->total_purchased : 0.00),
        ];

        // Latest 10 ledger entries
        $recentLedger = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $id)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $vendor->recent_ledger = $recentLedger;

        return $this->successResponse($vendor);
    }

    /**
     * Create a new vendor profile.
     * POST /api/v1/vendors
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vendors.create')) {
            return $this->permissionDeniedResponse('create vendors');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'vendor_code' => 'nullable|string|max:50',
            'contact_person' => 'nullable|string|max:100',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'tax_no' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:credit,debit',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        // Auto vendor code if empty
        $vendorCode = trim($request->vendor_code ?: '');
        if (!$vendorCode) {
            $maxId = DB::table('vendors')->where('tenant_id', $tenantId)->max('id') ?: 0;
            $vendorCode = 'VEND-' . str_pad($maxId + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $codeExists = DB::table('vendors')
                ->where('tenant_id', $tenantId)
                ->where('vendor_code', $vendorCode)
                ->exists();

            if ($codeExists) {
                return $this->errorResponse("Vendor code '{$vendorCode}' is already in use.", 422, [
                    'vendor_code' => ['Vendor code must be unique.']
                ]);
            }
        }

        $openingBalance = (float) ($request->opening_balance ?: 0.00);
        $openingType = $request->opening_balance_type ?: 'credit';

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $vendorId = DB::table('vendors')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_code' => $vendorCode,
                'name' => trim($request->name),
                'contact_person' => $request->contact_person ? trim($request->contact_person) : null,
                'phone' => trim($request->phone),
                'alt_phone' => $request->alt_phone ? trim($request->alt_phone) : null,
                'email' => $request->email ? trim($request->email) : null,
                'address' => $request->address ? trim($request->address) : null,
                'city' => $request->city ? trim($request->city) : null,
                'tax_no' => $request->tax_no ? trim($request->tax_no) : null,
                'opening_balance' => $openingBalance,
                'opening_balance_type' => $openingType,
                'credit_limit' => (float) ($request->credit_limit ?: 0.00),
                'status' => $request->input('status', 'active'),
                'notes' => $request->notes ? trim($request->notes) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Post Vendor Opening Balance Ledger Entry if balance > 0
            if ($openingBalance > 0 && $branchId) {
                $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                $runningBalance = $credit - $debit;

                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $vendorId,
                    'entry_date' => date('Y-m-d'),
                    'reference_type' => 'opening_balance',
                    'reference_id' => $vendorId,
                    'reference_no' => $vendorCode,
                    'description' => 'Opening Balance',
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                    'created_at' => $now,
                ]);
            }

            $vendor = DB::table('vendors')->where('id', $vendorId)->first();
            $vendor->current_balance = ($openingType === 'credit') ? $openingBalance : (-$openingBalance);

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_create', 'vendors', $vendorId, null, [
                'name' => $vendor->name,
                'vendor_code' => $vendor->vendor_code,
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($vendor, 'Vendor profile created successfully.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create vendor: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing vendor profile.
     * PUT/PATCH /api/v1/vendors/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vendors.edit')) {
            return $this->permissionDeniedResponse('edit vendors');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $vendor = DB::table('vendors')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$vendor) {
            return $this->errorResponse('Vendor not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'contact_person' => 'nullable|string|max:100',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'tax_no' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:credit,debit',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $oldValues = (array) $vendor;

        DB::beginTransaction();
        try {
            $openingBalance = (float) ($request->opening_balance ?: 0.00);
            $openingType = $request->opening_balance_type ?: ($vendor->opening_balance_type ?: 'credit');

            $now = Carbon::now();
            DB::table('vendors')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'name' => trim($request->name),
                    'contact_person' => $request->contact_person ? trim($request->contact_person) : null,
                    'phone' => trim($request->phone),
                    'alt_phone' => $request->alt_phone ? trim($request->alt_phone) : null,
                    'email' => $request->email ? trim($request->email) : null,
                    'address' => $request->address ? trim($request->address) : null,
                    'city' => $request->city ? trim($request->city) : null,
                    'tax_no' => $request->tax_no ? trim($request->tax_no) : null,
                    'opening_balance' => $openingBalance,
                    'opening_balance_type' => $openingType,
                    'credit_limit' => (float) ($request->credit_limit ?: 0.00),
                    'status' => $request->input('status', $vendor->status),
                    'notes' => $request->notes ? trim($request->notes) : null,
                    'updated_at' => $now,
                ]);

            // Sync opening balance in vendor_ledger
            $ledgerEntry = DB::table('vendor_ledger')
                ->where('tenant_id', $tenantId)
                ->where('vendor_id', $id)
                ->where('reference_type', 'opening_balance')
                ->first();

            if ($ledgerEntry) {
                if ($openingBalance > 0) {
                    $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                    $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                    $runningBalance = $credit - $debit;

                    DB::table('vendor_ledger')->where('id', $ledgerEntry->id)->update([
                        'debit' => $debit,
                        'credit' => $credit,
                        'running_balance' => $runningBalance,
                    ]);
                } else {
                    DB::table('vendor_ledger')->where('id', $ledgerEntry->id)->delete();
                }
            } elseif ($openingBalance > 0 && $branchId) {
                $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                $runningBalance = $credit - $debit;

                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $id,
                    'entry_date' => date('Y-m-d'),
                    'reference_type' => 'opening_balance',
                    'reference_id' => $id,
                    'reference_no' => $vendor->vendor_code,
                    'description' => 'Opening Balance',
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                    'created_at' => $now,
                ]);
            }

            $updatedVendor = DB::table('vendors')->where('id', $id)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_update', 'vendors', $id, $oldValues, [
                'name' => $updatedVendor->name,
                'phone' => $updatedVendor->phone,
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($updatedVendor, 'Vendor profile updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update vendor: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a vendor profile.
     * DELETE /api/v1/vendors/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vendors.delete')) {
            return $this->permissionDeniedResponse('delete vendors');
        }

        $tenantId = $this->getTenantId($user, $request);

        $vendor = DB::table('vendors')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$vendor) {
            return $this->errorResponse('Vendor not found.', 404);
        }

        // Safety 1: check if vendor has purchases
        $hasPurchases = DB::table('purchases')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $id)
            ->exists();

        if ($hasPurchases) {
            return $this->errorResponse('Cannot delete vendor because purchase orders/bills are recorded under this account. Please deactivate the vendor instead.', 400);
        }

        // Safety 2: check if non-opening ledger entries exist
        $hasActiveTransactions = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $id)
            ->where('reference_type', '!=', 'opening_balance')
            ->exists();

        if ($hasActiveTransactions) {
            return $this->errorResponse('Cannot delete vendor with active financial ledger transactions. Please deactivate the vendor instead.', 400);
        }

        DB::beginTransaction();
        try {
            DB::table('vendor_ledger')
                ->where('vendor_id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            DB::table('vendors')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'vendors', $id, [
                'name' => $vendor->name,
                'vendor_code' => $vendor->vendor_code,
            ], null);

            DB::commit();

            return $this->successResponse(null, "Vendor '{$vendor->name}' deleted successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Cannot delete vendor: ' . $e->getMessage(), 500);
        }
    }
}
