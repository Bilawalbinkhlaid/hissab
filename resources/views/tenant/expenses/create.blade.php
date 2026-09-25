@extends('layouts.app')

@section('title', 'Record Expense — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.expenses.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Expenses List
    </a>
    <h3 class="fw-bold m-0">Record Operating Expense</h3>
</div>

<div class="card shadow-sm border-0 col-md-8 mx-auto">
    <div class="card-body p-4">
        <form action="{{ route('tenant.expenses.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label font-weight-bold">Select Expense Head / Category <span class="text-danger">*</span></label>
                <select name="expense_head_id" class="form-select select2" required>
                    <option value="">Select Expense Head</option>
                    @foreach($expenseHeads as $head)
                        <option value="{{ $head->id }}">{{ $head->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Payment Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select select2" required>
                        <option value="">Select Account</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">
                                {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }}) — Balance: PKR {{ number_format($acc->current_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Expense Date <span class="text-danger">*</span></label>
                    <input type="date" name="expense_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label font-weight-bold">Expense Amount (PKR) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">PKR</span>
                    <input type="number" step="0.01" name="amount" class="form-control fs-5 fw-bold text-danger" placeholder="0.00" min="0.01" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label font-weight-bold">Description / Particulars</label>
                <textarea name="description" class="form-control" rows="3" placeholder="e.g. Paid September electricity bill for main office"></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.expenses.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 fw-bold">
                    <i class="fa-solid fa-check-circle me-1"></i> Post Expense Voucher
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
