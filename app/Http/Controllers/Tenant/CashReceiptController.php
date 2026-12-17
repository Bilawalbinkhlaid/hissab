<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\VoucherPostingService;
use App\Services\WhatsAppService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class CashReceiptController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $receipts = DB::table('cash_receipts as cr')
            ->leftJoin('accounts as a', 'cr.account_id', '=', 'a.id')
            ->select('cr.*', 'a.account_name')
            ->where('cr.tenant_id', $tenantId)
            ->orderBy('cr.id', 'desc')
            ->get();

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

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->get();

        return view('tenant.vouchers.cash_receipts.index', compact('receipts', 'cashAccounts', 'customers', 'vendors'));
    }

    public function create()
    {
        $tenantId = (int)(active_tenant_id() ?: 1);

        $cashAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->where('status', 'active')
            ->get();

        $customers = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('c.name', 'asc')
            ->get();

        $vendors = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('v.name', 'asc')
            ->get();

        return view('tenant.vouchers.cash_receipts.create', compact('cashAccounts', 'customers', 'vendors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        try {
            $id = VoucherPostingService::postReceipt('cash', $request->all());

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.cash-receipts.create')
                    ->with('success', 'Cash receipt voucher posted and party ledgers updated! Ready for new voucher.')
                    ->with('print_id', $id);
            }

            return redirect()->route('tenant.cash-receipts.index')
                ->with('success', 'Cash receipt voucher posted and party ledgers updated!')
                ->with('print_id', $id);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$receipt) {
            return redirect()->route('tenant.cash-receipts.index')->with('error', 'Cash receipt not found.');
        }

        $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $id)->get();

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $customers = DB::table('customers as c')->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('c.name', 'asc')->get();
        $vendors = DB::table('vendors as v')->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as current_balance'))
            ->orderBy('v.name', 'asc')->get();

        return view('tenant.vouchers.cash_receipts.edit', compact('receipt', 'items', 'cashAccounts', 'customers', 'vendors'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'receipt_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) throw new \Exception("Cash receipt not found.");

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
                    'total_amount' => (float)$receipt->amount,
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
                $postData['old_audit_values'] = $oldAuditValues;

                VoucherPostingService::postReceipt('cash', $postData, $id, $receipt->receipt_no);
            });

            return redirect()->route('tenant.cash-receipts.index')->with('success', 'Cash receipt voucher updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$receipt) throw new \Exception("Cash receipt not found.");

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
                    'total_amount' => (float)$receipt->amount,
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

                AuditService::log('delete', 'cash_receipts', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.cash-receipts.index')->with('success', 'Cash receipt voucher deleted and account reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
