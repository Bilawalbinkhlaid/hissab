@extends('layouts.app')

@section('title', 'Sales Returns — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Sales Returns</h3>
        <p class="text-muted m-0">Process customer product returns, restock inventory, and adjust party ledgers</p>
    </div>
    <a href="{{ route('tenant.sale-returns.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Sales Return
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Return #</th>
                        <th>Customer</th>
                        <th>Return Date</th>
                        <th>Net Return Amount</th>
                        <th>Refunded Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returns as $r)
                        <tr>
                            <td><code>{{ $r->return_no }}</code></td>
                            <td><strong>{{ $r->customer_name }}</strong></td>
                            <td>{{ $r->return_date }}</td>
                            <td class="fw-bold text-danger">PKR {{ number_format($r->net_amount, 2) }}</td>
                            <td class="fw-bold text-success">PKR {{ number_format($r->refunded_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $r->status == 'posted' ? 'success' : 'secondary' }}">
                                    {{ strtoupper($r->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.sale-returns.show', $r->id) }}">
                                                <i class="fa-solid fa-eye me-2 text-primary"></i> View Details
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('tenant.receipt.pdf', ['type' => 'sale_return', 'id' => $r->id, 'download' => 1]) }}" class="dropdown-item py-2 text-danger" target="_blank">
                                                <i class="fa-solid fa-file-pdf me-2"></i> Download PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 text-success" onclick="openWhatsAppModal('sale_return', {{ $r->id }})">
                                                <i class="fa-brands fa-whatsapp me-2"></i> Send on WhatsApp
                                            </button>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.sale-returns.edit', $r->id) }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Return
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.sale-returns.destroy', $r->id) }}" method="POST" class="delete-form" data-confirm="Are you sure you want to delete sales return {{ $r->return_no }}? Stock, account balance, and customer ledger entries will be reversed.">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete Return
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
