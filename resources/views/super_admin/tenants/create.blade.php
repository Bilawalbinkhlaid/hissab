@extends('layouts.super_admin')

@section('title', 'Register New Tenant — Super Admin')

@section('content')
<div class="mb-4">
    <a href="{{ route('super-admin.tenants.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Tenants Directory
    </a>
    <h3 class="fw-bold m-0">Register New Organization / Tenant</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="m-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('super-admin.tenants.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <h5 class="fw-bold text-danger border-bottom pb-2 mb-3">1. Organization Details</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Business / Tenant Name <span class="text-danger">*</span></label>
                    <input type="text" name="tenant_name" class="form-control" placeholder="e.g. Acme Corporation" value="{{ old('tenant_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Legal Name</label>
                    <input type="text" name="legal_name" class="form-control" placeholder="e.g. Acme Corp Pvt Ltd" value="{{ old('legal_name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Contact Email <span class="text-danger">*</span></label>
                    <input type="email" name="tenant_email" class="form-control" placeholder="info@acme.com" value="{{ old('tenant_email') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" name="tenant_phone" class="form-control" placeholder="+92 300 0000000" value="{{ old('tenant_phone') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Base Currency <span class="text-danger">*</span></label>
                    <select name="currency" class="form-select" required>
                        <option value="PKR" selected>PKR — Pakistani Rupee</option>
                        <option value="USD">USD — US Dollar</option>
                        <option value="EUR">EUR — Euro</option>
                        <option value="AED">AED — UAE Dirham</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">STRN / NTN Tax Reg #</label>
                    <input type="text" name="tax_number" class="form-control" placeholder="e.g. 1234567-8" value="{{ old('tax_number') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Subscription Expiry Date</label>
                    <input type="date" name="subscription_expires_at" class="form-control" value="{{ old('subscription_expires_at', date('Y-m-d', strtotime('+1 year'))) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Organization Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <div class="form-text text-muted">Upload PNG, JPG, or SVG logo file (Max 2MB).</div>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Business Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Full address details">{{ old('address') }}</textarea>
                </div>
            </div>

            <h5 class="fw-bold text-danger border-bottom pb-2 mb-3">2. Tenant Owner Credentials</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Owner Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="owner_name" class="form-control" placeholder="e.g. John Doe" value="{{ old('owner_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Owner Login Email <span class="text-danger">*</span></label>
                    <input type="email" name="owner_email" class="form-control" placeholder="owner@acme.com" value="{{ old('owner_email') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Owner Phone</label>
                    <input type="text" name="owner_phone" class="form-control" placeholder="+92 300 1111111" value="{{ old('owner_phone') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Password <span class="text-danger">*</span></label>
                    <input type="password" name="owner_password" class="form-control" placeholder="Minimum 6 characters" required>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('super-admin.tenants.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-danger font-weight-bold px-4">
                    <i class="fa-solid fa-check me-1"></i> Provision Tenant
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
