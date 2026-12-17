@extends('layouts.app')

@section('title', 'Register Product — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.products.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Catalog
    </a>
    <h3 class="fw-bold m-0">Register New Product</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.products.store') }}" method="POST">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. General Information</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Product SKU <span class="text-danger">*</span></label>
                    <input type="text" name="sku" class="form-control" placeholder="e.g. LAP-DELL-550" value="{{ old('sku') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Barcode</label>
                    <input type="text" name="barcode" class="form-control" placeholder="Barcode scanner value" value="{{ old('barcode') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Dell Inspiron 15 Laptop" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Category</label>
                    <div class="input-group">
                        <select name="category_id" id="productCategorySelect" class="form-select select2">
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddCategoryModal" title="Quick Add Category">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Brand</label>
                    <div class="input-group">
                        <select name="brand_id" class="form-select select2">
                            <option value="">Select Brand</option>
                            @foreach($brands as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddBrandModal" title="Quick Add Brand">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Measurement Unit <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <select name="unit_id" class="form-select" required>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddUnitModal" title="Quick Add Unit">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Unit Quantity (Pcs/Pack) <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" name="unit_qty" class="form-control" placeholder="1.000 (e.g. 12 for Dozen)" value="{{ old('unit_qty', '1.000') }}" required>
                    <div class="form-text text-muted">e.g., 12 for Dozen, 10 for Box, 1 for Piece.</div>
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Pricing & Tax</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Unit Purchase Price <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">PKR</span>
                        <input type="number" step="0.01" name="purchase_price" class="form-control" placeholder="0.00" value="{{ old('purchase_price') }}" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Unit Retail Sale Price <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">PKR</span>
                        <input type="number" step="0.01" name="sale_price" class="form-control" placeholder="0.00" value="{{ old('sale_price') }}" required>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">3. Initial Opening Stock Assignment</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Assign Opening Stock To Branch</label>
                    <select name="branch_id" class="form-select">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ active_branch_id() == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Opening Stock Quantity</label>
                    <input type="number" step="0.001" name="opening_stock" class="form-control" placeholder="0.000">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Low Stock Reorder Threshold</label>
                    <input type="number" step="0.001" name="reorder_level" class="form-control" placeholder="10.000" value="5.000">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.products.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" name="action" value="save_and_close" class="btn btn-outline-primary px-3 fw-bold">
                    <i class="fa-solid fa-check me-1"></i> Save & Close
                </button>
                <button type="submit" name="action" value="save_and_new" class="btn btn-primary px-4 fw-bold">
                    <i class="fa-solid fa-plus-circle me-1"></i> Save & New
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
