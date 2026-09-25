@extends('layouts.app')

@section('title', 'Vendors Directory — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Vendors Directory</h3>
        <p class="text-muted m-0">Manage suppliers, vendors, and purchasing account balances</p>
    </div>
    <a href="{{ route('tenant.vendors.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> Register Vendor
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Vendor / Company Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Opening Balance</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vendors as $v)
                        <tr>
                            <td><code>{{ $v->vendor_code }}</code></td>
                            <td><strong>{{ $v->name }}</strong></td>
                            <td>{{ $v->contact_person ?? '-' }}</td>
                            <td>{{ $v->phone }}</td>
                            <td>{{ $v->city ?? '-' }}</td>
                            <td>PKR {{ number_format($v->opening_balance, 2) }} ({{ strtoupper($v->opening_balance_type) }})</td>
                            <td>
                                <span class="badge bg-{{ $v->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($v->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.vendors.show', $v->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-book me-1"></i> Ledger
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
