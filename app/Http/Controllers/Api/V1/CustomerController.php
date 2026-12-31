<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class CustomerController extends BaseApiController
{
    /**
     * List all customers with current balance.
     * GET /api/v1/customers
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'customers.view')) {
            return $this->permissionDeniedResponse('view customers');
        }

        $tenantId = $this->getTenantId($user, $request);

        // Subquery for real-time running balance: (debit - credit)
        $balanceSubquery = DB::table('customer_ledger')
            ->select(DB::raw('COALESCE(SUM(debit) - SUM(credit), 0.00)'))
            ->whereColumn('customer_id', 'c.id')
            ->where('tenant_id', $tenantId);

        $query = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select(
                'c.id',
                'c.customer_code',
                'c.name',
                'c.contact_person',
                'c.phone',
                'c.alt_phone',
                'c.email',
                'c.city',
                'c.address',
                'c.cnic_tax_no',
                'c.customer_type',
                'c.opening_balance',
                'c.opening_balance_type',
                'c.credit_limit',
                'c.status',
                'c.created_at',
                'c.updated_at'
            )
            ->selectSub($balanceSubquery, 'current_balance');

        // Filter by customer_type
        if ($request->filled('customer_type')) {
            $query->where('c.customer_type', $request->query('customer_type'));
        }

        // Filter by status (active/inactive)
        if ($request->filled('status')) {
            $query->where('c.status', $request->query('status'));
        }

        // Filter by city
        if ($request->filled('city')) {
            $query->where('c.city', $request->query('city'));
        }

        // Search by name, phone, code
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('c.name', 'like', "%{$search}%")
                  ->orWhere('c.phone', 'like', "%{$search}%")
                  ->orWhere('c.customer_code', 'like', "%{$search}%")
                  ->orWhere('c.city', 'like', "%{$search}%");
            });
        }

        $query->orderBy('c.name', 'asc');

        if ($request->boolean('all')) {
            $customers = $query->get();
            return $this->successResponse($customers);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $customers = $query->forPage($page, $perPage)->get();

        return $this->successResponse($customers, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single customer details with ledger and sales summary.
     * GET /api/v1/customers/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'customers.view')) {
            return $this->permissionDeniedResponse('view customer details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $customer = DB::table('customers')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        // Calculate real-time balance
        $ledgerTotals = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $id)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $currentBalance = (float) (($ledgerTotals ? $ledgerTotals->total_debit : 0) - ($ledgerTotals ? $ledgerTotals->total_credit : 0));

        $customer->current_balance = $currentBalance;
        $customer->balance_status = $currentBalance > 0 ? 'Receivable (Customer Owes)' : ($currentBalance < 0 ? 'Advance / Credit' : 'Clear');

        // Sales summary
        $salesSummary = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $id)
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(net_amount), 0) as total_spent')
            ->first();

        $customer->sales_summary = [
            'total_invoices' => (int) ($salesSummary ? $salesSummary->total_orders : 0),
            'total_spent' => (float) ($salesSummary ? $salesSummary->total_spent : 0.00),
        ];

        // Latest 10 ledger entries
        $recentLedger = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $id)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $customer->recent_ledger = $recentLedger;

        return $this->successResponse($customer);
    }

    /**
     * Create a new customer profile.
     * POST /api/v1/customers
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'customers.create')) {
            return $this->permissionDeniedResponse('create customers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'customer_type' => 'required|in:retail,wholesale,corporate,other',
            'customer_code' => 'nullable|string|max:50',
            'contact_person' => 'nullable|string|max:100',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'cnic_tax_no' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:debit,credit',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
            'has_monthly_service_charges' => 'nullable|boolean',
            'monthly_service_charges' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        // Auto customer code if not provided
        $customerCode = trim($request->customer_code ?: '');
        if (!$customerCode) {
            $maxId = DB::table('customers')->where('tenant_id', $tenantId)->max('id') ?: 0;
            $customerCode = 'CUST-' . str_pad($maxId + 1, 5, '0', STR_PAD_LEFT);
        } else {
            // Check code uniqueness per tenant
            $codeExists = DB::table('customers')
                ->where('tenant_id', $tenantId)
                ->where('customer_code', $customerCode)
                ->exists();

            if ($codeExists) {
                return $this->errorResponse("Customer code '{$customerCode}' is already in use.", 422, [
                    'customer_code' => ['Customer code must be unique.']
                ]);
            }
        }

        $openingBalance = (float) ($request->opening_balance ?: 0.00);
        $openingType = $request->opening_balance_type ?: 'debit';

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $customerId = DB::table('customers')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_code' => $customerCode,
                'name' => trim($request->name),
                'contact_person' => $request->contact_person ? trim($request->contact_person) : null,
                'phone' => trim($request->phone),
                'alt_phone' => $request->alt_phone ? trim($request->alt_phone) : null,
                'email' => $request->email ? trim($request->email) : null,
                'address' => $request->address ? trim($request->address) : null,
                'city' => $request->city ? trim($request->city) : null,
                'cnic_tax_no' => $request->cnic_tax_no ? trim($request->cnic_tax_no) : null,
                'customer_type' => $request->customer_type,
                'opening_balance' => $openingBalance,
                'opening_balance_type' => $openingType,
                'credit_limit' => (float) ($request->credit_limit ?: 0.00),
                'status' => $request->input('status', 'active'),
                'has_monthly_service_charges' => filter_var($request->input('has_monthly_service_charges', false), FILTER_VALIDATE_BOOLEAN),
                'monthly_service_charges' => filter_var($request->input('has_monthly_service_charges', false), FILTER_VALIDATE_BOOLEAN) ? (float) ($request->monthly_service_charges ?: 0.00) : 0.00,
                'notes' => $request->notes ? trim($request->notes) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Post Customer Opening Balance Ledger Entry if balance > 0
            if ($openingBalance > 0 && $branchId) {
                $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                $runningBalance = $debit - $credit;

                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $customerId,
                    'entry_date' => date('Y-m-d'),
                    'reference_type' => 'opening_balance',
                    'reference_id' => $customerId,
                    'reference_no' => $customerCode,
                    'description' => 'Opening Balance',
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                    'created_at' => $now,
                ]);
            }

            $customer = DB::table('customers')->where('id', $customerId)->first();
            $customer->current_balance = ($openingType === 'debit') ? $openingBalance : (-$openingBalance);

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_create', 'customers', $customerId, null, [
                'name' => $customer->name,
                'customer_code' => $customer->customer_code,
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($customer, 'Customer profile created successfully.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create customer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing customer profile.
     * PUT/PATCH /api/v1/customers/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'customers.edit')) {
            return $this->permissionDeniedResponse('edit customers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $customer = DB::table('customers')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'customer_type' => 'required|in:retail,wholesale,corporate,other',
            'contact_person' => 'nullable|string|max:100',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'cnic_tax_no' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:debit,credit',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
            'has_monthly_service_charges' => 'nullable|boolean',
            'monthly_service_charges' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $oldValues = (array) $customer;

        DB::beginTransaction();
        try {
            $openingBalance = (float) ($request->opening_balance ?: 0.00);
            $openingType = $request->opening_balance_type ?: ($customer->opening_balance_type ?: 'debit');

            $now = Carbon::now();
            DB::table('customers')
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
                    'cnic_tax_no' => $request->cnic_tax_no ? trim($request->cnic_tax_no) : null,
                    'customer_type' => $request->customer_type,
                    'opening_balance' => $openingBalance,
                    'opening_balance_type' => $openingType,
                    'credit_limit' => (float) ($request->credit_limit ?: 0.00),
                    'status' => $request->input('status', $customer->status),
                    'has_monthly_service_charges' => filter_var($request->input('has_monthly_service_charges', false), FILTER_VALIDATE_BOOLEAN),
                    'monthly_service_charges' => filter_var($request->input('has_monthly_service_charges', false), FILTER_VALIDATE_BOOLEAN) ? (float) ($request->monthly_service_charges ?: 0.00) : 0.00,
                    'notes' => $request->notes ? trim($request->notes) : null,
                    'updated_at' => $now,
                ]);

            // Sync opening balance in customer_ledger
            $ledgerEntry = DB::table('customer_ledger')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', $id)
                ->where('reference_type', 'opening_balance')
                ->first();

            if ($ledgerEntry) {
                if ($openingBalance > 0) {
                    $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                    $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                    $runningBalance = $debit - $credit;

                    DB::table('customer_ledger')->where('id', $ledgerEntry->id)->update([
                        'debit' => $debit,
                        'credit' => $credit,
                        'running_balance' => $runningBalance,
                    ]);
                } else {
                    DB::table('customer_ledger')->where('id', $ledgerEntry->id)->delete();
                }
            } elseif ($openingBalance > 0 && $branchId) {
                $debit = ($openingType === 'debit') ? $openingBalance : 0.00;
                $credit = ($openingType === 'credit') ? $openingBalance : 0.00;
                $runningBalance = $debit - $credit;

                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $id,
                    'entry_date' => date('Y-m-d'),
                    'reference_type' => 'opening_balance',
                    'reference_id' => $id,
                    'reference_no' => $customer->customer_code,
                    'description' => 'Opening Balance',
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                    'created_at' => $now,
                ]);
            }

            $updatedCustomer = DB::table('customers')->where('id', $id)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_update', 'customers', $id, $oldValues, [
                'name' => $updatedCustomer->name,
                'phone' => $updatedCustomer->phone,
                'opening_balance' => $openingBalance,
            ]);

            DB::commit();

            return $this->successResponse($updatedCustomer, 'Customer profile updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update customer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a customer profile.
     * DELETE /api/v1/customers/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'customers.delete')) {
            return $this->permissionDeniedResponse('delete customers');
        }

        $tenantId = $this->getTenantId($user, $request);

        $customer = DB::table('customers')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        // Safety 1: check if customer has sales invoices
        $hasSales = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $id)
            ->exists();

        if ($hasSales) {
            return $this->errorResponse('Cannot delete customer because sales invoices are recorded under this account. Please deactivate the customer instead.', 400);
        }

        // Safety 2: check if non-opening ledger entries exist (receipts, vouchers)
        $hasActiveTransactions = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $id)
            ->where('reference_type', '!=', 'opening_balance')
            ->exists();

        if ($hasActiveTransactions) {
            return $this->errorResponse('Cannot delete customer with active financial ledger transactions. Please deactivate the customer instead.', 400);
        }

        DB::beginTransaction();
        try {
            DB::table('customer_ledger')
                ->where('customer_id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            DB::table('customers')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'customers', $id, [
                'name' => $customer->name,
                'customer_code' => $customer->customer_code,
            ], null);

            DB::commit();

            return $this->successResponse(null, "Customer '{$customer->name}' deleted successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Cannot delete customer: ' . $e->getMessage(), 500);
        }
    }
}
