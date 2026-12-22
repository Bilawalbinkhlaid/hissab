<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class BankPaymentController extends BaseApiController
{
    /**
     * List Bank Payment Vouchers (BPV).
     * GET /api/v1/bank-payments
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.bpv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view bank payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('bank_payments as bp')
            ->leftJoin('accounts as a', 'bp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'bp.branch_id', '=', 'b.id')
            ->select('bp.*', 'a.account_name', 'a.bank_name', 'b.name as branch_name')
            ->where('bp.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $query->where('bp.branch_id', (int) $branchId);
        }

        if ($accountId = $request->query('account_id')) {
            $query->where('bp.account_id', (int) $accountId);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->where('bp.payment_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->where('bp.payment_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search, $tenantId) {
                $q->where('bp.payment_no', 'like', "%{$search}%")
                  ->orWhere('bp.cheque_no', 'like', "%{$search}%")
                  ->orWhere('bp.notes', 'like', "%{$search}%")
                  ->orWhere('a.account_name', 'like', "%{$search}%")
                  ->orWhereExists(function ($sub) use ($search, $tenantId) {
                      $sub->select(DB::raw(1))
                          ->from('bank_payment_items as bpi')
                          ->whereColumn('bpi.bank_payment_id', 'bp.id')
                          ->where(function ($party) use ($search, $tenantId) {
                              $party->where(function ($customer) use ($search, $tenantId) {
                                  $customer->where('bpi.party_type', 'customer')
                                      ->whereIn('bpi.party_id', function ($ids) use ($search, $tenantId) {
                                          $ids->select('id')
                                              ->from('customers')
                                              ->where('tenant_id', $tenantId)
                                              ->where('name', 'like', "%{$search}%");
                                      });
                              })->orWhere(function ($vendor) use ($search, $tenantId) {
                                  $vendor->where('bpi.party_type', 'vendor')
                                      ->whereIn('bpi.party_id', function ($ids) use ($search, $tenantId) {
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

        $query->orderBy('bp.payment_date', 'desc')->orderBy('bp.id', 'desc');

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
     * Create Bank Payment Voucher (BPV).
     * POST /api/v1/bank-payments
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.bpv_create') && !$this->userHasPermission($user, 'vouchers.create')) {
            return $this->permissionDeniedResponse('create bank payment vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'cheque_no' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:vendor,customer,account,other',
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

            $id = VoucherPostingService::postPayment('bank', $postData);
            $payment = $this->fetchSinglePayment($tenantId, $id);

            return $this->successResponse($payment, 'Bank payment voucher posted successfully!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Bank Payment Voucher Details.
     * GET /api/v1/bank-payments/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.bpv_view') && !$this->userHasPermission($user, 'vouchers.view')) {
            return $this->permissionDeniedResponse('view bank payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $payment = $this->fetchSinglePayment($tenantId, $id, true);

        if (!$payment) {
            return $this->errorResponse('Bank payment voucher not found.', 404);
        }

        return $this->successResponse($payment);
    }

    /**
     * Update Bank Payment Voucher (BPV).
     * PUT /api/v1/bank-payments/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.bpv_edit') && !$this->userHasPermission($user, 'vouchers.edit')) {
            return $this->permissionDeniedResponse('edit bank payment vouchers');
        }

        $validator = Validator::make($request->all(), [
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'cheque_no' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.party_type' => 'nullable|in:vendor,customer,account,other',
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
                $payment = DB::table('bank_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) {
                    throw new \Exception('Bank payment voucher not found.');
                }

                $items = DB::table('bank_payment_items')->where('bank_payment_id', $id)->get();
                $vendorIds = [];
                $customerIds = [];

                if ($payment->party_type === 'vendor' && $payment->party_id) {
                    $vendorIds[$payment->party_id] = true;
                } elseif ($payment->party_type === 'customer' && $payment->party_id) {
                    $customerIds[$payment->party_id] = true;
                }

                // Reverse header bank account
                DB::table('accounts')->where('id', $payment->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $payment->amount);

                // Reverse row bank/cash accounts & track parties
                foreach ($items as $item) {
                    if ($item->bank_account_id) {
                        DB::table('accounts')->where('id', $item->bank_account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $item->amount);
                    }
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

                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('bank_payment_items')->where('bank_payment_id', $id)->delete();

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

                VoucherPostingService::postPayment('bank', $postData, (int) $id, $payment->payment_no);
            });

            $updated = $this->fetchSinglePayment($tenantId, $id);
            return $this->successResponse($updated, 'Bank payment voucher updated successfully!');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Bank Payment Voucher (BPV).
     * DELETE /api/v1/bank-payments/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'vouchers.bpv_delete') && !$this->userHasPermission($user, 'vouchers.delete')) {
            return $this->permissionDeniedResponse('delete bank payment vouchers');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $voucherNo = null;
            DB::transaction(function () use ($id, $tenantId, &$voucherNo) {
                $payment = DB::table('bank_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) {
                    throw new \Exception('Bank payment voucher not found.');
                }
                $voucherNo = $payment->payment_no;

                $items = DB::table('bank_payment_items')->where('bank_payment_id', $id)->get();
                $vendorIds = [];
                $customerIds = [];

                if ($payment->party_type === 'vendor' && $payment->party_id) {
                    $vendorIds[$payment->party_id] = true;
                } elseif ($payment->party_type === 'customer' && $payment->party_id) {
                    $customerIds[$payment->party_id] = true;
                }

                // Reverse header bank account
                DB::table('accounts')->where('id', $payment->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $payment->amount);

                // Reverse row bank/cash accounts & track parties
                foreach ($items as $item) {
                    if ($item->bank_account_id) {
                        DB::table('accounts')->where('id', $item->bank_account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $item->amount);
                    }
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

                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'bank_payment')->where('reference_id', $id)->delete();
                DB::table('bank_payment_items')->where('bank_payment_id', $id)->delete();
                DB::table('bank_payments')->where('id', $id)->delete();

                foreach (array_keys($vendorIds) as $vid) {
                    PurchaseController::recalculateVendorLedger($tenantId, $vid);
                }
                foreach (array_keys($customerIds) as $cid) {
                    SaleController::recalculateCustomerLedger($tenantId, $cid);
                }

                AuditService::log('delete', 'bank_payments', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Bank payment voucher '{$voucherNo}' deleted and account balance reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Attach line items and resolved party/account names.
     */
    private function attachItems($payments)
    {
        foreach ($payments as $p) {
            $items = DB::table('bank_payment_items')->where('bank_payment_id', $p->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->bank_account_id) {
                    $acc = DB::table('accounts')->where('id', $item->bank_account_id)->first();
                    $item->party_name = $acc ? ('Transfer: ' . $acc->account_name) : ('Account #' . $item->bank_account_id);
                } else {
                    $item->party_name = 'Direct / Self Use';
                }
                $item->bank_account_name = $item->party_name;
            }
            $p->items = $items;

            if (count($items) === 1) {
                $p->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $p->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                $p->party_name = 'Direct / Self Use';
            }
        }
    }

    /**
     * Fetch a single bank payment voucher with items.
     */
    private function fetchSinglePayment($tenantId, $id, $withTransactions = false)
    {
        $payment = DB::table('bank_payments as bp')
            ->leftJoin('accounts as a', 'bp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'bp.branch_id', '=', 'b.id')
            ->select('bp.*', 'a.account_name', 'a.bank_name', 'b.name as branch_name')
            ->where('bp.id', $id)
            ->where('bp.tenant_id', $tenantId)
            ->first();

        if (!$payment) {
            return null;
        }

        $this->attachItems([$payment]);

        if ($withTransactions) {
            $payment->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'bank_payment')
                ->where('reference_id', $id)
                ->get();
        }

        return $payment;
    }
}
