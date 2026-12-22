<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class BankReceiptController extends BaseApiController
{
    /**
     * List Bank Receipt Vouchers (BRV).
     * GET /api/v1/bank-receipts
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.brv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view bank receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('bank_receipts as br')
            ->leftJoin('accounts as a', 'br.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'br.branch_id', '=', 'b.id')
            ->select('br.*', 'a.account_name', 'a.bank_name', 'b.name as branch_name')
            ->where('br.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('br.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('br.account_id', (int) $accountId);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('br.receipt_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('br.receipt_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search, $tenantId) {
                $q->where('br.receipt_no', 'like', "%{$search}%")
                  ->orWhere('br.cheque_no', 'like', "%{$search}%")
                  ->orWhere('br.notes', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%")
                  ->orWhereExists(function ($sub) use ($search, $tenantId) {
                      $sub->select(DB::raw(1))
                          ->from('bank_receipt_items as bri')
                          ->whereColumn('bri.bank_receipt_id', 'br.id')
                          ->where(function ($party) use ($search, $tenantId) {
                              $party->where(function ($customer) use ($search, $tenantId) {
                                  $customer->where('bri.party_type', 'customer')
                                      ->whereIn('bri.party_id', function ($ids) use ($search, $tenantId) {
                                          $ids->select('id')
                                              ->from('customers')
                                              ->where('tenant_id', $tenantId)
                                              ->where('name', 'like', "%{$search}%");
                                      });
                              })->orWhere(function ($vendor) use ($search, $tenantId) {
                                  $vendor->where('bri.party_type', 'vendor')
                                      ->whereIn('bri.party_id', function ($ids) use ($search, $tenantId) {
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

        $query->orderBy('br.receipt_date', 'desc')->orderBy('br.id', 'desc');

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
     * Create Bank Receipt Voucher (BRV).
     * POST /api/v1/bank-receipts
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.brv_create') && !$this->userHasPermission($user, 'vouchers.create')) {
            return $this->permissionDeniedResponse('create bank receipt vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'cheque_no' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:customer,vendor,account,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.bank_account_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.cheque_no' => 'nullable|string|max:100',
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
            ->where('account_type', 'bank')
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid bank account selected.', 422);
        }

        try {
            $postData = $request->all();
            $postData['tenant_id'] = $tenantId;
            $postData['branch_id'] = $branchId;

            $id = VoucherPostingService::postReceipt('bank', $postData);
            $receipt = $this->fetchSingleReceipt($tenantId, $id);

            return $this->successResponse($receipt, 'Bank receipt voucher posted successfully!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Bank Receipt Voucher Details.
     * GET /api/v1/bank-receipts/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.brv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view bank receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $receipt = $this->fetchSingleReceipt($tenantId, $id, true);

        if (!$receipt) {
            return $this->errorResponse('Bank receipt voucher not found.', 404);
        }

        return $this->successResponse($receipt);
    }

    /**
     * Update Bank Receipt Voucher (BRV).
     * PUT /api/v1/bank-receipts/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.brv_edit') && !$this->userHasPermission($user, 'vouchers.edit')) {
            return $this->permissionDeniedResponse('edit bank receipt vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'cheque_no' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:customer,vendor,account,other',
            'items.*.party_id' => 'nullable|integer',
            'items.*.bank_account_id' => 'nullable|integer',
            'items.*.party_selector' => 'nullable|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.cheque_no' => 'nullable|string|max:100',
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
            ->where('account_type', 'bank')
            ->first();

        if (!$account) {
            return $this->errorResponse('Invalid bank account selected.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $branchId, $request) {
                $receipt = DB::table('bank_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) {
                    throw new \Exception('Bank receipt voucher not found.');
                }

                $items = DB::table('bank_receipt_items')->where('bank_receipt_id', $id)->get();
                $customerIds = [];
                $vendorIds = [];

                if ($receipt->party_type === 'customer' && $receipt->party_id) {
                    $customerIds[$receipt->party_id] = true;
                } elseif ($receipt->party_type === 'vendor' && $receipt->party_id) {
                    $vendorIds[$receipt->party_id] = true;
                }

                // Reverse header bank account
                DB::table('accounts')->where('id', $receipt->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $receipt->amount);

                // Reverse row source accounts & track parties
                foreach ($items as $item) {
                    if ($item->bank_account_id) {
                        DB::table('accounts')->where('id', $item->bank_account_id)->where('tenant_id', $tenantId)->increment('current_balance', $item->amount);
                    }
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

                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('bank_receipt_items')->where('bank_receipt_id', $id)->delete();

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

                VoucherPostingService::postReceipt('bank', $postData, (int) $id, $receipt->receipt_no);
            });

            $updated = $this->fetchSingleReceipt($tenantId, $id);
            return $this->successResponse($updated, 'Bank receipt voucher updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Bank Receipt Voucher (BRV).
     * DELETE /api/v1/bank-receipts/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.brv_delete') && !$this->userHasPermission($user, 'vouchers.delete')) {
            return $this->permissionDeniedResponse('delete bank receipt vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $receipt = DB::table('bank_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) {
                    throw new \Exception('Bank receipt voucher not found.');
                }
                $voucherNo = $receipt->receipt_no;

                $items = DB::table('bank_receipt_items')->where('bank_receipt_id', $id)->get();
                $customerIds = [];
                $vendorIds = [];

                if ($receipt->party_type === 'customer' && $receipt->party_id) {
                    $customerIds[$receipt->party_id] = true;
                } elseif ($receipt->party_type === 'vendor' && $receipt->party_id) {
                    $vendorIds[$receipt->party_id] = true;
                }

                // Reverse header bank account
                DB::table('accounts')->where('id', $receipt->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $receipt->amount);

                // Reverse row source accounts & track parties
                foreach ($items as $item) {
                    if ($item->bank_account_id) {
                        DB::table('accounts')->where('id', $item->bank_account_id)->where('tenant_id', $tenantId)->increment('current_balance', $item->amount);
                    }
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

                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'bank_receipt')->where('reference_id', $id)->delete();
                DB::table('bank_receipt_items')->where('bank_receipt_id', $id)->delete();
                DB::table('bank_receipts')->where('id', $id)->delete();

                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }
                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }

                AuditService::log('delete', 'bank_receipts', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Bank receipt voucher '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and resolved party/account names.
     */
    private function attachItems($receipts)
    {
        foreach ($receipts as $r) {
            $items = DB::table('bank_receipt_items')->where('bank_receipt_id', $r->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->bank_account_id) {
                    $acc = DB::table('accounts')->where('id', $item->bank_account_id)->first();
                    $item->party_name = $acc ? ('Transfer: ' . $acc->account_name) : ('Account #' . $item->bank_account_id);
                } else {
                    $item->party_name = 'Direct Deposit / Inflow';
                }
                $item->bank_account_name = $item->party_name;
            }
            $r->items = $items;

            if (count($items) === 1) {
                $r->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $r->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                $r->party_name = 'Direct Deposit / Inflow';
            }
        }
    }

    /**
     * Fetch a single bank receipt voucher with items.
     */
    private function fetchSingleReceipt($tenantId, $id, $withTransactions = false)
    {
        $receipt = DB::table('bank_receipts as br')
            ->leftJoin('accounts as a', 'br.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'br.branch_id', '=', 'b.id')
            ->select('br.*', 'a.account_name', 'a.bank_name', 'b.name as branch_name')
            ->where('br.id', $id)
            ->where('br.tenant_id', $tenantId)
            ->first();

        if (!$receipt) {
            return null;
        }

        $this->attachItems([$receipt]);

        if ($withTransactions) {
            $receipt->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'bank_receipt')
                ->where('reference_id', $id)
                ->get();
        }

        return $receipt;
    }
}
