@extends('layouts.app')

@section('title', 'Sales Invoices — Hissab')

@section('content')
<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark m-0">Sales Invoices</h3>
        <p class="text-muted small m-0">Manage customer sales invoices, POS transactions, and payment statuses</p>
    </div>
    <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Sales Invoice
    </a>
</div>

<!-- Card container with Filter Bar -->
<div class="card h-100 border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-bottom-0">
        <form method="GET" action="{{ route('tenant.sales.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <select name="customer_id" class="form-select form-select-sm bg-light" onchange="this.form.submit()">
                    <option value="">All Customers</option>
                    @foreach($customers ?? [] as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <select name="status" class="form-select form-select-sm bg-light" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="due" {{ request('status') == 'due' ? 'selected' : '' }}>Due</option>
                    <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>Partial</option>
                </select>
            </div>
            <div class="col-12 col-md-5 ms-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Search by invoice no, customer..." value="{{ request('search') }}">
                </div>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Invoice No.</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Total Amount</th>
                        <th>Paid Amount</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $s)
                        <tr>
                            <td class="fw-bold text-muted small">{{ $loop->iteration }}</td>
                            <td><a href="{{ route('tenant.sales.show', $s->id) }}" class="fw-bold text-teal text-decoration-none">{{ $s->invoice_no }}</a></td>
                            <td class="text-muted small">{{ date('d M Y', strtotime($s->sale_date)) }}</td>
                            <td>
                                <strong class="text-dark small">{{ $s->customer_name }}</strong>
                            </td>
                            <td class="fw-bold text-dark small">PKR {{ number_format($s->net_amount, 0) }}</td>
                            <td class="fw-semibold text-dark small">PKR {{ number_format($s->paid_amount, 0) }}</td>
                            <td class="fw-semibold text-dark small">PKR {{ number_format($s->due_amount, 0) }}</td>
                            <td>
                                @if(strtolower($s->payment_status) == 'paid')
                                    <span class="badge badge-paid">Paid</span>
                                @elseif(strtolower($s->payment_status) == 'partial')
                                    <span class="badge badge-partial">Partial</span>
                                @else
                                    <span class="badge badge-due">Due</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a href="{{ route('tenant.sales.show', $s->id) }}" class="dropdown-item py-2">
                                                <i class="fa-solid fa-eye me-2 text-primary"></i> View / Print
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('tenant.receipt.pdf', ['type' => 'sale', 'id' => $s->id, 'download' => 1]) }}" class="dropdown-item py-2 text-danger" target="_blank">
                                                <i class="fa-solid fa-file-pdf me-2"></i> Download PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 text-success" onclick="openWhatsAppModal('sale', {{ $s->id }})">
                                                <i class="fa-brands fa-whatsapp me-2"></i> Send on WhatsApp
                                            </button>
                                        </li>
                                        <li>
                                            <a href="{{ route('tenant.sales.edit', $s->id) }}" class="dropdown-item py-2">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Invoice
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.sales.destroy', $s->id) }}" method="POST" class="delete-form d-inline" data-confirm="Are you sure you want to delete sale invoice {{ $s->invoice_no }}? All associated balances will be reversed.">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
