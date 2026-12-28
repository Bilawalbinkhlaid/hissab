@extends('layouts.app')

@section('title', 'Customers Directory — Hissab')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Customers Directory</h3>
        <p class="text-muted m-0">Manage retail, wholesale, and corporate client profiles and balances</p>
    </div>
    <a href="{{ route('tenant.customers.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-user-plus me-1"></i> Register Customer
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>City</th>
                        <th>Opening Balance</th>
                        <th>Credit Limit</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $c)
                        <tr>
                            <td><code>{{ $c->customer_code }}</code></td>
                            <td>
                                <strong>{{ $c->name }}</strong>
                                @if($c->contact_person)
                                    <div class="small text-muted">Attn: {{ $c->contact_person }}</div>
                                @endif
                            </td>
                            <td>{{ $c->phone }}</td>
                            <td><span class="badge bg-info text-dark">{{ strtoupper($c->customer_type) }}</span></td>
                            <td>{{ $c->city ?? '-' }}</td>
                            <td>PKR {{ number_format($c->opening_balance, 2) }} ({{ strtoupper($c->opening_balance_type) }})</td>
                            <td>PKR {{ number_format($c->credit_limit, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $c->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.customers.show', $c->id) }}">
                                                <i class="fa-solid fa-book me-2 text-primary"></i> Ledger Statement
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editCustModal{{ $c->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Customer
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.customers.destroy', $c->id) }}" method="POST" class="delete-form d-inline" data-confirm="Are you sure you want to delete customer profile {{ $c->name }}?">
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

                        <!-- Edit Customer Modal -->
                        <div class="modal fade" id="editCustModal{{ $c->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form action="{{ route('tenant.customers.update', $c->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Customer — {{ $c->name }} ({{ $c->customer_code }})</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Customer Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" value="{{ $c->name }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Phone <span class="text-danger">*</span></label>
                                                    <input type="text" name="phone" class="form-control" value="{{ $c->phone }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Contact Person</label>
                                                    <input type="text" name="contact_person" class="form-control" value="{{ $c->contact_person }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Alt Phone / WhatsApp</label>
                                                    <input type="text" name="alt_phone" class="form-control" value="{{ $c->alt_phone }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" name="email" class="form-control" value="{{ $c->email }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">City</label>
                                                    <input type="text" name="city" class="form-control" value="{{ $c->city }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Customer Type</label>
                                                    <select name="customer_type" class="form-select">
                                                        <option value="retail" {{ $c->customer_type == 'retail' ? 'selected' : '' }}>Retail</option>
                                                        <option value="wholesale" {{ $c->customer_type == 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                                                        <option value="corporate" {{ $c->customer_type == 'corporate' ? 'selected' : '' }}>Corporate</option>
                                                        <option value="other" {{ $c->customer_type == 'other' ? 'selected' : '' }}>Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Credit Limit (PKR)</label>
                                                    <input type="number" step="0.01" name="credit_limit" class="form-control" value="{{ $c->credit_limit }}">
                                                 </div>
                                                 <div class="col-md-6">
                                                    <label class="form-label">Do you want to add monthly service charges for it?</label>
                                                    <select name="has_monthly_service_charges" class="form-select" onchange="document.getElementById('editServiceChargeBox{{ $c->id }}').style.display = this.value == '1' ? 'block' : 'none';">
                                                        <option value="0" {{ empty($c->has_monthly_service_charges) ? 'selected' : '' }}>No</option>
                                                        <option value="1" {{ !empty($c->has_monthly_service_charges) ? 'selected' : '' }}>Yes</option>
                                                    </select>
                                                 </div>
                                                 <div class="col-md-6" id="editServiceChargeBox{{ $c->id }}" style="display: {{ !empty($c->has_monthly_service_charges) ? 'block' : 'none' }};">
                                                    <label class="form-label">Monthly Service Charges (PKR)</label>
                                                    <input type="number" step="0.01" min="0" name="monthly_service_charges" class="form-control" value="{{ $c->monthly_service_charges ?? 0 }}" placeholder="e.g. 5000">
                                                 </div>
                                                 <div class="col-md-6">
                                                     <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                                                     <div class="input-group">
                                                         <span class="input-group-text">PKR</span>
                                                         <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ $c->opening_balance ?? 0.00 }}">
                                                     </div>
                                                 </div>
                                                 <div class="col-md-6">
                                                     <label class="form-label font-weight-bold">Opening Balance Type</label>
                                                     <select name="opening_balance_type" class="form-select">
                                                         <option value="debit" {{ ($c->opening_balance_type ?? 'debit') == 'debit' ? 'selected' : '' }}>Debit (Receivable / Customer owes you)</option>
                                                         <option value="credit" {{ ($c->opening_balance_type ?? 'debit') == 'credit' ? 'selected' : '' }}>Credit (Advance / You owe customer)</option>
                                                     </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" {{ $c->status == 'active' ? 'selected' : '' }}>Active</option>
                                                        <option value="inactive" {{ $c->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">CNIC / Tax NTN</label>
                                                    <input type="text" name="cnic_tax_no" class="form-control" value="{{ $c->cnic_tax_no }}">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Address</label>
                                                    <input type="text" name="address" class="form-control" value="{{ $c->address }}">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Notes</label>
                                                    <input type="text" name="notes" class="form-control" value="{{ $c->notes }}">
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
