@extends('layouts.app')

@section('title', 'Bank Accounts (Cash In Bank) — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Bank Accounts (Cash In Bank)</h3>
        <p class="text-muted m-0">Manage business bank accounts, cheque accounts, and electronic payments</p>
    </div>
    <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addBankModal">
        <i class="fa-solid fa-plus-circle me-1"></i> Add Bank Account
    </button>
</div>

<!-- Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Cash In Bank</span>
            <h3 class="fw-bold text-primary m-0 mt-1">PKR {{ number_format($totalBalance, 2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Opening Bank Balance</span>
            <h3 class="fw-bold text-info m-0 mt-1">PKR {{ number_format($totalOpening, 2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
            <span class="text-muted small text-uppercase fw-bold">Active Bank Accounts</span>
            <h3 class="fw-bold text-success m-0 mt-1">{{ $accounts->count() }}</h3>
        </div>
    </div>
</div>

<!-- Bank Accounts Table / Empty State -->
@if($accounts->count() > 0)
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-building-columns me-2 text-primary"></i> Bank Account Register</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Account Title</th>
                            <th>Bank Name</th>
                            <th>Account # / IBAN</th>
                            <th>Opening Balance</th>
                            <th>Current Balance (Cash in Bank)</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $index => $acc)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="fw-bold text-dark fs-6">
                                    <i class="fa-solid fa-building-columns text-primary me-2"></i> {{ $acc->account_name }}
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $acc->bank_name ?: 'N/A' }}</span></td>
                                <td><code>{{ $acc->account_number ?: 'N/A' }}</code></td>
                                <td>PKR {{ number_format($acc->opening_balance, 2) }}</td>
                                <td>
                                    <strong class="fs-6 {{ $acc->current_balance >= 0 ? 'text-primary' : 'text-danger' }}">
                                        PKR {{ number_format($acc->current_balance, 2) }}
                                    </strong>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $acc->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($acc->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('tenant.accounts.statement', $acc->id) }}" class="btn btn-outline-primary btn-sm fw-bold">
                                        <i class="fa-solid fa-file-invoice me-1"></i> View Statement
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="card shadow-sm border-0 py-5 text-center bg-white">
        <div class="card-body py-4">
            <i class="fa-solid fa-building-columns fa-4x text-primary opacity-50 mb-3"></i>
            <h4 class="fw-bold text-dark">No Bank Accounts Added Yet</h4>
            <p class="text-muted mb-4">You have not created any company bank accounts yet.<br>Click below to register your business bank account with an opening balance.</p>
            <button type="button" class="btn btn-primary fw-bold px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addBankModal">
                <i class="fa-solid fa-plus-circle me-1"></i> Add First Bank Account
            </button>
        </div>
    </div>
@endif

<!-- Add Bank Account Modal -->
<div class="modal fade" id="addBankModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tenant.bank-accounts.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-2"></i> Add New Bank Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Account Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" class="form-control" placeholder="e.g. HBL Operational Account, Meezan Business Account" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Bank Name <span class="text-danger">*</span></label>
                        <input type="text" name="bank_name" class="form-control" placeholder="e.g. Habib Bank Limited, Meezan Bank, Allied Bank" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Account Number / IBAN <span class="text-danger">*</span></label>
                        <input type="text" name="account_number" class="form-control" placeholder="e.g. PK12HABB000123456789 or 0123456789" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Opening Bank Balance / Amount (PKR)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">PKR</span>
                            <input type="number" step="0.01" name="opening_balance" class="form-control" placeholder="0.00" value="0.00" min="0">
                        </div>
                        <div class="form-text text-muted">
                            <i class="fa-solid fa-circle-info text-info me-1"></i> Entering an opening amount will initialize your Cash in Bank and post an opening financial entry automatically.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Account Status</label>
                        <select name="status" class="form-select">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="fa-solid fa-check me-1"></i> Save Bank Account
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
