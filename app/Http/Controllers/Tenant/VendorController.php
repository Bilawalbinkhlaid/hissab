<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class VendorController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $vendors = DB::table('vendors')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.vendors.index', compact('vendors'));
    }

    public function create()
    {
        return view('tenant.vendors.create');
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'required|in:credit,debit',
        ]);

        $vendorCode = $request->vendor_code;
        if (!$vendorCode) {
            $maxId = DB::table('vendors')->where('tenant_id', $tenantId)->max('id') + 1;
            $vendorCode = 'VEND-' . str_pad($maxId, 5, '0', STR_PAD_LEFT);
        }

        DB::beginTransaction();
        try {
            $openingBalance = (float)($request->opening_balance ?: 0.00);

            $vendorId = DB::table('vendors')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_code' => $vendorCode,
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'phone' => $request->phone,
                'alt_phone' => $request->alt_phone,
                'email' => $request->email,
                'address' => $request->address,
                'city' => $request->city,
                'tax_no' => $request->tax_no,
                'opening_balance' => $openingBalance,
                'opening_balance_type' => $request->opening_balance_type,
                'credit_limit' => $request->credit_limit ?: 0.00,
                'status' => 'active',
                'notes' => $request->notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Post Vendor Opening Balance Ledger Entry if balance > 0
            if ($openingBalance > 0 && $branchId) {
                $credit = ($request->opening_balance_type === 'credit') ? $openingBalance : 0.00;
                $debit = ($request->opening_balance_type === 'debit') ? $openingBalance : 0.00;
                $runningBalance = $credit - $debit;

                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $vendorId,
                    'entry_date' => date('Y-m-d'),
                    'reference_type' => 'opening_balance',
                    'reference_id' => $vendorId,
                    'reference_no' => $vendorCode,
                    'description' => 'Opening Balance',
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                    'created_at' => now(),
                ]);
            }

            AuditService::log('create', 'vendors', $vendorId, null, ['name' => $request->name, 'code' => $vendorCode]);

            DB::commit();
            return redirect()->route('tenant.vendors.index')->with('success', 'Vendor profile registered successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to register vendor: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $vendor = DB::table('vendors')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$vendor) abort(404);

        $ledgerEntries = DB::table('vendor_ledger')
            ->where('vendor_id', $id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'asc')
            ->get();

        $purchasesHistory = DB::table('purchases')
            ->where('vendor_id', $id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.vendors.show', compact('vendor', 'ledgerEntries', 'purchasesHistory'));
    }
}
