@extends('layouts.app')

@section('title', 'Financial Accounts — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Cash & Bank Accounts</h3>
        <p class="text-muted small m-0">Manage cash registers, bank accounts, and mobile wallets</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAccountModal">
        <i class="fa-solid fa-plus-circle me-1"></i> Add New Account
    </button>
</div>

<div class="row g-3 mb-4">
    @foreach($accounts as $acc)
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge {{ $acc->account_type == 'cash' ? 'bg-success' : 'bg-primary' }} text-uppercase">
                            <i class="fa-solid {{ $acc->account_type == 'cash' ? 'fa-money-bill-wave' : 'fa-building-columns' }} me-1"></i>
                            {{ $acc->account_type }}
                        </span>
                        <span class="badge {{ $acc->status == 'active' ? 'bg-light text-success border border-success' : 'bg-light text-secondary' }}">
                            {{ ucfirst($acc->status) }}
                        </span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">{{ $acc->account_name }}</h5>
                    @if($acc->account_type == 'bank')
                        <div class="small text-muted mb-3">
                            <div><strong>Bank:</strong> {{ $acc->bank_name ?: 'N/A' }}</div>
                            <div><strong>Account #:</strong> {{ $acc->account_number ?: 'N/A' }}</div>
                        </div>
                    @else
                        <div class="small text-muted mb-3">
                            <div><strong>Type:</strong> Physical Cash Counter</div>
                        </div>
                    @endif
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="text-muted small">Current Balance:</span>
                        <h4 class="fw-bold m-0 {{ $acc->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                            PKR {{ number_format($acc->current_balance, 2) }}
                        </h4>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('tenant.accounts.statement', $acc->id) }}" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="fa-solid fa-receipt me-1"></i> View Statement
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Add Account Modal -->
<div class="modal fade" id="createAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.accounts.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Cash / Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" class="form-control" placeholder="e.g. Main Cash Drawer, Meezan Bank Checking" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Account Type <span class="text-danger">*</span></label>
                        <select name="account_type" id="accountTypeSelect" class="form-select" required>
                            <option value="cash">Cash Register / Drawer</option>
                            <option value="bank">Bank Account</option>
                        </select>
                    </div>

                    <div id="bankDetailsFields" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" placeholder="e.g. Meezan Bank, HBL">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Number / IBAN</label>
                            <input type="text" name="account_number" class="form-control" placeholder="e.g. PK36MEZN001122334455">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00" min="0">
                        <small class="text-muted">Initial cash balance on system setup.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $('#accountTypeSelect').change(function() {
        if ($(this).val() === 'bank') {
            $('#bankDetailsFields').slideDown();
        } else {
            $('#bankDetailsFields').slideUp();
        }
    });
</script>
@endsection
