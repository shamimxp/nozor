@extends('layouts.admin')
@section('title', 'Out of Stock Products')
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom p-1">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <h4 class="card-title mb-0">Out of Stock Products</h4>
                    @can('product.create')
                        <a href="{{ route('admin.product.create') }}" class="btn btn-primary">Add New Product</a>
                        @endcan
                </div>
            </div>
            <div class="card-body table-responsive pt-2">
                <table id="productTable" class="table table-bordered table-hover w-100">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th style="min-width: 240px;">Product Name</th>
                            <th style="min-width: 150px;">Category</th>
                            <th class="text-center">Stock</th>
                            <th class="text-right">Price</th>
                            <th class="text-center">Featured</th>
                            <th class="text-center">Model No</th>
                            <th class="text-center">Dealer Show</th>
                            <th class="text-center">Customer Show</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    #productTable thead th { padding: 11px 10px !important; font-size: 11px !important; white-space: nowrap !important; }
    #productTable tbody td { padding: 10px 10px !important; vertical-align: middle !important; font-size: 13px !important; }
    .product-info-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .product-thumb-img { width: 44px; height: 44px; min-width: 44px; object-fit: cover; border-radius: 8px; border: 1px solid #e6dfd5; background: #fff; padding: 2px; flex-shrink: 0; }
    .product-info-text { min-width: 0; flex: 1; display: flex; flex-direction: column; gap: 2px; }
    .product-name-link { color: #1e293b !important; font-weight: 600; font-size: 13.5px; line-height: 1.35; word-break: break-word; overflow-wrap: anywhere; }
    .product-meta-model { font-size: 11.5px; color: #64748b; }
    .category-trail { display: flex; flex-wrap: wrap; align-items: center; gap: 3px; }
    .category-trail .cat-primary { font-weight: 600; color: #1e293b; font-size: 12.5px; }
    .category-trail .cat-sub { color: #64748b; font-size: 12px; }
    .category-trail .cat-sep { color: #94a3b8; font-weight: 700; }
    .stock-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .stock-badge-ok { background: rgba(40, 199, 111, 0.14); color: #1c8c4d; }
    .stock-badge-low { background: rgba(255, 159, 67, 0.16); color: #c26a12; }
    .stock-badge-empty { background: rgba(234, 84, 85, 0.13); color: #c93738; }
    .price-text { font-weight: 600; color: #1e293b; white-space: nowrap; }
    .model-code-pill { display: inline-block; padding: 2px 8px; border-radius: 5px; background: #f1ece4; color: #334155; font-size: 12px; font-weight: 500; }
    #productTable td .inline-edit-btn { width: 24px !important; height: 24px !important; padding: 0 !important; min-width: 24px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; border-radius: 5px !important; margin: 0 !important; }
    #productTable td .inline-edit-btn svg { width: 12px; height: 12px; }
</style>

<!-- Modal -->
<div class="modal fade" id="priceStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Product price || stock</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="priceStockForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="prod_id">
                    <input type="hidden" name="type" id="update_type">
                    <div class="form-group">
                        <label id="labelTitle">Total Quantity</label>
                        <input type="number" step="0.01" name="value" id="update_value" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="updateBtn">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var table = $('#productTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('admin.product.out-of-stock') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'product', name: 'name'},
                {data: 'category', name: 'category', orderable: false, searchable: false},
                {data: 'stock', name: 'stock'},
                {data: 'price', name: 'selling_price'},
                {data: 'featured', name: 'featured', orderable: false, searchable: false},
                {data: 'model_no', name: 'model_no'},
                {data: 'dealer_show', name: 'dealer_show', orderable: false, searchable: false},
                {data: 'customer_show', name: 'customer_show', orderable: false, searchable: false},
                {data: 'status', name: 'status', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ],
            drawCallback: function() {
                if (feather) {
                    feather.replace({
                        width: 14,
                        height: 14
                    });
                }
            }
        });

        $('body').on('click', '.deleteProduct', function () {
            var id = $(this).data("id");
            Swal.fire({
                title: 'Move to trash?',
                text: "You can restore this later from Show Deleted Data.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    confirmButton: 'btn btn-primary',
                    cancelButton: 'btn btn-outline-danger ml-1'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "DELETE",
                        url: "{{ url('admin/product') }}"+'/'+id,
                        success: function (data) {
                            table.draw();
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: data.message || data.success,
                                customClass: { confirmButton: 'btn btn-success' }
                            });
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Cannot delete',
                                text: xhr.responseJSON?.message || 'Something went wrong!',
                                customClass: { confirmButton: 'btn btn-danger' }
                            });
                        }
                    });
                }
            });
        });

        $('body').on('change', '.changeStatus', function() {
            var id = $(this).data('id');
            var status = $(this).prop('checked') == true ? 1 : 0;
            $.ajax({
                type: "POST",
                url: "{{ route('admin.product.status') }}",
                data: { 'id': id, 'status': status },
                success: function(data) {
                    toastr.success(data.success);
                }
            });
        });

        $('body').on('click', '.toggleVisibility', function() {
            var button = $(this);
            var next = button.data('value') == 1 ? 0 : 1;
            button.prop('disabled', true);
            $.ajax({
                type: "POST",
                url: "{{ route('admin.product.visibility') }}",
                data: {
                    id: button.data('id'),
                    field: button.data('field'),
                    value: next
                },
                success: function(data) {
                    button.data('value', next);
                    button.text(next === 1 ? 'Active' : 'Disable');
                    button.toggleClass('badge-success', next === 1);
                    button.toggleClass('badge-danger', next !== 1);
                    button.prop('disabled', false);
                    toastr.success(data.success);
                },
                error: function() {
                    button.prop('disabled', false);
                    toastr.error('Could not update this status.');
                }
            });
        });

        $('body').on('change', '.changeFeatured', function() {
            var id = $(this).data('id');
            var status = $(this).prop('checked') == true ? 1 : 0;
            $.ajax({
                type: "POST",
                url: "{{ route('admin.product.featured-status') }}",
                data: { 'id': id, 'status': status },
                success: function(data) {
                    toastr.success(data.success);
                }
            });
        });

        $('body').on('click', '.editPriceStock', function() {
            var id = $(this).data('id');
            var type = $(this).data('type');
            var value = $(this).data('value');

            $('#prod_id').val(id);
            $('#update_type').val(type);
            $('#update_value').val(value);

            if(type == 'stock'){
                $('#labelTitle').text('Total Quantity');
            } else {
                $('#labelTitle').text('Selling Price');
            }
            $('#priceStockModal').modal('show');
        });

        $('#priceStockForm').on('submit', function(e) {
            e.preventDefault();
            $('#updateBtn').text('Updating...').attr('disabled', true);
            $.ajax({
                type: "POST",
                url: "{{ route('admin.product.update-price-stock') }}",
                data: $(this).serialize(),
                success: function(data) {
                    $('#priceStockModal').modal('hide');
                    $('#updateBtn').text('Submit').attr('disabled', false);
                    table.draw();
                    toastr.success(data.success);
                },
                error: function(data) {
                    $('#updateBtn').text('Submit').attr('disabled', false);
                    toastr.error('Something went wrong!');
                }
            });
        });
    });
</script>
@endpush
