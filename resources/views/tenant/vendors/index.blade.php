@extends('layouts.app')

@section('title', 'Vendors Directory — Hissab')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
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
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.vendors.show', $v->id) }}">
                                                <i class="fa-solid fa-book me-2 text-primary"></i> Ledger Statement
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editVendModal{{ $v->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Vendor
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.vendors.destroy', $v->id) }}" method="POST" class="delete-form" data-confirm="Are you sure you want to delete vendor profile {{ $v->name }}?">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete Vendor
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Vendor Modal -->
                        <div class="modal fade" id="editVendModal{{ $v->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form action="{{ route('tenant.vendors.update', $v->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Vendor — {{ $v->name }} ({{ $v->vendor_code }})</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Vendor Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" value="{{ $v->name }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Phone <span class="text-danger">*</span></label>
                                                    <input type="text" name="phone" class="form-control" value="{{ $v->phone }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Contact Person</label>
                                                    <input type="text" name="contact_person" class="form-control" value="{{ $v->contact_person }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Alt Phone / WhatsApp</label>
                                                    <input type="text" name="alt_phone" class="form-control" value="{{ $v->alt_phone }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" name="email" class="form-control" value="{{ $v->email }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">City</label>
                                                    <input type="text" name="city" class="form-control" value="{{ $v->city }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Tax NTN / STRN</label>
                                                    <input type="text" name="tax_no" class="form-control" value="{{ $v->tax_no }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Credit Limit (PKR)</label>
                                                    <input type="number" step="0.01" name="credit_limit" class="form-control" value="{{ $v->credit_limit }}">
                                                 </div>
                                                 <div class="col-md-6">
                                                     <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                                                     <div class="input-group">
                                                         <span class="input-group-text">PKR</span>
                                                         <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ $v->opening_balance ?? 0.00 }}">
                                                     </div>
                                                 </div>
                                                 <div class="col-md-6">
                                                     <label class="form-label font-weight-bold">Opening Balance Type</label>
                                                     <select name="opening_balance_type" class="form-select">
                                                         <option value="credit" {{ ($v->opening_balance_type ?? 'credit') == 'credit' ? 'selected' : '' }}>Credit (Payable / You owe vendor)</option>
                                                         <option value="debit" {{ ($v->opening_balance_type ?? 'credit') == 'debit' ? 'selected' : '' }}>Debit (Advance / Vendor owes you)</option>
                                                     </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" {{ $v->status == 'active' ? 'selected' : '' }}>Active</option>
                                                        <option value="inactive" {{ $v->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Address</label>
                                                    <input type="text" name="address" class="form-control" value="{{ $v->address }}">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Notes</label>
                                                    <input type="text" name="notes" class="form-control" value="{{ $v->notes }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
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
@endsection
