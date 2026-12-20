@extends('layouts.admin')
@section('title', 'HR Employees')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    <a href="{{ route('admin.hr.attendance.sheet') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="calendar" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Attendance Sheet</span>
    </a>
    @can('hr.create')
    <a href="{{ route('admin.hr.employees.create') }}" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="user-plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Add Employee</span>
    </a>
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
                        <span class="fieldora-stat-label d-block">Total Employees</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;" id="kpiTotalEmp">{{ $totalEmployees }}</h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Registered Staff</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;">
                        <i data-feather="users"></i>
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
                        <span class="fieldora-stat-label d-block">Active Employees</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;" id="kpiActiveEmp">{{ $activeEmployees }}</h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Currently Active</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;">
                        <i data-feather="user-check"></i>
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
                        <span class="fieldora-stat-label d-block">Monthly Payroll Budget</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50" style="color: #111c38; font-weight: 700;">
                            ৳ <span id="kpiMonthlyPayroll">{{ number_format($monthlyPayroll, 2) }}</span>
                        </h3>
                        <span class="badge badge-light-secondary py-25 px-50 font-weight-bold">Active Base Salaries</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38;">
                        <i data-feather="dollar-sign"></i>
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
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-md-4 col-12 form-group mb-1">
                <label class="small font-weight-bold">Search Employee</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Name, code, phone, designation...">
            </div>
            <div class="col-md-2 col-12 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="employeesTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Code</th>
                        <th>Employee</th>
                        <th>Branch</th>
                        <th>Designation / Dept</th>
                        <th>Joined</th>
                        <th class="text-right">Monthly Salary</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var searchTimer = null;

    var table = $('#employeesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 20,
        ajax: {
            url: "{{ route('admin.hr.employees.index') }}",
            data: function(d) {
                d.branch_id = $('#filter_branch_id').val();
                d.status = $('#filter_status').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'employee_code', name: 'employee_code', className: 'text-nowrap' },
            { data: 'employee_info', orderable: false },
            { data: 'branch_name', orderable: false, searchable: false },
            { data: 'role_info', orderable: false },
            { data: 'joining_date', name: 'joining_date', className: 'text-nowrap' },
            { data: 'monthly_salary', name: 'monthly_salary', className: 'text-right text-nowrap' },
            { data: 'status_badge', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalEmp').text(json.summary.total_employees);
                $('#kpiActiveEmp').text(json.summary.active_employees);
                $('#kpiMonthlyPayroll').text(json.summary.monthly_payroll);
            }
        }
    });

    $('#filter_branch_id, #filter_status').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_search, #filter_status').val('');
        $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    $(document).on('click', '.deleteEmployeeBtn', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        window.fieldoraConfirm('Delete employee "' + name + '"?', function() {
            $.ajax({
                url: "{{ url('admin/hr/employees') }}/" + id,
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                success: function(res) {
                    if (window.toastr) toastr.success(res.message || 'Deleted.');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to delete.';
                    if (window.toastr) toastr.error(msg);
                }
            });
        }, 'Yes, delete');
    });
});
</script>
@endpush
