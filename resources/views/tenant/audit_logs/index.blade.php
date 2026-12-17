@extends('layouts.app')

@section('title', 'System Audit Trail — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold m-0 text-dark">
            <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i> System Audit Trail
        </h3>
        <p class="text-muted small m-0">Traceable audit logs for all administrative, financial, and inventory transactions</p>
    </div>
    <div>
        <span class="badge bg-light text-dark border px-3 py-2 fs-6">
            <i class="fa-solid fa-list-check me-1 text-primary"></i> {{ number_format($logs->total()) }} Recorded Events
        </span>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.audit-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">User</label>
                <select name="user_id" class="form-select form-select-sm select2">
                    <option value="">All Users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $userIdFilter == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">Module</label>
                <select name="module" class="form-select form-select-sm select2">
                    <option value="">All Modules</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ ($moduleFilter ?? '') == $mod ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $mod)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">Action Type</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">All Actions</option>
                    <option value="create" {{ $actionFilter == 'create' ? 'selected' : '' }}>Create</option>
                    <option value="update" {{ $actionFilter == 'update' ? 'selected' : '' }}>Update</option>
                    <option value="delete" {{ $actionFilter == 'delete' ? 'selected' : '' }}>Delete</option>
                    <option value="receive" {{ $actionFilter == 'receive' ? 'selected' : '' }}>Receive</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('tenant.audit-logs.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filters">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 140px;">Timestamp</th>
                        <th style="min-width: 150px;">User</th>
                        <th style="min-width: 100px;">Action</th>
                        <th style="min-width: 150px;">Target Module</th>
                        <th style="min-width: 90px;">Record ID</th>
                        <th style="min-width: 320px;">Payload Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $actionName = strtolower($log->action ?? '');
                            $badgeClasses = [
                                'create' => 'bg-success',
                                'update' => 'bg-warning text-dark',
                                'delete' => 'bg-danger',
                                'receive' => 'bg-info text-dark',
                            ];
                            $badgeClass = $badgeClasses[$actionName] ?? 'bg-secondary';

                            $moduleName = $log->module ?? $log->table_name ?? '-';
                            $formattedModule = ucwords(str_replace('_', ' ', $moduleName));

                            $summary = \App\Services\AuditPayloadService::summarizePayload($log->old_values, $log->new_values, $log->action);
                            $inspectData = \App\Services\AuditPayloadService::buildInspectionPayload($log);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ date('d M Y', strtotime($log->created_at)) }}</div>
                                <div class="text-muted small">{{ date('h:i:s A', strtotime($log->created_at)) }}</div>
                                @if(!empty($log->ip_address))
                                    <div class="text-muted extra-small" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-network-wired me-1"></i>{{ $log->ip_address }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center border" style="width: 32px; height: 32px; flex-shrink: 0;">
                                        <i class="fa-solid fa-user-shield small"></i>
                                    </div>
                                    <div>
                                        <strong class="text-dark">{{ $log->user_name ?: 'System Auto' }}</strong>
                                        @if($log->user_email)
                                            <div class="small text-muted">{{ $log->user_email }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }} px-2 py-1 text-uppercase">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-white text-dark border px-2 py-1 fw-semibold">
                                    <i class="fa-regular fa-folder me-1 text-primary"></i> {{ $formattedModule }}
                                </span>
                                <div class="font-monospace text-muted mt-1" style="font-size: 0.72rem;">
                                    <code>{{ $moduleName }}</code>
                                </div>
                            </td>
                            <td>
                                @if($log->record_id)
                                    <span class="badge bg-light text-dark border font-monospace">#{{ $log->record_id }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                @if($summary['has_payload'])
                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                                            <!-- Primary Identifiers (Name / Code / Voucher #) -->
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                @if(!empty($summary['primary_title']))
                                                    <span class="fw-bold text-dark fs-6">{{ $summary['primary_title'] }}</span>
                                                @endif

                                                @if(!empty($summary['primary_ref']))
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1">
                                                        <i class="fa-solid fa-hashtag me-1 opacity-75"></i>{{ $summary['primary_ref'] }}
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- Metric Chips (Amounts, Items, Bank Info, etc.) -->
                                            @if(!empty($summary['chips']))
                                                <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                    @foreach(array_slice($summary['chips'], 0, 3) as $chip)
                                                        <span class="badge {{ $chip['class'] }} px-2 py-1" title="{{ $chip['title'] }}">
                                                            <i class="{{ $chip['icon'] }} me-1 opacity-75"></i>{{ $chip['text'] }}
                                                        </span>
                                                    @endforeach
                                                    @if(count($summary['chips']) > 3)
                                                        <span class="badge bg-light text-muted border px-2 py-1" title="More attributes available in details">
                                                            +{{ count($summary['chips']) - 3 }} more
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            <!-- Specific Field Changes (For Updates) -->
                                            @if(!empty($summary['changes']))
                                                <div class="d-flex flex-column gap-1 mt-1">
                                                    @foreach(array_slice($summary['changes'], 0, 2) as $change)
                                                        <div class="small text-truncate" style="max-width: 380px;">
                                                            <span class="text-muted fw-semibold">{{ $change['label'] }}:</span>
                                                            <del class="text-danger small">{{ $change['old'] }}</del>
                                                            <i class="fa-solid fa-arrow-right-long text-muted mx-1" style="font-size: 0.72rem;"></i>
                                                            <strong class="text-success small">{{ $change['new'] }}</strong>
                                                        </div>
                                                    @endforeach
                                                    @if(count($summary['changes']) > 2)
                                                        <span class="text-muted extra-small" style="font-size: 0.72rem;">
                                                            +{{ count($summary['changes']) - 2 }} more modified fields
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Details / Inspection Button -->
                                        <div class="flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 rounded shadow-sm d-flex align-items-center gap-1"
                                                    title="Inspect Full Formatted Changes & Payload"
                                                    onclick='openAuditDetailsModal(@json($inspectData))'>
                                                <i class="fa-solid fa-magnifying-glass"></i>
                                                <span class="small fw-semibold">Details</span>
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted small fst-italic">
                                        <i class="fa-solid fa-minus me-1"></i> No payload recorded
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fa-solid fa-clock-rotate-left fa-3x mb-3 text-secondary opacity-50"></i>
                                <h6 class="fw-bold">No Audit Logs Found</h6>
                                <p class="small text-muted mb-0">No activity recorded matching your current filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted small">
                Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} events
            </div>
            <div>
                {{ $logs->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Inspect Payload Modal -->
<div class="modal fade" id="auditInspectModal" tabindex="-1" aria-labelledby="auditInspectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light py-3 border-bottom d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="auditInspectModalLabel">
                            Audit Event Inspection <span id="modalLogId" class="badge bg-secondary ms-1 small"></span>
                        </h5>
                        <small class="text-muted" id="modalTimestamp">-</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="modalActionBadge" class="badge bg-primary text-uppercase px-3 py-2">-</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-4">
                <!-- Metadata Summary Grid -->
                <div class="row g-2 mb-4 bg-light rounded-3 p-3 border">
                    <div class="col-sm-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">PERFORMED BY</small>
                        <strong id="modalUser" class="text-dark small">-</strong>
                        <div id="modalEmail" class="text-muted extra-small" style="font-size: 0.72rem;"></div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">TARGET MODULE</small>
                        <strong id="modalModule" class="text-dark small">-</strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">RECORD ID</small>
                        <strong id="modalRecordId" class="text-dark small font-monospace">-</strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">IP & NETWORK</small>
                        <code id="modalIp" class="small">-</code>
                    </div>
                    <div class="col-12 border-top pt-2 mt-2">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">CLIENT USER AGENT</small>
                        <small id="modalAgent" class="text-muted text-break" style="font-size: 0.75rem;">-</small>
                    </div>
                </div>

                <!-- Nav Tabs for Formatted View vs Raw JSON -->
                <ul class="nav nav-tabs nav-tabs-bordered mb-3" id="auditModalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold text-dark d-flex align-items-center gap-2" id="tab-formatted-tab" data-bs-toggle="tab" data-bs-target="#tab-formatted" type="button" role="tab">
                            <i class="fa-solid fa-table-list text-primary"></i> Formatted Attributes & Changes
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold text-secondary d-flex align-items-center gap-2" id="tab-json-tab" data-bs-toggle="tab" data-bs-target="#tab-json" type="button" role="tab">
                            <i class="fa-solid fa-code text-secondary"></i> Raw JSON Payload
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="auditModalTabsContent">
                    <!-- Tab 1: Formatted Changes Table -->
                    <div class="tab-pane fade show active" id="tab-formatted" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0" id="comparisonTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 25%;">Attribute / Field</th>
                                        <th style="width: 30%;">Previous Value (Before)</th>
                                        <th style="width: 30%;">Current / New Value (After)</th>
                                        <th style="width: 15%;" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="comparisonTableBody">
                                    <!-- Populated via JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 2: Raw JSON -->
                    <div class="tab-pane fade" id="tab-json" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">Complete technical audit payload:</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnCopyAuditJson" style="font-size: 0.75rem;">
                                <i class="fa-regular fa-copy me-1"></i> <span id="copyJsonText">Copy JSON</span>
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6" id="wrapperOldJson">
                                <label class="small fw-bold text-danger mb-1">
                                    <i class="fa-solid fa-minus-circle me-1"></i> Old Values (JSON)
                                </label>
                                <pre id="rawOldJson" class="bg-light p-3 rounded border font-monospace small" style="max-height: 250px; overflow-y: auto; font-size: 0.75rem;"></pre>
                            </div>
                            <div class="col-md-6" id="wrapperNewJson">
                                <label class="small fw-bold text-success mb-1">
                                    <i class="fa-solid fa-plus-circle me-1"></i> New Values (JSON)
                                </label>
                                <pre id="rawNewJson" class="bg-light p-3 rounded border font-monospace small" style="max-height: 250px; overflow-y: auto; font-size: 0.75rem;"></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let activeInspectionJson = null;

    function escapeHtml(text) {
        if (!text) return '-';
        return $('<div>').text(text).html();
    }

    function openAuditDetailsModal(data) {
        activeInspectionJson = data;

        $('#modalLogId').text('#' + data.id);
        $('#modalTimestamp').text(data.timestamp);
        $('#modalActionBadge')
            .attr('class', 'badge px-3 py-2 text-uppercase ' + (data.action_badge_class || 'bg-primary'))
            .text(data.action);

        $('#modalUser').text(data.user);
        $('#modalEmail').text(data.email ? data.email : '');
        $('#modalModule').html(data.module + ' <code class="small text-muted ms-1">(' + data.raw_module + ')</code>');
        $('#modalRecordId').text(data.record_id);
        $('#modalIp').text(data.ip);
        $('#modalAgent').text(data.agent);

        // Populate Formatted Comparison Table
        let tbody = $('#comparisonTableBody');
        tbody.empty();

        if (data.comparison_rows && data.comparison_rows.length > 0) {
            data.comparison_rows.forEach(function(row) {
                let statusBadge = '';
                let oldClass = '';
                let newClass = '';

                if (row.status === 'added') {
                    statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fa-solid fa-plus me-1"></i>Added</span>';
                    newClass = 'fw-bold text-success';
                } else if (row.status === 'modified') {
                    statusBadge = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="fa-solid fa-pen me-1"></i>Modified</span>';
                    oldClass = 'text-decoration-line-through text-danger opacity-75';
                    newClass = 'fw-bold text-success';
                } else if (row.status === 'removed') {
                    statusBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fa-solid fa-minus me-1"></i>Removed</span>';
                    oldClass = 'text-decoration-line-through text-danger';
                } else {
                    statusBadge = '<span class="badge bg-light text-muted border px-2 py-1">Unchanged</span>';
                }

                let tr = `
                    <tr>
                        <td>
                            <strong class="text-dark">${escapeHtml(row.label)}</strong>
                            <div class="text-muted extra-small font-monospace" style="font-size: 0.72rem;">${escapeHtml(row.key)}</div>
                        </td>
                        <td class="${oldClass}">
                            ${row.old_formatted ? escapeHtml(row.old_formatted) : '<span class="text-muted fst-italic">—</span>'}
                        </td>
                        <td class="${newClass}">
                            ${row.new_formatted ? escapeHtml(row.new_formatted) : '<span class="text-muted fst-italic">—</span>'}
                        </td>
                        <td class="text-center">
                            ${statusBadge}
                        </td>
                    </tr>
                `;
                tbody.append(tr);
            });
        } else {
            tbody.html('<tr><td colspan="4" class="text-center text-muted py-4"><i class="fa-solid fa-info-circle me-1"></i> No detailed payload attributes recorded for this event.</td></tr>');
        }

        // Populate Raw JSON
        if (data.old_raw && Object.keys(data.old_raw).length > 0) {
            $('#rawOldJson').text(JSON.stringify(data.old_raw, null, 2));
            $('#wrapperOldJson').removeClass('d-none');
            $('#wrapperNewJson').removeClass('col-12').addClass('col-md-6');
        } else {
            $('#wrapperOldJson').addClass('d-none');
            $('#wrapperNewJson').removeClass('col-md-6').addClass('col-12');
        }

        if (data.new_raw && Object.keys(data.new_raw).length > 0) {
            $('#rawNewJson').text(JSON.stringify(data.new_raw, null, 2));
            $('#wrapperNewJson').removeClass('d-none');
        } else {
            $('#rawNewJson').text('null');
        }

        // Switch back to Formatted tab by default
        let firstTab = new bootstrap.Tab(document.getElementById('tab-formatted-tab'));
        firstTab.show();

        // Show Modal
        let modalEl = document.getElementById('auditInspectModal');
        if (modalEl) {
            let modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    }

    $(document).ready(function() {
        $('#btnCopyAuditJson').on('click', function() {
            if (!activeInspectionJson) return;

            let payloadObj = {
                id: activeInspectionJson.id,
                action: activeInspectionJson.action,
                module: activeInspectionJson.module,
                record_id: activeInspectionJson.record_id,
                timestamp: activeInspectionJson.timestamp,
                old_values: activeInspectionJson.old_raw,
                new_values: activeInspectionJson.new_raw
            };

            let jsonStr = JSON.stringify(payloadObj, null, 2);

            if (navigator.clipboard) {
                navigator.clipboard.writeText(jsonStr).then(function() {
                    $('#copyJsonText').text('Copied!');
                    setTimeout(function() { $('#copyJsonText').text('Copy JSON'); }, 2000);
                });
            } else {
                let tempInput = $('<textarea>');
                $('body').append(tempInput);
                tempInput.val(jsonStr).select();
                document.execCommand('copy');
                tempInput.remove();
                $('#copyJsonText').text('Copied!');
                setTimeout(function() { $('#copyJsonText').text('Copy JSON'); }, 2000);
            }
        });
    });
</script>
@endsection
