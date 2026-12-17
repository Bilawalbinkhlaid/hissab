@extends('layouts.app')

@section('title', 'Income Categories / Heads — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Income Categories (Heads)</h3>
        <p class="text-muted small m-0">Define income heads such as Service Fees, Rent Income, Commission, Scrap Sales</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createIncomeHeadModal">
        <i class="fa-solid fa-plus-circle me-1"></i> Add Income Head
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 30%;">Income Head Name</th>
                        <th style="width: 45%;">Description</th>
                        <th style="width: 10%;">Status</th>
                        <th style="width: 10%;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incomeHeads as $index => $head)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-bold text-dark">{{ $head->name }}</td>
                            <td>{{ $head->description ?: 'N/A' }}</td>
                            <td>
                                <span class="badge {{ $head->status == 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ ucfirst($head->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <button type="button" class="dropdown-item py-2 edit-head-btn"
                                                    data-id="{{ $head->id }}"
                                                    data-name="{{ $head->name }}"
                                                    data-description="{{ $head->description }}"
                                                    data-status="{{ $head->status }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editIncomeHeadModal">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Income Head
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.income-heads.destroy', $head->id) }}" method="POST" class="delete-form" data-confirm="Are you sure you want to delete income head {{ $head->name }}?">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete Income Head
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

<!-- Create Modal -->
<div class="modal fade" id="createIncomeHeadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.income-heads.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add New Income Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Category / Head Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Service Charges, Consulting Fees, Scrap Sales" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Optional notes about this income head"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="action" value="save_and_close" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-check me-1"></i> Save & Close
                    </button>
                    <button type="submit" name="action" value="save_and_new" class="btn btn-primary fw-bold">
                        <i class="fa-solid fa-plus-circle me-1"></i> Save & New
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editIncomeHeadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Income Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Category / Head Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editDescription" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Status</label>
                        <select name="status" id="editStatus" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Income Head</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $('.edit-head-btn').click(function() {
        let id = $(this).data('id');
        let name = $(this).data('name');
        let description = $(this).data('description');
        let status = $(this).data('status');

        $('#editName').val(name);
        $('#editDescription').val(description);
        $('#editStatus').val(status);
        $('#editForm').attr('action', '{{ url("/app/income-heads") }}/' + id);
    });
</script>
@endsection
