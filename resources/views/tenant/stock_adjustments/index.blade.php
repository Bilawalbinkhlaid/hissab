@extends('layouts.app')

@section('title', 'Stock Adjustments & Damage — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Stock Adjustments & Damage Recording</h3>
        <p class="text-muted m-0">Log manual inventory adjustments, corrections, damaged goods, or loss</p>
    </div>
    <button type="button" class="btn btn-primary font-weight-bold" data-bs-toggle="modal" data-bs-target="#createAdjustmentModal">
        <i class="fa-solid fa-plus me-1"></i> Log Adjustment / Damage
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Branch</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Quantity In</th>
                        <th>Quantity Out</th>
                        <th>Reason / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($adjustments as $adj)
                        <tr>
                            <td>{{ $adj->transaction_date }}</td>
                            <td>{{ $adj->branch_name }}</td>
                            <td><strong>{{ $adj->product_name }}</strong> (<code>{{ $adj->sku }}</code>)</td>
                            <td>
                                <span class="badge bg-{{ $adj->reference_type == 'adjustment_in' ? 'success' : ($adj->reference_type == 'damage' ? 'danger' : 'warning text-dark') }}">
                                    {{ strtoupper(str_replace('_', ' ', $adj->reference_type)) }}
                                </span>
                            </td>
                            <td class="text-success fw-bold">{{ $adj->quantity_in > 0 ? '+' . number_format($adj->quantity_in, 2) : '-' }}</td>
                            <td class="text-danger fw-bold">{{ $adj->quantity_out > 0 ? '-' . number_format($adj->quantity_out, 2) : '-' }}</td>
                            <td>{{ $adj->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Adjustment Modal -->
<div class="modal fade" id="createAdjustmentModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tenant.stock-adjustments.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Stock Adjustment / Damage</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Target Branch <span class="text-danger">*</span></label>
                        <select name="branch_id" class="form-select" required>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ active_branch_id() == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select select2" required>
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="adjustment_type" class="form-select" required>
                            <option value="adjustment_in">Adjustment IN (+ Add Stock)</option>
                            <option value="adjustment_out">Adjustment OUT (- Deduct Stock)</option>
                            <option value="damage">Damage / Loss (- Deduct Damaged Stock)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Quantity <span class="text-danger">*</span></label>
                        <input type="number" step="0.001" name="quantity" class="form-control" placeholder="0.000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Reason / Notes <span class="text-danger">*</span></label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Expired stock discarded during audit" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Adjustment</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
