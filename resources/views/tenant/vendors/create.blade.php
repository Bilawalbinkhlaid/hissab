@extends('layouts.app')

@section('title', 'Register Vendor — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.vendors.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Vendors Directory
    </a>
    <h3 class="fw-bold m-0">Register New Vendor / Supplier</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.vendors.store') }}" method="POST">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Vendor & Contact Details</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Vendor Code</label>
                    <input type="text" name="vendor_code" class="form-control" placeholder="Auto-generated if empty">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Vendor / Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Apex Electronics Ltd" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" placeholder="Representative Name">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Phone Number <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" placeholder="+92 300 0000000" value="{{ old('phone') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Alternate Phone</label>
                    <input type="text" name="alt_phone" class="form-control" placeholder="+92 300 1111111">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="supplier@apex.com">
                </div>
                <div class="col-md-4">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" placeholder="Lahore">
                </div>
                <div class="col-md-4">
                    <label class="form-label">STRN / Tax Registration Number</label>
                    <input type="text" name="tax_no" class="form-control" placeholder="STRN-000000">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Physical Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Full company address"></textarea>
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Initial Opening Balance & Financial Terms</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Initial Opening Balance</label>
                    <div class="input-group">
                        <span class="input-group-text">PKR</span>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" placeholder="0.00">
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Balance Nature</label>
                    <select name="opening_balance_type" class="form-select">
                        <option value="credit" selected>CREDIT (Payable — We Owe Supplier)</option>
                        <option value="debit">DEBIT (Receivable — Supplier Credit / Advance)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Maximum Allowed Credit Limit</label>
                    <div class="input-group">
                        <span class="input-group-text">PKR</span>
                        <input type="number" step="0.01" name="credit_limit" class="form-control" placeholder="100000.00">
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.vendors.index') }}" class="btn btn-secondary">Cancel</a>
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
