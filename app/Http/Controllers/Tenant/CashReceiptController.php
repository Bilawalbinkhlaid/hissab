<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\VoucherPostingService;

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
            $r->party_name = 'General';
            if ($r->party_type === 'customer' && $r->party_id) {
                $r->party_name = DB::table('customers')->where('id', $r->party_id)->value('name') ?: 'Customer #' . $r->party_id;
            } elseif ($r->party_type === 'vendor' && $r->party_id) {
                $r->party_name = DB::table('vendors')->where('id', $r->party_id)->value('name') ?: 'Vendor #' . $r->party_id;
            }
        }

        return view('tenant.vouchers.cash_receipts.index', compact('receipts'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();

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
            'party_type' => 'required|in:customer,vendor,other',
            'receipt_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        try {
            VoucherPostingService::postReceipt('cash', $request->all());
            return redirect()->route('tenant.cash-receipts.index')->with('success', 'Cash receipt posted and customer/vendor ledger updated!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
