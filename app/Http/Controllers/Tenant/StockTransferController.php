<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StockService;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class StockTransferController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $transfers = DB::table('stock_transfers as st')
            ->join('branches as fb', 'st.from_branch_id', '=', 'fb.id')
            ->join('branches as tb', 'st.to_branch_id', '=', 'tb.id')
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'fb.name as from_branch_name', 'tb.name as to_branch_name')
            ->orderBy('st.id', 'desc')
            ->get();

        return view('tenant.stock_transfers.index', compact('transfers'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $products = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.stock_transfers.create', compact('branches', 'products'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'from_branch_id' => 'required|numeric',
            'to_branch_id' => 'required|numeric|different:from_branch_id',
            'transfer_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|numeric',
            'products.*.quantity' => 'required|numeric|min:0.001',
        ]);

        // Validate stock in source branch for all products
        foreach ($request->products as $item) {
            $available = StockService::checkStockAvailability($tenantId, $request->from_branch_id, $item['product_id'], $item['quantity']);
            if (!$available) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                return back()->withInput()->with('error', "Insufficient stock for {$product->name} in source branch.");
            }
        }

        DB::beginTransaction();
        try {
            $transferNumber = DocumentSequenceService::generateNextNumber($tenantId, 'stock_transfer');

            $transferId = DB::table('stock_transfers')->insertGetId([
                'tenant_id' => $tenantId,
                'transfer_number' => $transferNumber,
                'from_branch_id' => $request->from_branch_id,
                'to_branch_id' => $request->to_branch_id,
                'transfer_date' => $request->transfer_date,
                'status' => 'in_transit',
                'notes' => $request->notes,
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($request->products as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();

                DB::table('stock_transfer_items')->insert([
                    'stock_transfer_id' => $transferId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $product->purchase_price,
                ]);

                // Deduct stock from source branch immediately upon dispatch
                StockService::adjustStock(
                    $tenantId,
                    $request->from_branch_id,
                    $item['product_id'],
                    0.000,
                    $item['quantity'],
                    $product->purchase_price,
                    'stock_transfer_out',
                    $transferId,
                    "Stock Transfer Out {$transferNumber} to Branch #{$request->to_branch_id}"
                );
            }

            AuditService::log('create', 'stock_transfers', $transferId, null, ['transfer_number' => $transferNumber]);

            DB::commit();
            return redirect()->route('tenant.stock-transfers.index')->with('success', 'Stock transfer dispatched successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Transfer failed: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $transfer = DB::table('stock_transfers as st')
            ->join('branches as fb', 'st.from_branch_id', '=', 'fb.id')
            ->join('branches as tb', 'st.to_branch_id', '=', 'tb.id')
            ->where('st.id', $id)
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'fb.name as from_branch_name', 'tb.name as to_branch_name')
            ->first();

        if (!$transfer) abort(404);

        $items = DB::table('stock_transfer_items as sti')
            ->join('products as p', 'sti.product_id', '=', 'p.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sti.stock_transfer_id', $id)
            ->select('sti.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        return view('tenant.stock_transfers.show', compact('transfer', 'items'));
    }

    public function receive($id)
    {
        $tenantId = active_tenant_id();

        $transfer = DB::table('stock_transfers')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$transfer || $transfer->status !== 'in_transit') {
            return back()->with('error', 'Transfer is not in transit or cannot be received.');
        }

        DB::beginTransaction();
        try {
            $items = DB::table('stock_transfer_items')->where('stock_transfer_id', $id)->get();

            foreach ($items as $item) {
                // Add stock to destination branch
                StockService::adjustStock(
                    $tenantId,
                    $transfer->to_branch_id,
                    $item->product_id,
                    $item->quantity,
                    0.000,
                    $item->unit_cost,
                    'stock_transfer_in',
                    $id,
                    "Stock Transfer Received {$transfer->transfer_number}"
                );
            }

            DB::table('stock_transfers')
                ->where('id', $id)
                ->update(['status' => 'received', 'updated_at' => now()]);

            AuditService::log('receive', 'stock_transfers', $id);

            DB::commit();
            return back()->with('success', 'Stock transfer received and added to branch inventory.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Receive failed: ' . $e->getMessage());
        }
    }
}
