<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\VoucherPostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class CashPaymentController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $payments = DB::table('cash_payments as cp')
            ->leftJoin('accounts as a', 'cp.account_id', '=', 'a.id')
            ->select('cp.*', 'a.account_name')
            ->where('cp.tenant_id', $tenantId)
            ->orderBy('cp.id', 'desc')
            ->get();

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

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->get();

        return view('tenant.vouchers.cash_payments.index', compact('payments', 'cashAccounts', 'vendors', 'customers'));
    }

    public function create()
    {
        $tenantId = (int)(active_tenant_id() ?: 1);

        $cashAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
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

        return view('tenant.vouchers.cash_payments.create', compact('cashAccounts', 'vendors', 'customers'));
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
            $id = VoucherPostingService::postPayment('cash', $request->all());

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.cash-payments.create')
                    ->with('success', 'Cash payment voucher posted and party ledgers updated! Ready for new voucher.')
                    ->with('print_id', $id);
            }

            return redirect()->route('tenant.cash-payments.index')
                ->with('success', 'Cash payment voucher posted and party ledgers updated!')
                ->with('print_id', $id);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $payment = DB::table('cash_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$payment) {
            return redirect()->route('tenant.cash-payments.index')->with('error', 'Cash payment not found.');
        }

        $items = DB::table('cash_payment_items')->where('cash_payment_id', $id)->get();

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $vendors = DB::table('vendors as v')->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('v.name', 'asc')->get();
        $customers = DB::table('customers as c')->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('c.name', 'asc')->get();

        return view('tenant.vouchers.cash_payments.edit', compact('payment', 'items', 'cashAccounts', 'vendors', 'customers'));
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
                $payment = DB::table('cash_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) throw new \Exception("Cash payment not found.");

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
                    'total_amount' => (float)$payment->amount,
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
                $postData['old_audit_values'] = $oldAuditValues;

                VoucherPostingService::postPayment('cash', $postData, $id, $payment->payment_no);
            });

            return redirect()->route('tenant.cash-payments.index')->with('success', 'Cash payment voucher updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $payment = DB::table('cash_payments')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payment) throw new \Exception("Cash payment not found.");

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
                    'total_amount' => (float)$payment->amount,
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

                AuditService::log('delete', 'cash_payments', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.cash-payments.index')->with('success', 'Cash payment voucher deleted and account reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
