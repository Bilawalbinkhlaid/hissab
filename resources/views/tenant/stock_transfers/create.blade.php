@extends('layouts.app')

@section('title', 'New Stock Transfer — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Stock Transfers
    </a>
    <h3 class="fw-bold m-0">Create Branch Stock Transfer</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.stock-transfers.store') }}" method="POST" id="transferForm">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Branch & Dispatch Info</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Dispatching Source Branch <span class="text-danger">*</span></label>
                    <select name="from_branch_id" class="form-select" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ active_branch_id() == $b->id ? 'selected' : '' }}>
                                {{ $b->name }} ({{ $b->branch_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Receiving Destination Branch <span class="text-danger">*</span></label>
                    <select name="to_branch_id" class="form-select" required>
                        <option value="">Select Receiving Branch</option>
                        @foreach($branches as $b)
                            @if(active_branch_id() != $b->id)
                                <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->branch_code }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Transfer Date <span class="text-danger">*</span></label>
                    <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Transfer Notes / Remarks</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g. Urgent stock rebalancing for Saddar branch sales">
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Transfer Items Selection</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle" id="itemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 65%;">Product <span class="text-danger">*</span></th>
                            <th style="width: 25%;">Transfer Quantity <span class="text-danger">*</span></th>
                            <th style="width: 10%;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <tr>
                            <td>
                                <select name="products[0][product_id]" class="form-select select2" required>
                                    <option value="">Select Product to Transfer</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="products[0][quantity]" class="form-control" placeholder="0.000" required>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm remove-row" disabled><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn">
                    <i class="fa-solid fa-plus me-1"></i> Add Another Item
                </button>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                    <i class="fa-solid fa-paper-plane me-1"></i> Dispatch Transfer
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let rowIndex = 1;
    $('#addRowBtn').click(function() {
        let newRow = `
            <tr>
                <td>
                    <select name="products[${rowIndex}][product_id]" class="form-select select2-dynamic" required>
                        <option value="">Select Product to Transfer</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" step="0.001" name="products[${rowIndex}][quantity]" class="form-control" placeholder="0.000" required>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>
        `;
        $('#itemsBody').append(newRow);
        $('.select2-dynamic').select2({ theme: 'bootstrap-5' });
        rowIndex++;
        updateRemoveButtons();
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        updateRemoveButtons();
    });

    function updateRemoveButtons() {
        if ($('#itemsBody tr').length > 1) {
            $('.remove-row').prop('disabled', false);
        } else {
            $('.remove-row').prop('disabled', true);
        }
    }
</script>
@endsection
