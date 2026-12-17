@extends('layouts.app')

@section('title', 'Cash Accounts (Cash In Hand) — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Cash Accounts (Cash In Hand)</h3>
        <p class="text-muted m-0">Primary default cash in hand drawer and cash ledger register</p>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Cash In Hand</span>
            <h3 class="fw-bold text-success m-0 mt-1">PKR {{ number_format($totalBalance, 2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Opening Cash Balance</span>
            <h3 class="fw-bold text-info m-0 mt-1">PKR {{ number_format($totalOpening, 2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
            <span class="text-muted small text-uppercase fw-bold">Active Cash Accounts</span>
            <h3 class="fw-bold text-primary m-0 mt-1">{{ $accounts->count() }}</h3>
        </div>
    </div>
</div>

<!-- Cash Accounts Table / Empty State -->
@if($accounts->count() > 0)
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-money-bill-wave me-2 text-success"></i> Cash Account Register</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Cash Account Name</th>
                            <th>Opening Balance</th>
                            <th>Current Balance (Cash in Hand)</th>
                            <th>Status</th>
                            <th>Created Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $index => $acc)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="fw-bold text-dark fs-6">
                                    <i class="fa-solid fa-wallet text-success me-2"></i> {{ $acc->account_name }}
                                </td>
                                <td>PKR {{ number_format($acc->opening_balance, 2) }}</td>
                                <td>
                                    <strong class="fs-6 {{ $acc->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                                        PKR {{ number_format($acc->current_balance, 2) }}
                                    </strong>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $acc->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($acc->status) }}
                                    </span>
                                </td>
                                <td>{{ date('d M Y', strtotime($acc->created_at)) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tenant.accounts.statement', $acc->id) }}" class="btn btn-outline-primary btn-sm fw-bold">
                                        <i class="fa-solid fa-file-invoice me-1"></i> Statement
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary btn-sm ms-1" data-bs-toggle="modal" data-bs-target="#editCashModal{{ $acc->id }}">
                                        <i class="fa-solid fa-edit"></i> Edit
                                    </button>
                                </td>
                            </tr>

                            <!-- Edit Cash Account Modal -->
                            <div class="modal fade" id="editCashModal{{ $acc->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <form action="{{ route('tenant.cash-accounts.update', $acc->id) }}" method="POST">
                                        @csrf
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title fw-bold">Edit Cash Account — {{ $acc->account_name }}</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Account Name / Title <span class="text-danger">*</span></label>
                                                    <input type="text" name="account_name" class="form-control" value="{{ $acc->account_name }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Opening Cash Balance (PKR)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">PKR</span>
                                                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ $acc->opening_balance }}" min="0">
                                                    </div>
                                                    <div class="form-text text-muted">
                                                        <i class="fa-solid fa-circle-info text-info me-1"></i> Updating the opening balance will recalculate your running Cash In Hand balance.
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" {{ $acc->status == 'active' ? 'selected' : '' }}>Active</option>
                                                        <option value="inactive" {{ $acc->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary fw-bold">Save Changes</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="card shadow-sm border-0 py-5 text-center bg-white">
        <div class="card-body py-4">
            <i class="fa-solid fa-cash-register fa-4x text-success opacity-50 mb-3"></i>
            <h4 class="fw-bold text-dark">Default Cash Account</h4>
            <p class="text-muted mb-4">No cash accounts found for this tenant.</p>
        </div>
    </div>
@endif
@endsection
