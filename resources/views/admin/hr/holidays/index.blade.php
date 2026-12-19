@extends('layouts.admin')
@section('title', 'Holidays')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    @can('hr.create')
    <button type="button" id="openAddHolidayBtn" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Add Holiday</span>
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
                        <span class="fieldora-stat-label d-block">Total Holidays</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;" id="kpiTotalHolidays">0</h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">No Salary Deduction</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;"><i data-feather="calendar"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Holiday Days</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;" id="kpiTotalDays">0</h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Marked as H on Attendance Sheet</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;"><i data-feather="sun"></i></div>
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
                <label class="small font-weight-bold">Year</label>
                <select id="filter_year" class="form-control">
                    <option value="">All Years</option>
                    @for($y = date('Y') + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch Scope</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-8 form-group mb-1">
                <label class="small font-weight-bold">Search Holiday</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Title or description...">
            </div>
            <div class="col-md-2 col-4 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="holidaysTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Holiday Title</th>
                        <th>Scope</th>
                        <th>Date Range</th>
                        <th class="text-center">Days</th>
                        <th>Description</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Holiday Modal -->
<div class="modal fade" id="holidayModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="holidayForm" class="modal-content">
            @csrf
            <input type="hidden" id="holidayId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="holidayModalTitle">Add Holiday</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Holiday Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="holidayTitle" class="form-control" placeholder="e.g. Victory Day, Eid-ul-Fitr" required>
                </div>
                <div class="form-group">
                    <label>Branch Scope</label>
                    <select name="branch_id" id="holidayBranch" class="form-control">
                        <option value="">All Branches (Public Holiday)</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="holidayStart" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" id="holidayEnd" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Description</label>
                    <textarea name="description" id="holidayDesc" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="saveHolidayBtn" class="btn btn-primary">Save Holiday</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var searchTimer = null;

    var table = $('#holidaysTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 25,
        ajax: {
            url: "{{ route('admin.hr.holidays.index') }}",
            data: function(d) {
                d.year = $('#filter_year').val();
                d.branch_id = $('#filter_branch_id').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'title', name: 'title' },
            { data: 'scope_badge', orderable: false, searchable: false },
            { data: 'date_range', orderable: false },
            { data: 'total_days', orderable: false, className: 'text-center' },
            { data: 'description', orderable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalHolidays').text(json.summary.total_holidays);
                $('#kpiTotalDays').text(json.summary.total_days);
            }
        }
    });

    $('#filter_year, #filter_branch_id').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_search').val('');
        $('#filter_year').val("{{ date('Y') }}");
        $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    $('#openAddHolidayBtn').on('click', function() {
        $('#holidayId').val('');
        $('#holidayModalTitle').text('Add Holiday');
        $('#holidayForm')[0].reset();
        $('#holidayStart, #holidayEnd').val("{{ date('Y-m-d') }}");
        $('#holidayModal').modal('show');
    });

    $(document).on('click', '.editHolidayBtn', function() {
        $('#holidayId').val($(this).data('id'));
        $('#holidayModalTitle').text('Edit Holiday');
        $('#holidayTitle').val($(this).data('title'));
        $('#holidayBranch').val($(this).data('branch-id'));
        $('#holidayStart').val($(this).data('start'));
        $('#holidayEnd').val($(this).data('end'));
        $('#holidayDesc').val($(this).data('description'));
        $('#holidayModal').modal('show');
    });

    $('#holidayForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#holidayId').val();
        var url = id ? ("{{ url('admin/hr/holidays') }}/" + id) : "{{ route('admin.hr.holidays.store') }}";
        var payload = $(this).serialize();
        if (id) payload += '&_method=PUT';

        var btn = $('#saveHolidayBtn').prop('disabled', true).text('Saving...');
        $.post(url, payload)
            .done(function(res) {
                $('#holidayModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Holiday saved.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save holiday.';
                if (window.toastr) toastr.error(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Save Holiday'); });
    });

    $(document).on('click', '.deleteHolidayBtn', function() {
        var id = $(this).data('id');
        var title = $(this).data('title');
        var doDelete = function() {
            $.post("{{ url('admin/hr/holidays') }}/" + id, { _token: "{{ csrf_token() }}", _method: 'DELETE' })
                .done(function(res) {
                    if (window.toastr) toastr.success(res.message || 'Holiday deleted.');
                    table.ajax.reload(null, false);
                });
        };
        if (window.Swal) {
            Swal.fire({
                title: 'Delete "' + title + '"?',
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
