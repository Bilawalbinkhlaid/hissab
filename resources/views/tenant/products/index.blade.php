@extends('layouts.app')

@section('title', 'Product Catalog — Hissab')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Product Catalog</h3>
        <p class="text-muted m-0">Manage inventory items, SKUs, pricing, categories and stock levels</p>
    </div>
    <a href="{{ route('tenant.products.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> Register New Product
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>SKU / Barcode</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Unit Purchase Price</th>
                        <th>Unit Retail Sale Price</th>
                        <th>Current Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $p)
                        <tr>
                            <td>
                                <code>{{ $p->sku }}</code>
                                @if($p->barcode)
                                    <div class="small text-muted"><i class="fa-solid fa-barcode"></i> {{ $p->barcode }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $p->name }}</strong>
                                <div class="small text-muted">{{ number_format($p->unit_qty ?? 1, 3) }} pcs / {{ $p->unit_short_name }}</div>
                            </td>
                            <td>{{ $p->category_name ?? '-' }}</td>
                            <td>{{ $p->brand_name ?? '-' }}</td>
                            <td>PKR {{ number_format($p->purchase_price, 2) }}</td>
                            <td class="fw-bold text-success">PKR {{ number_format($p->sale_price, 2) }}</td>
                            <td>
                                @php
                                    $uQty = ($p->unit_qty && $p->unit_qty > 0) ? (float)$p->unit_qty : 1.0;
                                    $stockPacks = (float)$p->current_stock / $uQty;
                                @endphp
                                <span class="badge bg-{{ $stockPacks <= $p->reorder_level ? 'danger' : 'success' }} fs-6">
                                    {{ number_format($stockPacks, 2) }} {{ $p->unit_short_name }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $p->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown action-dropdown d-inline-block">
                                    <button class="btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('tenant.products.show', $p->id) }}">
                                                <i class="fa-solid fa-eye me-2 text-primary"></i> Details & Ledger
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editProdModal{{ $p->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Product
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.products.destroy', $p->id) }}" method="POST" class="delete-form d-inline" data-confirm="Are you sure you want to delete product {{ $p->name }}?">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete Product
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Product Modal -->
                        <div class="modal fade" id="editProdModal{{ $p->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form action="{{ route('tenant.products.update', $p->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header bg-primary text-white">
                                            <h5 class="modal-title fw-bold">Edit Product — {{ $p->name }} (SKU: {{ $p->sku }})</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Product Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" value="{{ $p->name }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label font-weight-bold">Product SKU <span class="text-danger">*</span></label>
                                                    <input type="text" name="sku" class="form-control" value="{{ $p->sku }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Category</label>
                                                    <div class="input-group">
                                                        <select name="category_id" class="form-select">
                                                            <option value="">No Category</option>
                                                            @foreach($categories as $cat)
                                                                <option value="{{ $cat->id }}" {{ $p->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddCategoryModal" title="Quick Add Category">
                                                            <i class="fa-solid fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Brand</label>
                                                    <div class="input-group">
                                                        <select name="brand_id" class="form-select">
                                                            <option value="">No Brand</option>
                                                            @foreach($brands as $brand)
                                                                <option value="{{ $brand->id }}" {{ $p->brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddBrandModal" title="Quick Add Brand">
                                                            <i class="fa-solid fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Measurement Unit <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <select name="unit_id" class="form-select" required>
                                                            @foreach($units as $u)
                                                                <option value="{{ $u->id }}" {{ $p->unit_id == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->short_name }})</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddUnitModal" title="Quick Add Unit">
                                                            <i class="fa-solid fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Unit Qty (Pcs/Pack) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.001" name="unit_qty" class="form-control" value="{{ $p->unit_qty ?? 1.000 }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Unit Purchase Price (PKR) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" name="purchase_price" class="form-control" value="{{ $p->purchase_price }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label font-weight-bold">Unit Retail Sale Price (PKR) <span class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" name="sale_price" class="form-control" value="{{ $p->sale_price }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    @php
                                                        $uQtyEdit = ($p->unit_qty && $p->unit_qty > 0) ? (float)$p->unit_qty : 1.0;
                                                        $openingStockPacksEdit = (float)$p->current_stock / $uQtyEdit;
                                                    @endphp
                                                    <label class="form-label font-weight-bold">Opening Stock (In {{ $p->unit_short_name ?: 'Packs' }})</label>
                                                    <input type="number" step="0.001" name="opening_stock" class="form-control" value="{{ number_format($openingStockPacksEdit, 3, '.', '') }}" min="0">
                                                    <div class="form-text text-muted" style="font-size: 0.75rem;">Updating opening stock recalculates branch current stock.</div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Barcode</label>
                                                    <input type="text" name="barcode" class="form-control" value="{{ $p->barcode }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Reorder Level</label>
                                                    <input type="number" step="0.001" name="reorder_level" class="form-control" value="{{ $p->reorder_level }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" {{ $p->status == 'active' ? 'selected' : '' }}>Active</option>
                                                        <option value="inactive" {{ $p->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary fw-bold">Save Changes</button>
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
