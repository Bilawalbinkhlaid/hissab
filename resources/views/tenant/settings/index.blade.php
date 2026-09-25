@extends('layouts.app')

@section('title', 'Tenant Settings — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Organization Settings</h3>
        <p class="text-muted m-0">Configure operational parameters for sales, inventory, accounting and document prefixes</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.settings.update') }}" method="POST">
            @csrf

            <!-- Sales Settings -->
            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                <i class="fa-solid fa-cart-shopping me-2"></i> Sales & Stock Policy Settings
            </h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="allow_zero_stock_sale" value="1" id="zeroStock" {{ ($settings['allow_zero_stock_sale'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="zeroStock">Allow Zero Stock Sales</label>
                    </div>
                    <div class="form-text">Enable completing sales when stock balance is 0.</div>
                </div>

                <div class="col-md-4">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="allow_negative_stock" value="1" id="negStock" {{ ($settings['allow_negative_stock'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="negStock">Allow Negative Stock Balances</label>
                    </div>
                    <div class="form-text">Allow product stock to drop below 0.</div>
                </div>

                <div class="col-md-4">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="taxEnabled" {{ ($settings['tax_enabled'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="taxEnabled">Enable Invoice Tax Calculation</label>
                    </div>
                    <div class="form-text">Apply default tax rate on sales invoices.</div>
                </div>
            </div>

            <!-- Prefix Settings -->
            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                <i class="fa-solid fa-hashtag me-2"></i> Document Prefix Sequences
            </h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Sales Invoice Prefix</label>
                    <input type="text" name="sale_prefix" class="form-control" value="{{ $settings['sale_prefix'] ?? 'INV-' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Purchase Prefix</label>
                    <input type="text" name="purchase_prefix" class="form-control" value="{{ $settings['purchase_prefix'] ?? 'PUR-' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Cash Receipt Prefix</label>
                    <input type="text" name="cash_receipt_prefix" class="form-control" value="{{ $settings['cash_receipt_prefix'] ?? 'CR-' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Cash Payment Prefix</label>
                    <input type="text" name="cash_payment_prefix" class="form-control" value="{{ $settings['cash_payment_prefix'] ?? 'CP-' }}">
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                    <i class="fa-solid fa-save me-1"></i> Save Configuration
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
