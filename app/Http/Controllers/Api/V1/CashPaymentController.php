<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class CashPaymentController extends BaseApiController
{
    /**
     * List Cash Payment Vouchers (CPV).
     * GET /api/v1/cash-payments
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.cpv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view cash payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('cash_payments as cp')
            ->leftJoin('accounts as a', 'cp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cp.branch_id', '=', 'b.id')
            ->select('cp.*', 'a.account_name', 'b.name as branch_name')
            ->where('cp.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('cp.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('cp.account_id', (int) $accountId);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('cp.payment_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('cp.payment_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search, $tenantId) {
                $q->where('cp.payment_no', 'like', "%{$search}%")
                  ->orWhere('cp.notes', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%")
                  ->orWhereExists(function ($sub) use ($search, $tenantId) {
                      $sub->select(DB::raw(1))
                          ->from('cash_payment_items as cpi')
                          ->whereColumn('cpi.cash_payment_id', 'cp.id')
                          ->where(function ($party) use ($search, $tenantId) {
                              $party->where(function ($customer) use ($search, $tenantId) {
                                  $customer->where('cpi.party_type', 'customer')
                                      ->whereIn('cpi.party_id', function ($ids) use ($search, $tenantId) {
                                          $ids->select('id')
                                              ->from('customers')
                                              ->where('tenant_id', $tenantId)
                                              ->where('name', 'like', "%{$search}%");
                                      });
                              })->orWhere(function ($vendor) use ($search, $tenantId) {
                                  $vendor->where('cpi.party_type', 'vendor')
                                      ->whereIn('cpi.party_id', function ($ids) use ($search, $tenantId) {
                                          $ids->select('id')
                                              ->from('vendors')
                                              ->where('tenant_id', $tenantId)
                                              ->where('name', 'like', "%{$search}%");
                                      });
                              });
                          });
                  });
            });
        }

        $query->orderBy('cp.payment_date', 'desc')->orderBy('cp.id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            $payments = $query->get();
            $this->attachItems($payments);
            return $this->successResponse($payments);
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
     * Create Cash Payment Voucher (CPV).
     * POST /api/v1/cash-payments
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.cpv_create') && !$this->userHasPermission($user, 'vouchers.create')) {
            return $this->permissionDeniedResponse('create cash payment vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:vendor,customer,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.notes' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        // Verify cash account belongs to tenant
        $account = DB::table('accounts')
            ->where('id', $request->account_id)
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid cash account selected.', 422);
        }

        try {
            $postData = $request->all();
            $postData['tenant_id'] = $tenantId;
            $postData['branch_id'] = $branchId;

            $id = VoucherPostingService::postPayment('cash', $postData);
            $payment = $this->fetchSinglePayment($tenantId, $id);

            return $this->successResponse($payment, 'Cash payment voucher posted and party ledgers updated!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Cash Payment Voucher Details.
     * GET /api/v1/cash-payments/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.cpv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view cash payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $payment = $this->fetchSinglePayment($tenantId, $id, true);

        if (!$payment) {
            return $this->errorResponse('Cash payment voucher not found.', 404);
        }

        return $this->successResponse($payment);
    }

    /**
     * Update Cash Payment Voucher (CPV).
     * PUT /api/v1/cash-payments/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.cpv_edit') && !$this->userHasPermission($user, 'vouchers.edit')) {
            return $this->permissionDeniedResponse('edit cash payment vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:vendor,customer,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.notes' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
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
            ->where('account_type', 'cash')
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid cash account selected.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $branchId, $request) {
                $payment = DB::table('cash_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) {
                    throw new \Exception('Cash payment voucher not found.');
                }

                $items = DB::table('cash_payment_items')->where('cash_payment_id', $id)->get();
                $vendorIds = [];
                $customerIds = [];

                if ($payment->party_type === 'vendor' && $payment->party_id) {
                    $vendorIds[$payment->party_id] = true;
                } elseif ($payment->party_type === 'customer' && $payment->party_id) {
                    $customerIds[$payment->party_id] = true;
                }

                foreach ($items as $item) {
                    if ($item->party_type === 'vendor' && $item->party_id) {
                        $vendorIds[$item->party_id] = true;
                    } elseif ($item->party_type === 'customer' && $item->party_id) {
                        $customerIds[$item->party_id] = true;
                    }
                }

                $oldAuditValues = [
                    'voucher_no' => $payment->payment_no,
                    'total_amount' => (float) $payment->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $payment->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $payment->amount);

                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();
                DB::table('cash_payment_items')->where('cash_payment_id', $id)->delete();

                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }
                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }

                $postData = $request->all();
                $postData['tenant_id'] = $tenantId;
                $postData['branch_id'] = $branchId ?: $payment->branch_id;
                $postData['old_audit_values'] = $oldAuditValues;

                VoucherPostingService::postPayment('cash', $postData, (int) $id, $payment->payment_no);
            });

            $updated = $this->fetchSinglePayment($tenantId, $id);
            return $this->successResponse($updated, 'Cash payment voucher updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Cash Payment Voucher (CPV).
     * DELETE /api/v1/cash-payments/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.cpv_delete') && !$this->userHasPermission($user, 'vouchers.delete')) {
            return $this->permissionDeniedResponse('delete cash payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $payment = DB::table('cash_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) {
                    throw new \Exception('Cash payment voucher not found.');
                }
                $voucherNo = $payment->payment_no;

                $items = DB::table('cash_payment_items')->where('cash_payment_id', $id)->get();
                $vendorIds = [];
                $customerIds = [];

                if ($payment->party_type === 'vendor' && $payment->party_id) {
                    $vendorIds[$payment->party_id] = true;
                } elseif ($payment->party_type === 'customer' && $payment->party_id) {
                    $customerIds[$payment->party_id] = true;
                }

                foreach ($items as $item) {
                    if ($item->party_type === 'vendor' && $item->party_id) {
                        $vendorIds[$item->party_id] = true;
                    } elseif ($item->party_type === 'customer' && $item->party_id) {
                        $customerIds[$item->party_id] = true;
                    }
                }

                $oldAuditValues = [
                    'voucher_no' => $payment->payment_no,
                    'total_amount' => (float) $payment->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $payment->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $payment->amount);

                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'cash_payment')->where('reference_id', $id)->delete();

                DB::table('cash_payment_items')->where('cash_payment_id', $id)->delete();
                DB::table('cash_payments')->where('id', $id)->delete();

                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }
                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }

                AuditService::log('delete', 'cash_payments', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Cash payment voucher '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and resolved party names to a collection of payments.
     */
    private function attachItems($payments)
    {
        foreach ($payments as $p) {
            $items = DB::table('cash_payment_items')->where('cash_payment_id', $p->id)->get();
            foreach ($items as $item) {
                $item->party_name = 'General';
                if ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                }
            }
            $p->items = $items;

            if (count($items) === 1) {
                $p->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $p->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                $p->party_name = 'General';
            }
        }
    }

    /**
     * Fetch a single payment voucher with items (and optionally financial transactions).
     */
    private function fetchSinglePayment($tenantId, $id, $withTransactions = false)
    {
        $payment = DB::table('cash_payments as cp')
            ->leftJoin('accounts as a', 'cp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cp.branch_id', '=', 'b.id')
            ->select('cp.*', 'a.account_name', 'b.name as branch_name')
            ->where('cp.id', $id)
            ->where('cp.tenant_id', $tenantId)
            ->first();

        if (!$payment) {
            return null;
        }

        $this->attachItems([$payment]);

        if ($withTransactions) {
            $payment->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'cash_payment')
                ->where('reference_id', $id)
                ->get();
        }

        return $payment;
    }
}
