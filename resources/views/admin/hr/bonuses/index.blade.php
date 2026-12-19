@extends('layouts.admin')
@section('title', 'Employee Bonuses')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    <a href="{{ route('admin.hr.payroll.index') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="dollar-sign" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Payroll</span>
    </a>
    @can('hr.payroll')
    <button type="button" id="openAddBonusBtn" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="gift" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Add Bonus</span>
    </button>
    @endcan
</div>
@endsection

@section('content')
<!-- KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-md-6 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Bonus Entries</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;" id="kpiBonusCount">0</h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold" id="kpiMonthLabel">{{ $monthName }}</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;"><i data-feather="gift"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Bonus Amount</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">৳ <span id="kpiBonusAmount">0.00</span></h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Auto-Synced to Payroll</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;"><i data-feather="trending-up"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Month</label>
                <select id="filter_month" class="form-control">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Year</label>
                <select id="filter_year" class="form-control">
                    <option value="">All Years</option>
                    @for($y = date('Y') + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Search Bonus / Employee</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Eid Bonus, employee name...">
            </div>
            <div class="col-md-2 col-12 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Bonuses Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="bonusesTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Employee</th>
                        <th>Month / Year</th>
                        <th>Bonus Title</th>
                        <th class="text-center">Type</th>
                        <th class="text-right">Amount</th>
                        <th>Note</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Add Bonus Modal (Single or Bulk All Active Employees) -->
<div class="modal fade" id="bonusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="bonusForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Employee Bonus</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Month <span class="text-danger">*</span></label>
                        <select name="month" id="bonusMonth" class="form-control" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label>Year <span class="text-danger">*</span></label>
                        <select name="year" id="bonusYear" class="form-control" required>
                            @for($y = date('Y') + 1; $y >= 2023; $y--)
                                <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Apply To <span class="text-danger">*</span></label>
                    <select name="target" id="bonusTarget" class="form-control" required>
                        <option value="single">Single Employee</option>
                        <option value="all">All Active Employees (Bulk)</option>
                    </select>
                </div>
                <div class="form-group" id="bonusEmployeeWrap">
                    <label>Select Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" id="bonusEmployeeId" class="form-control">
                        <option value="">Select Employee</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_code }} — ৳{{ number_format((float) $emp->monthly_salary, 0) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group d-none" id="bonusBranchWrap">
                    <label>Branch Scope (Optional)</label>
                    <select name="branch_id" class="form-control">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Bonus Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Eid Bonus, Performance Bonus, Attendance Bonus" required>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Calculation Type <span class="text-danger">*</span></label>
                        <select name="amount_type" id="bonusAmountType" class="form-control" required>
                            <option value="fixed">Fixed Amount (৳)</option>
                            <option value="percentage">% of Basic Salary</option>
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label id="bonusRateLabel">Amount (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="rate" class="form-control" placeholder="e.g. 2000 or 50" required>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Note</label>
                    <input type="text" name="note" class="form-control" placeholder="Optional remark">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="saveBonusBtn" class="btn btn-primary">Save &amp; Sync to Payroll</button>
            </div>
        </form>
    </div>
</div>
<!-- Edit Bonus Modal -->
<div class="modal fade" id="editBonusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="editBonusForm" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" id="editBonusId">
            <input type="hidden" id="editBonusEmpSalary" value="0">
            <div class="modal-header">
                <h5 class="modal-title">Edit Bonus — <span id="editBonusEmpName"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Month <span class="text-danger">*</span></label>
                        <select name="month" id="editBonusMonth" class="form-control" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label>Year <span class="text-danger">*</span></label>
                        <select name="year" id="editBonusYear" class="form-control" required>
                            @for($y = date('Y') + 1; $y >= 2023; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Bonus Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="editBonusTitle" class="form-control" required>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Calculation Type <span class="text-danger">*</span></label>
                        <select name="amount_type" id="editBonusAmountType" class="form-control" required>
                            <option value="fixed">Fixed Amount (৳)</option>
                            <option value="percentage">% of Basic Salary</option>
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label id="editBonusRateLabel">Amount (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="rate" id="editBonusRate" class="form-control" required>
                    </div>
                </div>
                <div class="alert alert-info py-50 px-1 mb-1 small font-weight-bold" id="editBonusPreview"></div>
                <div class="form-group mb-0">
                    <label>Note</label>
                    <input type="text" name="note" id="editBonusNote" class="form-control" placeholder="Optional remark">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="updateBonusBtn" class="btn btn-primary">Update &amp; Sync Payroll</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var searchTimer = null;

    var table = $('#bonusesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 25,
        ajax: {
            url: "{{ route('admin.hr.bonuses.index') }}",
            data: function(d) {
                d.month = $('#filter_month').val();
                d.year = $('#filter_year').val();
                d.branch_id = $('#filter_branch_id').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'employee_info', orderable: false },
            { data: 'period', orderable: false, searchable: false, className: 'text-nowrap' },
            { data: 'title', name: 'title' },
            { data: 'calculation', orderable: false, className: 'text-center' },
            { data: 'amount', name: 'amount', className: 'text-right text-nowrap' },
            { data: 'note', orderable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiBonusCount').text(json.summary.total_count);
                $('#kpiBonusAmount').text(json.summary.total_amount);
            }
            var mLabel = $('#filter_month').val() ? $('#filter_month option:selected').text() : 'All Months';
            var yLabel = $('#filter_year').val() ? $('#filter_year').val() : 'All Years';
            $('#kpiMonthLabel').text(mLabel + ' • ' + yLabel);
        }
    });

    $('#filter_month, #filter_year, #filter_branch_id').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_search').val('');
        $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    $('#openAddBonusBtn').on('click', function() {
        $('#bonusForm')[0].reset();
        $('#bonusMonth').val($('#filter_month').val());
        $('#bonusYear').val($('#filter_year').val());
        $('#bonusTarget').trigger('change');
        $('#bonusAmountType').trigger('change');
        $('#bonusModal').modal('show');
    });

    $('#bonusTarget').on('change', function() {
        if ($(this).val() === 'all') {
            $('#bonusEmployeeWrap').addClass('d-none');
            $('#bonusEmployeeId').prop('required', false);
            $('#bonusBranchWrap').removeClass('d-none');
        } else {
            $('#bonusEmployeeWrap').removeClass('d-none');
            $('#bonusEmployeeId').prop('required', true);
            $('#bonusBranchWrap').addClass('d-none');
        }
    });

    $('#bonusAmountType').on('change', function() {
        $('#bonusRateLabel').html($(this).val() === 'percentage' ? 'Percentage (%) <span class="text-danger">*</span>' : 'Amount (৳) <span class="text-danger">*</span>');
    });

    $('#bonusForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#saveBonusBtn').prop('disabled', true).text('Saving...');
        $.post("{{ route('admin.hr.bonuses.store') }}", $(this).serialize())
            .done(function(res) {
                $('#bonusModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Bonus added.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save bonus.';
                if (window.toastr) toastr.error(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Save & Sync to Payroll'); });
    });

    function updateEditBonusPreview() {
        var type = $('#editBonusAmountType').val();
        var rate = parseFloat($('#editBonusRate').val()) || 0;
        var salary = parseFloat($('#editBonusEmpSalary').val()) || 0;
        var calc = type === 'percentage' ? ((salary * rate) / 100) : rate;
        $('#editBonusRateLabel').html(type === 'percentage' ? 'Percentage (%) <span class="text-danger">*</span>' : 'Amount (৳) <span class="text-danger">*</span>');
        $('#editBonusPreview').text('Calculated Bonus Amount: ৳ ' + calc.toFixed(2) + (type === 'percentage' ? (' (' + rate + '% of ৳' + salary.toFixed(2) + ')') : ''));
    }

    $('#editBonusAmountType, #editBonusRate').on('change input', updateEditBonusPreview);

    $(document).on('click', '.editBonusBtn', function() {
        $('#editBonusId').val($(this).data('id'));
        $('#editBonusEmpName').text($(this).data('employee'));
        $('#editBonusEmpSalary').val($(this).data('salary'));
        $('#editBonusMonth').val($(this).data('month'));
        $('#editBonusYear').val($(this).data('year'));
        $('#editBonusTitle').val($(this).data('title'));
        $('#editBonusAmountType').val($(this).data('amount-type'));
        $('#editBonusRate').val($(this).data('rate'));
        $('#editBonusNote').val($(this).data('note'));
        updateEditBonusPreview();
        $('#editBonusModal').modal('show');
    });

    $('#editBonusForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#editBonusId').val();
        var btn = $('#updateBonusBtn').prop('disabled', true).text('Updating...');
        $.post("{{ url('admin/hr/bonuses') }}/" + id, $(this).serialize())
            .done(function(res) {
                $('#editBonusModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Bonus updated.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to update bonus.';
                if (window.toastr) toastr.error(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Update & Sync Payroll'); });
    });

    $(document).on('click', '.deleteBonusBtn', function() {
        var id = $(this).data('id');
        var title = $(this).data('title');
        var doDelete = function() {
            $.post("{{ url('admin/hr/bonuses') }}/" + id, { _token: "{{ csrf_token() }}", _method: 'DELETE' })
                .done(function(res) {
                    if (window.toastr) toastr.success(res.message || 'Bonus deleted.');
                    table.ajax.reload(null, false);
                })
                .fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to delete.';
                    if (window.toastr) toastr.error(msg);
                });
        };
        if (window.Swal) {
            Swal.fire({
                title: 'Delete "' + title + '"?',
                text: 'This will automatically recalculate the employee\'s monthly payroll.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary ml-1' },
                buttonsStyling: false
            }).then(function(r) { if (r.isConfirmed) doDelete(); });
        } else if (confirm('Delete "' + title + '"?')) {
            doDelete();
        }
    });
});
</script>
@endpush
