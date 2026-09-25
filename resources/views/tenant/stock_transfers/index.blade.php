@extends('layouts.app')

@section('title', 'Branch Stock Transfers — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Branch-to-Branch Stock Transfers</h3>
        <p class="text-muted m-0">Transfer inventory across organizational branches with transit tracking</p>
    </div>
    <a href="{{ route('tenant.stock-transfers.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Stock Transfer
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Transfer #</th>
                        <th>From Branch</th>
                        <th>To Branch</th>
                        <th>Transfer Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfers as $t)
                        <tr>
                            <td><code>{{ $t->transfer_number }}</code></td>
                            <td><strong class="text-danger">{{ $t->from_branch_name }}</strong></td>
                            <td><strong class="text-success">{{ $t->to_branch_name }}</strong></td>
                            <td>{{ $t->transfer_date }}</td>
                            <td>
                                <span class="badge bg-{{ $t->status == 'received' ? 'success' : ($t->status == 'in_transit' ? 'warning text-dark' : 'secondary') }}">
                                    {{ strtoupper(str_replace('_', ' ', $t->status)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.stock-transfers.show', $t->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye me-1"></i> View Transfer
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
