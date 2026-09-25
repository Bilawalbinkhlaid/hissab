@extends('layouts.app')

@section('title', 'System Audit Trail — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">System Audit Trail</h3>
        <p class="text-muted small m-0">Traceable audit logs for all administrative, inventory, and financial changes</p>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.audit-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">User</label>
                <select name="user_id" class="form-select form-select-sm select2">
                    <option value="">All Users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $userIdFilter == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Action Type</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">All Actions</option>
                    <option value="create" {{ $actionFilter == 'create' ? 'selected' : '' }}>Create</option>
                    <option value="update" {{ $actionFilter == 'update' ? 'selected' : '' }}>Update</option>
                    <option value="delete" {{ $actionFilter == 'delete' ? 'selected' : '' }}>Delete</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter Logs
                </button>
                <a href="{{ route('tenant.audit-logs.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Target Module / Table</th>
                        <th>Record ID</th>
                        <th>Payload Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td><small class="text-muted">{{ date('d M Y H:i:s', strtotime($log->created_at)) }}</small></td>
                            <td>
                                <strong>{{ $log->user_name ?: 'System' }}</strong>
                                @if($log->user_email)
                                    <div class="small text-muted">{{ $log->user_email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $log->action == 'create' ? 'bg-success' : ($log->action == 'update' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    {{ strtoupper($log->action) }}
                                </span>
                            </td>
                            <td><code>{{ $log->table_name }}</code></td>
                            <td><span class="badge bg-light text-dark border">#{{ $log->record_id }}</span></td>
                            <td>
                                <pre class="m-0 bg-light p-2 rounded small" style="max-width: 400px; max-height: 80px; overflow-y: auto;">{{ json_encode(json_decode($log->new_values), JSON_PRETTY_PRINT) }}</pre>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No audit logs found for the selected filter criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
