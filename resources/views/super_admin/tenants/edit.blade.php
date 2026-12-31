@extends('layouts.super_admin')

@section('title', 'Edit Tenant — ' . $tenant->name . ' — Super Admin')

@section('content')
<div class="mb-4">
    <a href="{{ route('super-admin.tenants.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Tenants Directory
    </a>
    <h3 class="fw-bold m-0">Edit Organization / Tenant: {{ $tenant->name }}</h3>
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

        <form action="{{ route('super-admin.tenants.update', $tenant->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <h5 class="fw-bold text-danger border-bottom pb-2 mb-3">1. Organization General Information</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Business / Tenant Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $tenant->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Legal Name</label>
                    <input type="text" name="legal_name" class="form-control" value="{{ old('legal_name', $tenant->legal_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Contact Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $tenant->email) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $tenant->phone) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Account Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="pending" {{ old('status', $tenant->status) == 'pending' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="active" {{ old('status', $tenant->status) == 'active' ? 'selected' : '' }}>Active (Full Access)</option>
                        <option value="suspended" {{ old('status', $tenant->status) == 'suspended' ? 'selected' : '' }}>Suspended (Access Blocked)</option>
                        <option value="inactive" {{ old('status', $tenant->status) == 'inactive' ? 'selected' : '' }}>Inactive (Archived)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Subscription Expiry Date</label>
                    <input type="date" name="subscription_expires_at" class="form-control" value="{{ old('subscription_expires_at', $tenant->subscription_expires_at ? \Carbon\Carbon::parse($tenant->subscription_expires_at)->format('Y-m-d') : '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Base Currency <span class="text-danger">*</span></label>
                    <select name="currency" class="form-select" required>
                        <option value="PKR" {{ old('currency', $tenant->currency) == 'PKR' ? 'selected' : '' }}>PKR — Pakistani Rupee</option>
                        <option value="USD" {{ old('currency', $tenant->currency) == 'USD' ? 'selected' : '' }}>USD — US Dollar</option>
                        <option value="EUR" {{ old('currency', $tenant->currency) == 'EUR' ? 'selected' : '' }}>EUR — Euro</option>
                        <option value="AED" {{ old('currency', $tenant->currency) == 'AED' ? 'selected' : '' }}>AED — UAE Dirham</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">STRN / NTN Tax Reg #</label>
                    <input type="text" name="tax_number" class="form-control" placeholder="e.g. 1234567-8" value="{{ old('tax_number', $tenant->tax_number) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Website</label>
                    <input type="url" name="website" class="form-control" placeholder="https://example.com" value="{{ old('website', $tenant->website) }}">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Business Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Full address details">{{ old('address', $tenant->address) }}</textarea>
                </div>
            </div>

            <h5 class="fw-bold text-danger border-bottom pb-2 mb-3">2. Organization Logo</h5>
            <div class="row g-3 mb-4 align-items-center">
                <div class="col-md-3 text-center">
                    <div class="p-3 border rounded bg-light">
                        <label class="form-label d-block small text-muted font-weight-bold mb-2">Current Logo</label>
                        <img src="{{ asset($tenant->logo ?: 'images/logo.png') }}" alt="Tenant Logo" class="img-fluid rounded shadow-sm" style="max-height: 80px; width: auto; object-fit: contain;">
                    </div>
                </div>
                <div class="col-md-9">
                    <label class="form-label font-weight-bold">Upload New Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <div class="form-text text-muted">Upload PNG, JPG, or SVG file to update logo (Max 2MB). Recommended transparent PNG.</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="{{ route('super-admin.tenants.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-danger font-weight-bold px-4">
                    <i class="fa-solid fa-save me-1"></i> Update Tenant Details
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
