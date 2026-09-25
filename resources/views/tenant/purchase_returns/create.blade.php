@extends('layouts.app')

@section('title', 'New Purchase Return — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchase Returns
    </a>
    <h3 class="fw-bold m-0">Record Purchase Return to Supplier</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.purchase-returns.store') }}" method="POST">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Vendor & Return Info</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Select Vendor / Supplier <span class="text-danger">*</span></label>
                    <select name="vendor_id" class="form-select select2" required>
                        <option value="">Select Vendor</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->vendor_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Return Date <span class="text-danger">*</span></label>
                    <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label font-weight-bold">Reason / Notes</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g. Damaged batch returned to manufacturer">
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Returned Products</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle" id="returnTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50%;">Returned Product</th>
                            <th style="width: 25%;">Returned Quantity</th>
                            <th style="width: 25%;">Unit Cost (PKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="items[0][product_id]" class="form-select select2" required>
                                    <option value="">Select Product</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[0][quantity]" class="form-control" placeholder="1.000" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[0][unit_cost]" class="form-control" placeholder="0.00" required>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                    <i class="fa-solid fa-save me-1"></i> Post Purchase Return
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
