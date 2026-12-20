@extends('layouts.admin')
@section('title', 'Leave Management')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    @can('hr.create')
    <button type="button" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" data-toggle="modal" data-target="#leaveTypesModal" style="gap: 6px;">
        <i data-feather="settings" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Leave Types</span>
    </button>
    <button type="button" class="btn btn-primary d-inline-flex align-items-center text-nowrap" data-toggle="modal" data-target="#addLeaveModal" style="gap: 6px;">
        <i data-feather="plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>New Leave Request</span>
    </button>
    @endcan
</div>
@endsection

@section('content')
<!-- KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-md-4 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Pending Approval</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-warning" style="font-weight: 700;" id="kpiPending">{{ $pendingCount }}</h3>
                        <span class="badge badge-light-warning py-25 px-50 font-weight-bold">Awaiting Decision</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(255, 159, 67, 0.14); color: #ff9f43;">
                        <i data-feather="clock"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Approved Leaves</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;" id="kpiApproved">{{ $approvedCount }}</h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Synced to Attendance</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;">
                        <i data-feather="check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Rejected Requests</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-danger" style="font-weight: 700;" id="kpiRejected">{{ $rejectedCount }}</h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Declined</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;">
                        <i data-feather="x-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Employee</label>
                <select id="filter_employee_id" class="form-control select2">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Leave Requests Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="leavesTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Date Range</th>
                        <th class="text-center">Days</th>
                        <th>Reason / Note</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- New Leave Request Modal -->
<div class="modal fade" id="addLeaveModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="addLeaveForm" class="modal-content" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">New Leave Request</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" id="leaveEmployeeSelect" class="form-control" required>
                        <option value="">Select Employee</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Leave Type <span class="text-danger">*</span></label>
                    <select name="leave_type_id" id="leaveTypeSelect" class="form-control" required>
                        <option value="">Select Leave Type</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->is_paid ? 'Paid' : 'Unpaid' }})</option>
                        @endforeach
                    </select>
                </div>
                <div id="leaveBalanceBox" class="alert alert-info py-50 px-1 mb-1 d-none">
                    <div class="small font-weight-bold" id="leaveBalanceText"></div>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="leaveStartDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" id="leaveEndDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Reason</label>
                    <textarea name="reason" class="form-control" rows="2" placeholder="Leave reason..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label>Attachment (Optional — JPG/PNG/PDF)</label>
                    <input type="file" name="attachment" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="saveLeaveBtn" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<!-- Approve Leave Modal (Supports Partial-Day Approval) -->
<div class="modal fade" id="approveLeaveModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="approveLeaveForm" class="modal-content">
            @csrf
            <input type="hidden" id="approveLeaveId">
            <input type="hidden" id="approveOrigDays">
            <div class="modal-header">
                <h5 class="modal-title">Approve Leave Request</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-1 bg-light small">
                    <div>Employee: <strong id="approveEmpName"></strong></div>
                    <div>Leave Type: <strong id="approveLeaveType"></strong> &bull; Requested: <strong id="approveReqDaysLabel"></strong></div>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Approved Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="approveStartDate" class="form-control" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>Approved End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" id="approveEndDate" class="form-control" required>
                    </div>
                </div>
                <div class="alert alert-info py-50 px-1 mb-1 small font-weight-bold" id="approveDaysPreview"></div>
                <div class="form-group mb-0">
                    <label>Approval Note (Optional)</label>
                    <textarea name="admin_note" id="approveAdminNote" class="form-control" rows="2" placeholder="Optional approval remark..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="confirmApproveBtn" class="btn btn-success">Confirm Approve</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Leave Modal -->
<div class="modal fade" id="rejectLeaveModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="rejectLeaveForm" class="modal-content">
            @csrf
            <input type="hidden" id="rejectLeaveId">
            <div class="modal-header">
                <h5 class="modal-title">Reject Leave Request</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-1 bg-light small">
                    <div>Employee: <strong id="rejectEmpName"></strong></div>
                    <div>Leave Type: <strong id="rejectLeaveType"></strong> (<span id="rejectDaysLabel"></span>)</div>
                </div>
                <div class="form-group mb-0">
                    <label>Rejection Reason / Note</label>
                    <textarea name="admin_note" id="rejectAdminNote" class="form-control" rows="2" placeholder="Optional reason for rejecting..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="confirmRejectBtn" class="btn btn-danger">Confirm Reject</button>
            </div>
        </form>
    </div>
</div>

<!-- Leave Types Modal -->
<div class="modal fade" id="leaveTypesModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manage Leave Types</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="addLeaveTypeForm" class="row align-items-end mb-2">
                    @csrf
                    <input type="hidden" id="editLeaveTypeId" value="">
                    <div class="col-md-4 form-group mb-1">
                        <label class="small font-weight-bold">Type Name *</label>
                        <input type="text" name="name" id="ltName" class="form-control" placeholder="e.g. Maternity Leave" required>
                    </div>
                    <div class="col-md-3 form-group mb-1">
                        <label class="small font-weight-bold">Annual Quota (Days)</label>
                        <input type="number" name="annual_quota" id="ltQuota" class="form-control" min="0" placeholder="Optional">
                    </div>
                    <div class="col-md-2 form-group mb-1">
                        <label class="small font-weight-bold">Pay Type *</label>
                        <select name="is_paid" id="ltIsPaid" class="form-control" required>
                            <option value="1">Paid</option>
                            <option value="0">Unpaid</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-1 d-flex" style="gap: 6px;">
                        <button type="submit" id="ltSubmitBtn" class="btn btn-primary flex-fill">Add</button>
                        <button type="button" id="ltCancelEditBtn" class="btn btn-outline-secondary d-none">Cancel</button>
                    </div>
                </form>
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="text-center">Annual Quota</th>
                            <th class="text-center">Pay Type</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leaveTypes as $lt)
                        <tr>
                            <td><strong>{{ $lt->name }}</strong></td>
                            <td class="text-center">{{ $lt->annual_quota ?? 'Unlimited' }}</td>
                            <td class="text-center">
                                <span class="badge badge-light-{{ $lt->is_paid ? 'success' : 'danger' }}">{{ $lt->is_paid ? 'Paid' : 'Unpaid' }}</span>
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-xs btn-outline-primary editLeaveTypeBtn mr-25"
                                    data-id="{{ $lt->id }}"
                                    data-name="{{ e($lt->name) }}"
                                    data-quota="{{ $lt->annual_quota ?? '' }}"
                                    data-paid="{{ $lt->is_paid ? 1 : 0 }}">Edit</button>
                                <button type="button" class="btn btn-xs btn-outline-danger deleteLeaveTypeBtn" data-id="{{ $lt->id }}">Delete</button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var table = $('#leavesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 20,
        ajax: {
            url: "{{ route('admin.hr.leaves.index') }}",
            data: function(d) {
                d.branch_id = $('#filter_branch_id').val();
                d.employee_id = $('#filter_employee_id').val();
                d.status = $('#filter_status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'employee_info', orderable: false },
            { data: 'leave_type_badge', orderable: false },
            { data: 'date_range', orderable: false },
            { data: 'total_days', orderable: false, className: 'text-center' },
            { data: 'reason', orderable: false },
            { data: 'status_badge', orderable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiPending').text(json.summary.pending);
                $('#kpiApproved').text(json.summary.approved);
                $('#kpiRejected').text(json.summary.rejected);
            }
        }
    });

    $('#filter_branch_id, #filter_employee_id, #filter_status').on('change', function() { table.ajax.reload(); });
    $('#resetFilters').on('click', function() {
        $('#filter_status').val('');
        $('#filter_branch_id, #filter_employee_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    var cachedBalances = {};
    function renderLeaveBalanceHint() {
        var empId = $('#leaveEmployeeSelect').val();
        var typeId = parseInt($('#leaveTypeSelect').val(), 10);
        var startVal = $('#leaveStartDate').val();
        var endVal = $('#leaveEndDate').val();
        var yr = startVal ? startVal.substring(0, 4) : "{{ date('Y') }}";

        if (!empId) {
            $('#leaveBalanceBox').addClass('d-none');
            return;
        }

        var cacheKey = empId + '_' + yr;
        var showForData = function(balances) {
            if (!typeId) {
                var summary = balances.map(function(b) {
                    return b.name + ': ' + (b.quota === null ? 'Unlimited' : (b.remaining + '/' + b.quota));
                }).join(' | ');
                $('#leaveBalanceBox').removeClass('d-none alert-danger alert-success').addClass('alert-info');
                $('#leaveBalanceText').text('Balance (' + yr + '): ' + summary);
                return;
            }
            var item = balances.find(function(b) { return parseInt(b.leave_type_id, 10) === typeId; });
            if (!item) return;

            var reqDays = 1;
            if (startVal && endVal) {
                var diff = Math.round((new Date(endVal) - new Date(startVal)) / 86400000) + 1;
                if (diff > 0) reqDays = diff;
            }

            if (item.quota === null) {
                $('#leaveBalanceBox').removeClass('d-none alert-danger alert-info').addClass('alert-success');
                $('#leaveBalanceText').text(item.name + ' (' + yr + '): Unlimited (Used: ' + item.used + ' days) • Requesting: ' + reqDays + ' day(s)');
            } else if (reqDays > item.remaining) {
                $('#leaveBalanceBox').removeClass('d-none alert-info alert-success').addClass('alert-danger');
                $('#leaveBalanceText').text('Insufficient ' + item.name + '! Remaining: ' + item.remaining + '/' + item.quota + ' days (Used: ' + item.used + ') • Requesting: ' + reqDays + ' day(s)');
            } else {
                $('#leaveBalanceBox').removeClass('d-none alert-danger alert-info').addClass('alert-success');
                $('#leaveBalanceText').text(item.name + ' (' + yr + ') Remaining: ' + item.remaining + '/' + item.quota + ' days (Used: ' + item.used + ') • Requesting: ' + reqDays + ' day(s)');
            }
        };

        if (cachedBalances[cacheKey]) {
            showForData(cachedBalances[cacheKey]);
            return;
        }

        $.get("{{ url('admin/hr/leaves/balance') }}/" + empId, { year: yr }, function(res) {
            cachedBalances[cacheKey] = res.balances || [];
            showForData(cachedBalances[cacheKey]);
        });
    }

    $('#leaveEmployeeSelect, #leaveTypeSelect, #leaveStartDate, #leaveEndDate').on('change', renderLeaveBalanceHint);

    $('#addLeaveForm').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        var btn = $('#saveLeaveBtn').prop('disabled', true).text('Submitting...');
        $.ajax({
            url: "{{ route('admin.hr.leaves.store') }}",
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(res) {
                $('#addLeaveModal').modal('hide');
                $('#addLeaveForm')[0].reset();
                $('#leaveBalanceBox').addClass('d-none');
                cachedBalances = {};
                if (window.toastr) toastr.success(res.message || 'Leave request created.');
                table.ajax.reload(null, false);
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to submit leave.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            },
            complete: function() { btn.prop('disabled', false).text('Submit Request'); }
        });
    });

    function updateApproveDaysPreview() {
        var s = $('#approveStartDate').val();
        var e = $('#approveEndDate').val();
        var orig = parseInt($('#approveOrigDays').val(), 10) || 1;
        if (!s || !e) return;
        var days = Math.round((new Date(e) - new Date(s)) / 86400000) + 1;
        if (days <= 0) {
            $('#approveDaysPreview').removeClass('alert-info alert-success').addClass('alert-danger').text('End date must be on or after start date.');
        } else if (days > orig) {
            $('#approveDaysPreview').removeClass('alert-info alert-success').addClass('alert-danger').text('Approved days (' + days + ') cannot exceed requested days (' + orig + ').');
        } else if (days < orig) {
            $('#approveDaysPreview').removeClass('alert-danger alert-success').addClass('alert-info').text('Partial Approval: Approving ' + days + ' of ' + orig + ' requested day(s).');
        } else {
            $('#approveDaysPreview').removeClass('alert-danger alert-info').addClass('alert-success').text('Full Approval: Approving ' + days + ' day(s).');
        }
    }

    $('#approveStartDate, #approveEndDate').on('change', updateApproveDaysPreview);

    $(document).on('click', '.approveLeaveBtn', function() {
        var orig = $(this).data('days');
        var start = $(this).data('start');
        var end = $(this).data('end');
        $('#approveLeaveId').val($(this).data('id'));
        $('#approveOrigDays').val(orig);
        $('#approveEmpName').text($(this).data('employee'));
        $('#approveLeaveType').text($(this).data('leave-type'));
        $('#approveReqDaysLabel').text(orig + ' day(s)');
        $('#approveStartDate').val(start).attr('min', start).attr('max', end);
        $('#approveEndDate').val(end).attr('min', start).attr('max', end);
        $('#approveAdminNote').val('');
        updateApproveDaysPreview();
        $('#approveLeaveModal').modal('show');
    });

    $('#approveLeaveForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#approveLeaveId').val();
        var btn = $('#confirmApproveBtn').prop('disabled', true).text('Approving...');
        $.post("{{ url('admin/hr/leaves') }}/" + id + "/approve", $(this).serialize())
            .done(function(res) {
                $('#approveLeaveModal').modal('hide');
                cachedBalances = {};
                if (window.toastr) toastr.success(res.message || 'Leave approved.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error approving leave.';
                if (window.toastr) toastr.error(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Confirm Approve'); });
    });

    $(document).on('click', '.rejectLeaveBtn', function() {
        $('#rejectLeaveId').val($(this).data('id'));
        $('#rejectEmpName').text($(this).data('employee'));
        $('#rejectLeaveType').text($(this).data('leave-type'));
        $('#rejectDaysLabel').text($(this).data('days') + ' day(s)');
        $('#rejectAdminNote').val('');
        $('#rejectLeaveModal').modal('show');
    });

    $('#rejectLeaveForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#rejectLeaveId').val();
        var btn = $('#confirmRejectBtn').prop('disabled', true).text('Rejecting...');
        $.post("{{ url('admin/hr/leaves') }}/" + id + "/reject", $(this).serialize())
            .done(function(res) {
                $('#rejectLeaveModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Leave rejected.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error rejecting leave.';
                if (window.toastr) toastr.error(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Confirm Reject'); });
    });

    $(document).on('click', '.deleteLeaveBtn', function() {
        var id = $(this).data('id');
        var doDelete = function() {
            $.post("{{ url('admin/hr/leaves') }}/" + id, { _token: "{{ csrf_token() }}", _method: 'DELETE' })
                .done(function(res) {
                    cachedBalances = {};
                    if (window.toastr) toastr.success(res.message || 'Leave deleted.');
                    table.ajax.reload(null, false);
                })
                .fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to delete.';
                    if (window.toastr) toastr.error(msg);
                });
        };
        if (window.Swal) {
            Swal.fire({
                title: 'Delete Leave Record?',
                text: 'This will also remove any auto-synced attendance leave marks.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary ml-1' },
                buttonsStyling: false
            }).then(function(r) { if (r.isConfirmed) doDelete(); });
        } else if (confirm('Delete this leave record?')) {
            doDelete();
        }
    });

    $(document).on('click', '.editLeaveTypeBtn', function() {
        $('#editLeaveTypeId').val($(this).data('id'));
        $('#ltName').val($(this).data('name')).focus();
        $('#ltQuota').val($(this).data('quota'));
        $('#ltIsPaid').val($(this).data('paid'));
        $('#ltSubmitBtn').text('Update');
        $('#ltCancelEditBtn').removeClass('d-none');
    });

    $('#ltCancelEditBtn').on('click', function() {
        $('#editLeaveTypeId').val('');
        $('#addLeaveTypeForm')[0].reset();
        $('#ltSubmitBtn').text('Add');
        $(this).addClass('d-none');
    });

    $('#addLeaveTypeForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#editLeaveTypeId').val();
        var url = id ? ("{{ url('admin/hr/leave-types') }}/" + id) : "{{ route('admin.hr.leave-types.store') }}";
        var payload = $(this).serialize();
        if (id) payload += '&_method=PUT';

        $.post(url, payload)
            .done(function(res) {
                if (window.toastr) toastr.success(res.message || 'Saved.');
                window.location.reload();
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed.';
                if (window.toastr) toastr.error(msg);
            });
    });

    $(document).on('click', '.deleteLeaveTypeBtn', function() {
        var id = $(this).data('id');
        window.fieldoraConfirm('Delete this leave type?', function() {
            $.post("{{ url('admin/hr/leave-types') }}/" + id, { _token: "{{ csrf_token() }}", _method: 'DELETE' })
                .done(function(res) {
                    if (window.toastr) toastr.success(res.message || 'Deleted.');
                    window.location.reload();
                })
                .fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Cannot delete.';
                    if (window.toastr) toastr.error(msg);
                });
        }, 'Yes, delete');
    });
});
</script>
@endpush
