@extends('layouts.branch')
@section('title', 'Expense Types')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">Expense Types</h2>
        <small class="text-muted">
            @if($isMainBranch)
                Main Branch types are shared across all branches; branch-specific types apply to their own branch
            @else
                Manage your branch's expense types (Main Branch shared types are also available for use)
            @endif
        </small>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
        <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="credit-card" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Expenses</span>
        </a>
        @if(auth('branch')->user()->can('expense.create'))
        <button type="button" class="btn btn-primary d-inline-flex align-items-center text-nowrap" id="openCreateTypeModal" style="gap: 6px;">
            <i data-feather="plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Add Expense Type</span>
        </button>
        @endif
    </div>
</div>

<!-- Filters -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            @if($isMainBranch)
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch Scope</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}{{ $b->is_main ? ' (Shared)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Search Name</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type expense type...">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="expenseTypesTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Name</th>
                        <th>Scope / Branch</th>
                        <th class="text-center">Used In</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Create / Edit Modal -->
<div class="modal fade" id="expenseTypeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="expenseTypeForm" class="modal-content">
            @csrf
            <input type="hidden" id="typeId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="typeModalTitle">Add Expense Type</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                @if($isMainBranch)
                <div class="form-group">
                    <label>Branch Scope</label>
                    <select name="branch_id" id="typeBranchId" class="form-control">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}{{ $b->is_main ? ' (Shared Across All Branches)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="form-group">
                    <label>Expense Type Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="typeName" class="form-control" placeholder="e.g. Electricity Bill, Transport, Rent" required>
                </div>
                <div class="form-group mb-0">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" id="typeStatus" class="form-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="saveTypeBtn" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var isMainBranch = @json($isMainBranch);
    var searchTimer = null;

    var table = $('#expenseTypesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 20,
        ajax: {
            url: "{{ route('branch.expense-types.index') }}",
            data: function(d) {
                d.search_text = $('#filter_search').val();
                d.status = $('#filter_status').val();
                if (isMainBranch) {
                    d.branch_id = $('#filter_branch_id').val();
                }
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'name', name: 'name' },
            { data: 'scope_badge', orderable: false, searchable: false },
            { data: 'expenses_count_badge', orderable: false, searchable: false, className: 'text-center' },
            { data: 'status_badge', orderable: false, searchable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ],
        drawCallback: function() {
            if (window.feather) feather.replace({ width: 14, height: 14 });
        }
    });

    $('#filter_branch_id, #filter_status').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_search, #filter_status').val('');
        if (isMainBranch) $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    $('#openCreateTypeModal').on('click', function() {
        $('#typeId').val('');
        $('#typeModalTitle').text('Add Expense Type');
        $('#typeName').val('');
        $('#typeStatus').val('active');
        $('#expenseTypeModal').modal('show');
    });

    $(document).on('click', '.editTypeBtn', function() {
        $('#typeId').val($(this).data('id'));
        $('#typeModalTitle').text('Edit Expense Type');
        $('#typeName').val($(this).data('name'));
        $('#typeStatus').val($(this).data('status'));
        if (isMainBranch) {
            $('#typeBranchId').val($(this).data('branch-id'));
        }
        $('#expenseTypeModal').modal('show');
    });

    $('#expenseTypeForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#typeId').val();
        var url = id ? ("{{ url('branch/expense-types') }}/" + id) : "{{ route('branch.expense-types.store') }}";
        var data = $(this).serialize();
        if (id) data += '&_method=PUT';

        var btn = $('#saveTypeBtn');
        btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function(res) {
                $('#expenseTypeModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Saved successfully.');
                table.ajax.reload(null, false);
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var firstKey = Object.keys(xhr.responseJSON.errors)[0];
                    if (firstKey) msg = xhr.responseJSON.errors[firstKey][0];
                }
                if (window.toastr) toastr.error(msg); else alert(msg);
            },
            complete: function() {
                btn.prop('disabled', false).text('Save');
            }
        });
    });

    $(document).on('click', '.deleteTypeBtn', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        window.fieldoraConfirm('Delete expense type "' + name + '"?', function() {
            $.ajax({
                url: "{{ url('branch/expense-types') }}/" + id,
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                success: function(res) {
                    if (window.toastr) toastr.success(res.message || 'Deleted successfully.');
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
