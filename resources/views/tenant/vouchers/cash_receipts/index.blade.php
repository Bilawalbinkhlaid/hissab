@extends('layouts.app')

@section('title', 'Cash Receipts — Hissab')

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Cash Receipts (CRV)</h3>
        <p class="text-muted small m-0">Record cash received from customers or other sources</p>
    </div>
    <a href="{{ route('tenant.cash-receipts.create') }}" class="btn btn-success font-weight-bold">
        <i class="fa-solid fa-plus-circle me-1"></i> New Cash Receipt
    </a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Receipt #</th>
                        <th>Cash Account</th>
                        <th>Received From (Party)</th>
                        <th>General Notes</th>
                        <th class="text-end">Total Amount (PKR)</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($receipts as $r)
                        <tr>
                            <td>{{ date('d M Y', strtotime($r->receipt_date)) }}</td>
                            <td><span class="badge bg-light text-dark border fw-bold">{{ $r->receipt_no }}</span></td>
                            <td><span class="badge bg-success">{{ $r->account_name }}</span></td>
                            <td class="fw-bold text-dark">
                                @if(count($r->items) > 1)
                                    <span class="badge bg-primary me-1"><i class="fa-solid fa-layer-group me-1"></i>{{ count($r->items) }} Items</span>
                                @endif
                                {{ $r->party_name }}
                            </td>
                            <td>{{ $r->notes ?: 'N/A' }}</td>
                            <td class="text-end fw-bold text-success">PKR {{ number_format($r->amount, 2) }}</td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#printCRVModal{{ $r->id }}">
                                                <i class="fa-solid fa-print me-2 text-primary"></i> View / Print
                                            </button>
                                        </li>
                                        <li>
                                            <a href="{{ route('tenant.receipt.pdf', ['type' => 'cash_receipt', 'id' => $r->id, 'download' => 1]) }}" class="dropdown-item py-2 text-danger" target="_blank">
                                                <i class="fa-solid fa-file-pdf me-2"></i> Download PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2 text-success" onclick="openWhatsAppModal('cash_receipt', {{ $r->id }})">
                                                <i class="fa-brands fa-whatsapp me-2"></i> Send on WhatsApp
                                            </button>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.cash-receipts.edit', $r->id) }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Voucher
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.cash-receipts.destroy', $r->id) }}" method="POST" class="delete-form d-inline" data-confirm="Are you sure you want to delete cash receipt {{ $r->receipt_no }}? Account balance and party ledgers will be reversed.">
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

<!-- Modals Container -->
@foreach($receipts as $r)
    <!-- Print CRV Modal -->
    <div class="modal fade" id="printCRVModal{{ $r->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-print me-2 text-primary"></i>Cash Receipt Voucher — {{ $r->receipt_no }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="printAreaCRV{{ $r->id }}">
                    <div class="border p-4 bg-white rounded shadow-sm">
                        <!-- Branded Header -->
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="height: 60px; width: auto; object-fit: contain;">
                                <div>
                                    <h4 class="fw-bold m-0 text-dark">{{ $tenant->name ?? 'Hissab Business' }}</h4>
                                    <div class="text-muted extra-small" style="font-size: 0.75rem;">{{ $tenant->address ?? 'Main Branch Address' }}</div>
                                    <div class="text-muted extra-small" style="font-size: 0.75rem;">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="text-end">
                                <h4 class="fw-bold m-0 text-success">CASH RECEIPT VOUCHER</h4>
                                <div class="text-dark fw-bold small">Voucher No: {{ $r->receipt_no }}</div>
                                <div class="text-muted small">Date: {{ date('d M, Y', strtotime($r->receipt_date)) }}</div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <strong>Deposit Cash Account:</strong> {{ $r->account_name }}
                            </div>
                            <div class="col-6 text-end">
                                <strong>Voucher Remarks:</strong> {{ $r->notes ?: 'N/A' }}
                            </div>
                        </div>

                        <table class="table table-bordered mb-4 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;" class="text-center">#</th>
                                    <th>Received From (Party)</th>
                                    <th>Particulars / Notes</th>
                                    <th class="text-end" style="width: 180px;">Amount (PKR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($r->items) > 0)
                                    @foreach($r->items as $idx => $item)
                                        <tr>
                                            <td class="text-center">{{ $idx + 1 }}</td>
                                            <td>
                                                <strong>{{ $item->party_name }}</strong>
                                                <span class="badge bg-light text-dark border ms-1 text-uppercase">{{ $item->party_type }}</span>
                                            </td>
                                            <td>{{ $item->notes ?: 'N/A' }}</td>
                                            <td class="text-end fw-bold text-success">PKR {{ number_format($item->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td class="text-center">1</td>
                                        <td>
                                            <strong>{{ $r->party_name }}</strong>
                                            <span class="badge bg-light text-dark border ms-1 text-uppercase">{{ $r->party_type }}</span>
                                        </td>
                                        <td>{{ $r->notes ?: 'N/A' }}</td>
                                        <td class="text-end fw-bold text-success">PKR {{ number_format($r->amount, 2) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="3" class="text-end fw-bold fs-6">Total Amount Received:</th>
                                    <th class="text-end fw-bold fs-5 text-success">PKR {{ number_format($r->amount, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="row pt-4 mt-4 border-top text-center">
                            <div class="col-4">
                                <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
                            </div>
                            <div class="col-4">
                                <div class="border-top border-dark pt-1 small fw-bold">Receiver Signature</div>
                            </div>
                            <div class="col-4">
                                <div class="border-top border-dark pt-1 small fw-bold">Authorized Signature</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="{{ route('tenant.receipt.pdf', ['type' => 'cash_receipt', 'id' => $r->id, 'download' => 1]) }}" class="btn btn-danger fw-bold" target="_blank">
                        <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                    </a>
                    <button type="button" class="btn btn-success fw-bold" onclick="openWhatsAppModal('cash_receipt', {{ $r->id }})">
                        <i class="fa-brands fa-whatsapp fa-lg me-1"></i> Send on WhatsApp
                    </button>
                    <button type="button" class="btn btn-primary" onclick="printVoucher('printAreaCRV{{ $r->id }}')">
                        <i class="fa-solid fa-print me-1"></i> Print Voucher
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection

@section('scripts')
<script>
    function printVoucher(elementId) {
        let printContents = document.getElementById(elementId).innerHTML;
        let printWindow = window.open('', '_blank', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Print Voucher</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
        printWindow.document.write('<style>body { padding: 30px; font-family: sans-serif; } img { max-height: 60px; width: auto; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        setTimeout(function() {
            printWindow.print();
            printWindow.close();
        }, 500);
    }

    @if(session('print_id'))
        $(document).ready(function() {
            var el = document.getElementById('printCRVModal{{ session('print_id') }}');
            if (el) {
                var modal = new bootstrap.Modal(el);
                modal.show();
            }
        });
    @endif
</script>
@endsection
