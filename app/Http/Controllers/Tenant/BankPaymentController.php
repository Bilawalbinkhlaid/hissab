<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class BankPaymentController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $payments = DB::table('bank_payments as bp')
            ->leftJoin('accounts as a', 'bp.account_id', '=', 'a.id')
            ->select('bp.*', 'a.account_name')
            ->where('bp.tenant_id', $tenantId)
            ->orderBy('bp.id', 'desc')
            ->get();

        foreach ($payments as $p) {
            $items = DB::table('bank_payment_items as bpi')
                ->where('bpi.bank_payment_id', $p->id)
                ->get();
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

        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();

        return view('tenant.vouchers.bank_payments.index', compact('payments', 'bankAccounts'));
    }

    public function create()
    {
        $tenantId = (int)(active_tenant_id() ?: 1);

        $bankAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->where('status', 'active')
            ->get();

        $allAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        $vendors = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('v.name', 'asc')
            ->get();

        $customers = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('c.name', 'asc')
            ->get();

        return view('tenant.vouchers.bank_payments.create', compact('bankAccounts', 'allAccounts', 'vendors', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        try {
            $id = VoucherPostingService::postPayment('bank', $request->all());

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.bank-payments.create')
                    ->with('success', 'Bank payment voucher posted successfully! Ready for new voucher.')
                    ->with('print_id', $id);
            }

            return redirect()->route('tenant.bank-payments.index')
                ->with('success', 'Bank payment voucher posted successfully!')
                ->with('print_id', $id);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $payment = DB::table('bank_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$payment) {
            return redirect()->route('tenant.bank-payments.index')->with('error', 'Bank payment not found.');
        }

        $items = DB::table('bank_payment_items')->where('bank_payment_id', $id)->get();

        $bankAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->where('status', 'active')
            ->get();

        $allAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        $vendors = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('v.name', 'asc')
            ->get();

        $customers = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('c.name', 'asc')
            ->get();

        return view('tenant.vouchers.bank_payments.edit', compact('payment', 'items', 'bankAccounts', 'allAccounts', 'vendors', 'customers'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'payment_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $payment = DB::table('bank_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) throw new \Exception("Bank payment not found.");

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

                // Reverse row bank accounts & track parties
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
                    'total_amount' => (float)$payment->amount,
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
                $postData['old_audit_values'] = $oldAuditValues;

                VoucherPostingService::postPayment('bank', $postData, $id, $payment->payment_no);
            });

            return redirect()->route('tenant.bank-payments.index')->with('success', 'Bank payment voucher updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $payment = DB::table('bank_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) throw new \Exception("Bank payment not found.");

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

                // Reverse row bank accounts & track parties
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
                    'total_amount' => (float)$payment->amount,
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

                AuditService::log('delete', 'bank_payments', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.bank-payments.index')->with('success', 'Bank payment voucher deleted and account reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
