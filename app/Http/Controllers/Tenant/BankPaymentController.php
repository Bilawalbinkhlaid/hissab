<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\VoucherPostingService;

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
            $p->party_name = 'General';
            if ($p->party_type === 'vendor' && $p->party_id) {
                $p->party_name = DB::table('vendors')->where('id', $p->party_id)->value('name') ?: 'Vendor #' . $p->party_id;
            } elseif ($p->party_type === 'customer' && $p->party_id) {
                $p->party_name = DB::table('customers')->where('id', $p->party_id)->value('name') ?: 'Customer #' . $p->party_id;
            }
        }

        return view('tenant.vouchers.bank_payments.index', compact('payments'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();

        $bankAccounts = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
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

        return view('tenant.vouchers.bank_payments.create', compact('bankAccounts', 'vendors', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id' => 'required|integer',
            'party_type' => 'required|in:vendor,customer,other',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'cheque_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        try {
            VoucherPostingService::postPayment('bank', $request->all());
            return redirect()->route('tenant.bank-payments.index')->with('success', 'Bank payment posted and ledger updated!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
