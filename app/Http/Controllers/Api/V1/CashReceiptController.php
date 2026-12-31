<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class CashReceiptController extends BaseApiController
{
    /**
     * List Cash Receipt Vouchers (CRV).
     * GET /api/v1/cash-receipts
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.crv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view cash receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('cash_receipts as cr')
            ->leftJoin('accounts as a', 'cr.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cr.branch_id', '=', 'b.id')
            ->select('cr.*', 'a.account_name', 'b.name as branch_name')
            ->where('cr.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('cr.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('cr.account_id', (int) $accountId);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('cr.receipt_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('cr.receipt_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search, $tenantId) {
                $q->where('cr.receipt_no', 'like', "%{$search}%")
                  ->orWhere('cr.notes', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%")
                  ->orWhereExists(function ($sub) use ($search, $tenantId) {
                      $sub->select(DB::raw(1))
                          ->from('cash_receipt_items as cri')
                          ->whereColumn('cri.cash_receipt_id', 'cr.id')
                          ->where(function ($party) use ($search, $tenantId) {
                              $party->where(function ($customer) use ($search, $tenantId) {
                                  $customer->where('cri.party_type', 'customer')
                                      ->whereIn('cri.party_id', function ($ids) use ($search, $tenantId) {
                                          $ids->select('id')
                                              ->from('customers')
                                              ->where('tenant_id', $tenantId)
                                              ->where('name', 'like', "%{$search}%");
                                      });
                              })->orWhere(function ($vendor) use ($search, $tenantId) {
                                  $vendor->where('cri.party_type', 'vendor')
                                      ->whereIn('cri.party_id', function ($ids) use ($search, $tenantId) {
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

        $query->orderBy('cr.receipt_date', 'desc')->orderBy('cr.id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            $receipts = $query->get();
            $this->attachItems($receipts);
            return $this->successResponse($receipts);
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
     * Create Cash Receipt Voucher (CRV).
     * POST /api/v1/cash-receipts
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.crv_create') && !$this->userHasPermission($user, 'vouchers.create')) {
            return $this->permissionDeniedResponse('create cash receipt vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:customer,vendor,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.service_charge_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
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
            $postData = $request->all();
            $postData['tenant_id'] = $tenantId;
            $postData['branch_id'] = $branchId;

            $id = VoucherPostingService::postReceipt('cash', $postData);
            $receipt = $this->fetchSingleReceipt($tenantId, $id);

            return $this->successResponse($receipt, 'Cash receipt voucher posted and party ledgers updated!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Cash Receipt Voucher Details.
     * GET /api/v1/cash-receipts/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.crv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view cash receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $receipt = $this->fetchSingleReceipt($tenantId, $id, true);

        if (!$receipt) {
            return $this->errorResponse('Cash receipt voucher not found.', 404);
        }

        return $this->successResponse($receipt);
    }

    /**
     * Update Cash Receipt Voucher (CRV).
     * PUT /api/v1/cash-receipts/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.crv_edit') && !$this->userHasPermission($user, 'vouchers.edit')) {
            return $this->permissionDeniedResponse('edit cash receipt vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:customer,vendor,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.service_charge_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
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
                $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) {
                    throw new \Exception('Cash receipt voucher not found.');
                }

                $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $id)->get();
                $customerIds = [];
                $vendorIds = [];

                if ($receipt->party_type === 'customer' && $receipt->party_id) {
                    $customerIds[$receipt->party_id] = true;
                } elseif ($receipt->party_type === 'vendor' && $receipt->party_id) {
                    $vendorIds[$receipt->party_id] = true;
                }

                foreach ($items as $item) {
                    if ($item->party_type === 'customer' && $item->party_id) {
                        $customerIds[$item->party_id] = true;
                    } elseif ($item->party_type === 'vendor' && $item->party_id) {
                        $vendorIds[$item->party_id] = true;
                    }
                }

                $oldAuditValues = [
                    'voucher_no' => $receipt->receipt_no,
                    'total_amount' => (float) $receipt->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $receipt->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $receipt->amount);

                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();
                DB::table('cash_receipt_items')->where('cash_receipt_id', $id)->delete();

                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }
                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }

                $postData = $request->all();
                $postData['tenant_id'] = $tenantId;
                $postData['branch_id'] = $branchId ?: $receipt->branch_id;
                $postData['old_audit_values'] = $oldAuditValues;

                VoucherPostingService::postReceipt('cash', $postData, (int) $id, $receipt->receipt_no);
            });

            $updated = $this->fetchSingleReceipt($tenantId, $id);
            return $this->successResponse($updated, 'Cash receipt voucher updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Cash Receipt Voucher (CRV).
     * DELETE /api/v1/cash-receipts/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.crv_delete') && !$this->userHasPermission($user, 'vouchers.delete')) {
            return $this->permissionDeniedResponse('delete cash receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) {
                    throw new \Exception('Cash receipt voucher not found.');
                }
                $voucherNo = $receipt->receipt_no;

                $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $id)->get();
                $customerIds = [];
                $vendorIds = [];

                if ($receipt->party_type === 'customer' && $receipt->party_id) {
                    $customerIds[$receipt->party_id] = true;
                } elseif ($receipt->party_type === 'vendor' && $receipt->party_id) {
                    $vendorIds[$receipt->party_id] = true;
                }

                foreach ($items as $item) {
                    if ($item->party_type === 'customer' && $item->party_id) {
                        $customerIds[$item->party_id] = true;
                    } elseif ($item->party_type === 'vendor' && $item->party_id) {
                        $vendorIds[$item->party_id] = true;
                    }
                }

                $oldAuditValues = [
                    'voucher_no' => $receipt->receipt_no,
                    'total_amount' => (float) $receipt->amount,
                    'item_count' => count($items),
                ];

                DB::table('accounts')->where('id', $receipt->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $receipt->amount);

                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'cash_receipt')->where('reference_id', $id)->delete();

                DB::table('cash_receipt_items')->where('cash_receipt_id', $id)->delete();
                DB::table('cash_receipts')->where('id', $id)->delete();

                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }
                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }

                AuditService::log('delete', 'cash_receipts', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Cash receipt voucher '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and resolved party names to a collection of receipts.
     */
    private function attachItems($receipts)
    {
        foreach ($receipts as $r) {
            $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $r->id)->get();
            foreach ($items as $item) {
                $item->party_name = 'General';
                if ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                }
            }
            $r->items = $items;

            if (count($items) === 1) {
                $r->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $r->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                $r->party_name = 'General';
            }
        }
    }

    /**
     * Fetch a single receipt voucher with items (and optionally financial transactions).
     */
    private function fetchSingleReceipt($tenantId, $id, $withTransactions = false)
    {
        $receipt = DB::table('cash_receipts as cr')
            ->leftJoin('accounts as a', 'cr.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cr.branch_id', '=', 'b.id')
            ->select('cr.*', 'a.account_name', 'b.name as branch_name')
            ->where('cr.id', $id)
            ->where('cr.tenant_id', $tenantId)
            ->first();

        if (!$receipt) {
            return null;
        }

        $this->attachItems([$receipt]);

        if ($withTransactions) {
            $receipt->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'cash_receipt')
                ->where('reference_id', $id)
                ->get();
        }

        return $receipt;
    }
}
