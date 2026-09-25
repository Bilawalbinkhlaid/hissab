<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class CustomerController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $customers = DB::table('customers')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('tenant.customers.create');
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'customer_type' => 'required|in:retail,wholesale,corporate,other',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'required|in:debit,credit',
        ]);

        // Auto generate Customer Code if not provided
        $customerCode = $request->customer_code;
        if (!$customerCode) {
            $maxId = DB::table('customers')->where('tenant_id', $tenantId)->max('id') + 1;
            $customerCode = 'CUST-' . str_pad($maxId, 5, '0', STR_PAD_LEFT);
        }

        DB::beginTransaction();
        try {
            $openingBalance = (float)($request->opening_balance ?: 0.00);

            $customerId = DB::table('customers')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_code' => $customerCode,
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'phone' => $request->phone,
                'alt_phone' => $request->alt_phone,
                'email' => $request->email,
                'address' => $request->address,
                'city' => $request->city,
                'cnic_tax_no' => $request->cnic_tax_no,
                'customer_type' => $request->customer_type,
                'opening_balance' => $openingBalance,
                'opening_balance_type' => $request->opening_balance_type,
                'credit_limit' => $request->credit_limit ?: 0.00,
                'status' => 'active',
                'notes' => $request->notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Post Customer Opening Balance Ledger Entry if balance > 0
            if ($openingBalance > 0 && $branchId) {
                $debit = ($request->opening_balance_type === 'debit') ? $openingBalance : 0.00;
                $credit = ($request->opening_balance_type === 'credit') ? $openingBalance : 0.00;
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
                    'created_at' => now(),
                ]);
            }

            AuditService::log('create', 'customers', $customerId, null, ['name' => $request->name, 'code' => $customerCode]);

            DB::commit();
            return redirect()->route('tenant.customers.index')->with('success', 'Customer profile registered successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to register customer: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $customer = DB::table('customers')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$customer) abort(404);

        $ledgerEntries = DB::table('customer_ledger')
            ->where('customer_id', $id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'asc')
            ->get();

        $salesHistory = DB::table('sales')
            ->where('customer_id', $id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.customers.show', compact('customer', 'ledgerEntries', 'salesHistory'));
    }
}
