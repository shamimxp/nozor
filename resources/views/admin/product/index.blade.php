@extends('layouts.admin')
@section('title', 'Product List')
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom p-1">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <h4 class="card-title mb-0">Product List</h4>
                    <div class="d-flex" style="gap:6px;">
                        @include('admin.partials.show_deleted_button', ['route' => route('admin.product.trash'), 'permission' => 'product.deleted-list'])
                        @can('product.create')
                        <a href="{{ route('admin.product.create') }}" class="btn btn-primary">Add New Product</a>
                        @endcan
                    </div>
                </div>
            </div>
            <div class="card-body border-bottom p-1">
                <form id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-lg-2 col-md-4 mb-1 mb-lg-0">
                            <div class="form-group mb-0">
                                <label>Product Name</label>
                                <input type="text" id="filter_name" class="form-control" placeholder="Search by name...">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-1 mb-lg-0">
                            <div class="form-group mb-0">
                                <label>Category</label>
                                <select id="filter_category" class="form-control">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-1 mb-lg-0">
                            <div class="form-group mb-0">
                                <label>Sub Category</label>
                                <select id="filter_sub_category" class="form-control">
                                    <option value="">All Sub Categories</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-1 mb-lg-0">
                            <div class="form-group mb-0">
                                <label>Sub Sub Category</label>
                                <select id="filter_sub_sub_category" class="form-control">
                                    <option value="">All Sub Sub Categories</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 mb-1 mb-lg-0">
                            <div class="form-group mb-0">
                                <label>Status</label>
                                <select id="filter_status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="d-none d-md-block">&nbsp;</label>
                            <div class="d-flex" style="gap: 6px;">
                                <button type="button" id="filterBtn" class="btn btn-primary flex-fill">Filter</button>
                                <button type="button" id="resetBtn" class="btn btn-secondary flex-fill">Reset</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-body table-responsive product-table-wrap pt-2">
                <table id="productTable" class="table table-bordered table-hover w-100">
                    <thead>
                        <tr>
                            <th class="text-center col-index">#</th>
                            <th class="col-product">Product Name</th>
                            <th class="text-center col-mfg-img">Manufacture Image</th>
                            <th class="col-category">Category</th>
                            <th class="text-center col-stock">Stock</th>
                            <th class="text-right col-price">Price</th>
                            <th class="text-center col-switch">Featured</th>
                            <th class="text-center col-model">Model No</th>
                            <th class="text-center col-badge">Manufacturer</th>
                            <th class="text-center col-badge">Dealer Show</th>
                            <th class="text-center col-badge">Customer Show</th>
                            <th class="text-center col-switch">Status</th>
                            <th class="text-center col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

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

<!-- Manufacture Blueprint Preview Modal -->
<div class="modal fade" id="manufactureImageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-light py-1">
                <div>
                    <h5 class="modal-title font-weight-bolder text-primary mb-25" id="mfgModalTitleText">
                        Manufacture Blueprint
                    </h5>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center p-2" style="background: #f8fafc; max-height: 75vh; overflow-y: auto;">
                <div class="d-inline-block p-1 bg-white shadow-sm rounded" style="border: 1px solid #e2e8f0; max-width: 100%;">
                    <img id="mfgModalImage" src="" alt="Manufacture Blueprint" style="max-width: 100%; max-height: 60vh; object-fit: contain; border-radius: 4px; display: block; margin: 0 auto;">
                </div>
                <div id="mfgModalThumbs" class="mt-1 d-flex justify-content-center align-items-center flex-wrap" style="display: none; gap: 8px;"></div>
            </div>
            <div class="modal-footer py-1 d-flex justify-content-between align-items-center">
                <span class="small text-muted"><i data-feather="info" style="width: 13px; height: 13px;"></i> Click thumbnails to switch images</span>
                <div>
                    <a id="mfgModalDownloadBtn" href="#" download class="btn btn-sm btn-primary mr-50" target="_blank">
                        <i data-feather="download" style="width: 13px; height: 13px;" class="mr-25"></i> Open Full Image
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Product List Table Layout & Typography */
    .product-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #productTable {
        width: 100% !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    #productTable thead th {
        padding: 11px 10px !important;
        font-size: 11px !important;
        letter-spacing: 0.45px !important;
        white-space: nowrap !important;
        vertical-align: middle !important;
    }

    #productTable tbody td {
        padding: 10px 10px !important;
        vertical-align: middle !important;
        font-size: 13px !important;
        line-height: 1.4 !important;
    }

    /* Column Widths */
    #productTable th.col-index,
    #productTable td.col-index {
        width: 42px !important;
        min-width: 42px !important;
        text-align: center !important;
        color: #64748b !important;
        font-weight: 600;
    }

    #productTable th.col-product,
    #productTable td.col-product {
        min-width: 245px !important;
        max-width: 300px !important;
        white-space: normal !important;
    }

    #productTable th.col-mfg-img,
    #productTable td.mfg-image-cell {
        width: 98px !important;
        min-width: 98px !important;
        padding: 6px 8px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    #productTable th.col-category,
    #productTable td.col-category {
        min-width: 155px !important;
        max-width: 210px !important;
        white-space: normal !important;
    }

    #productTable th.col-stock,
    #productTable td.col-stock {
        min-width: 82px !important;
        white-space: nowrap !important;
    }

    #productTable th.col-price,
    #productTable td.col-price {
        min-width: 105px !important;
        white-space: nowrap !important;
    }

    #productTable th.col-model,
    #productTable td.col-model {
        min-width: 105px !important;
        white-space: nowrap !important;
    }

    #productTable th.col-switch,
    #productTable td.col-switch {
        width: 78px !important;
        min-width: 78px !important;
        white-space: nowrap !important;
    }

    #productTable th.col-badge,
    #productTable td.col-badge {
        min-width: 92px !important;
        white-space: nowrap !important;
    }

    #productTable th.col-action,
    #productTable td.col-action {
        width: 66px !important;
        min-width: 66px !important;
        white-space: nowrap !important;
    }

    /* Product Name + Thumbnail Cell */
    .product-info-cell {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .product-thumb-img {
        width: 46px;
        height: 46px;
        min-width: 46px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e6dfd5;
        background: #ffffff;
        padding: 2px;
        flex-shrink: 0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    }

    .product-info-text {
        min-width: 0;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .product-name-link {
        color: #1e293b !important;
        font-weight: 600;
        font-size: 13.5px;
        line-height: 1.35;
        word-break: break-word;
        overflow-wrap: anywhere;
        text-decoration: none;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-name-link:hover {
        color: #7367f0 !important;
        text-decoration: underline;
    }

    .product-meta-model {
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.25;
        word-break: break-word;
    }

    /* Manufacture Image Preview Box */
    .btn-preview-mfg-img {
        width: 78px !important;
        height: 54px !important;
        margin: 0 auto !important;
        padding: 3px !important;
        border: 1px solid #dfd7cc !important;
        border-radius: 7px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        position: relative !important;
        overflow: hidden !important;
        cursor: pointer !important;
        background: #ffffff !important;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-preview-mfg-img:hover {
        border-color: #7367f0 !important;
        box-shadow: 0 3px 8px rgba(115, 103, 240, 0.18);
    }

    .btn-preview-mfg-img img {
        width: 100% !important;
        height: 100% !important;
        object-fit: contain !important;
        display: block !important;
        transition: transform 0.22s ease;
    }

    .btn-preview-mfg-img:hover img {
        transform: scale(1.06);
    }

    .btn-preview-mfg-img .mfg-zoom-badge {
        position: absolute;
        bottom: 3px;
        right: 3px;
        background: rgba(15, 23, 42, 0.72);
        color: #ffffff;
        border-radius: 4px;
        padding: 2px 4px;
        font-size: 9px;
        line-height: 1;
        display: flex;
        align-items: center;
        pointer-events: none;
        z-index: 2;
        transition: background-color 0.2s ease;
    }

    .btn-preview-mfg-img:hover .mfg-zoom-badge {
        background: #7367f0;
    }

    .btn-preview-mfg-img .mfg-count-badge {
        position: absolute;
        top: 3px;
        left: 3px;
        background: rgba(115, 103, 240, 0.9);
        color: #ffffff;
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 9.5px;
        font-weight: 600;
        line-height: 1.2;
        z-index: 2;
    }

    .mfg-empty-box {
        width: 78px;
        height: 54px;
        margin: 0 auto;
        border: 1px dashed #d5cdc2;
        border-radius: 7px;
        background: #f6f2eb;
        color: #94a3b8;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        font-size: 10px;
        line-height: 1.1;
    }

    /* Category Trail */
    .category-trail {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 3px;
        line-height: 1.35;
    }

    .category-trail .cat-primary {
        font-weight: 600;
        color: #1e293b;
        font-size: 12.5px;
    }

    .category-trail .cat-sub {
        color: #64748b;
        font-size: 12px;
        word-break: break-word;
    }

    .category-trail .cat-sep {
        color: #94a3b8;
        font-weight: 700;
        margin: 0 1px;
    }

    /* Stock, Price & Model Pills */
    .stock-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .stock-badge-ok {
        background: rgba(40, 199, 111, 0.14);
        color: #1c8c4d;
    }

    .stock-badge-low {
        background: rgba(255, 159, 67, 0.16);
        color: #c26a12;
    }

    .stock-badge-empty {
        background: rgba(234, 84, 85, 0.13);
        color: #c93738;
    }

    .price-text {
        font-weight: 600;
        color: #1e293b;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .model-code-pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        background: #f1ece4;
        color: #334155;
        font-size: 12px;
        font-weight: 500;
        letter-spacing: 0.2px;
    }

    #productTable td .inline-edit-btn {
        width: 24px !important;
        height: 24px !important;
        padding: 0 !important;
        min-width: 24px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 5px !important;
        margin: 0 !important;
    }

    #productTable td .inline-edit-btn svg {
        width: 12px;
        height: 12px;
    }

    /* Badges & Toggles inside table */
    #productTable .badge {
        padding: 5px 10px;
        font-size: 11.5px;
        font-weight: 600;
        border-radius: 6px;
    }
</style>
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
            autoWidth: false,
            ajax: {
                url: "{{ route('admin.product.index') }}",
                data: function (d) {
                    d.name = $('#filter_name').val();
                    d.category_id = $('#filter_category').val();
                    d.sub_category_id = $('#filter_sub_category').val();
                    d.sub_sub_category_id = $('#filter_sub_sub_category').val();
                    d.status = $('#filter_status').val();
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'col-index text-center'},
                {data: 'product', name: 'name', className: 'col-product'},
                {data: 'manufacture_image', name: 'manufacture_image', orderable: false, searchable: false, className: 'mfg-image-cell text-center'},
                {data: 'category', name: 'category', orderable: false, searchable: false, className: 'col-category'},
                {data: 'stock', name: 'stock', className: 'col-stock text-center'},
                {data: 'price', name: 'selling_price', className: 'col-price text-right'},
                {data: 'featured', name: 'featured', orderable: false, searchable: false, className: 'col-switch text-center'},
                {data: 'model_no', name: 'model_no', className: 'col-model text-center'},
                {data: 'manufacturer', name: 'manufacturer', orderable: false, searchable: false, className: 'col-badge text-center'},
                {data: 'dealer_show', name: 'dealer_show', orderable: false, searchable: false, className: 'col-badge text-center'},
                {data: 'customer_show', name: 'customer_show', orderable: false, searchable: false, className: 'col-badge text-center'},
                {data: 'status', name: 'status', orderable: false, searchable: false, className: 'col-switch text-center'},
                {data: 'action', name: 'action', orderable: false, searchable: false, className: 'col-action text-center'},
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

        $('#filterBtn').click(function() {
            table.draw();
        });

        $('#resetBtn').click(function() {
            $('#filterForm')[0].reset();
            $('#filter_sub_category').html('<option value="">All Sub Categories</option>');
            $('#filter_sub_sub_category').html('<option value="">All Sub Sub Categories</option>');
            table.draw();
        });

        // Dependent Dropdown: Category -> Sub Category
        $('#filter_category').change(function() {
            var category_id = $(this).val();
            $('#filter_sub_sub_category').html('<option value="">All Sub Sub Categories</option>');
            if (category_id) {
                $.ajax({
                    url: "{{ url('/admin/get-subcategory') }}/" + category_id,
                    type: "GET",
                    success: function(data) {
                        $('#filter_sub_category').empty();
                        $('#filter_sub_category').append('<option value="">All Sub Categories</option>');
                        $.each(data, function(key, value) {
                            $('#filter_sub_category').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    }
                });
            } else {
                $('#filter_sub_category').html('<option value="">All Sub Categories</option>');
            }
        });

        // Dependent Dropdown: Sub Category -> Sub Sub Category
        $('#filter_sub_category').change(function() {
            var sub_category_id = $(this).val();
            if (sub_category_id) {
                $.ajax({
                    url: "{{ url('/admin/get-sub-subcategory') }}/" + sub_category_id,
                    type: "GET",
                    success: function(data) {
                        $('#filter_sub_sub_category').empty();
                        $('#filter_sub_sub_category').append('<option value="">All Sub Sub Categories</option>');
                        $.each(data, function(key, value) {
                            $('#filter_sub_sub_category').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    }
                });
            } else {
                $('#filter_sub_sub_category').html('<option value="">All Sub Sub Categories</option>');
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

        $('body').on('change', '.changeManufacturer', function() {
            var id = $(this).data('id');
            var status = $(this).prop('checked') == true ? 1 : 0;
            $.ajax({
                type: "POST",
                url: "{{ route('admin.product.manufacturer-status') }}",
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

        // Manufacture Image Popup Preview
        $(document).on('click', '.btn-preview-mfg-img', function(e) {
            e.preventDefault();
            let mainImg = $(this).data('img');
            let title = $(this).data('title');
            let allImages = $(this).data('all-images');

            if (typeof allImages === 'string') {
                try {
                    allImages = JSON.parse(allImages);
                } catch(e) {
                    allImages = [mainImg];
                }
            }

            $('#mfgModalTitleText').text(title || 'Manufacture Blueprint');
            $('#mfgModalImage').attr('src', mainImg);
            $('#mfgModalDownloadBtn').attr('href', mainImg);

            let thumbsContainer = $('#mfgModalThumbs');
            thumbsContainer.empty();

            if (Array.isArray(allImages) && allImages.length > 1) {
                allImages.forEach(function(imgSrc) {
                    let activeClass = (imgSrc === mainImg) ? 'border-primary' : 'border-secondary';
                    let thumb = $('<img src="' + imgSrc + '" class="mfg-thumb-nav ' + activeClass + '" style="width: 52px; height: 52px; object-fit: contain; cursor: pointer; border: 2px solid; border-radius: 6px; background: #fff; padding: 2px;">');
                    thumbsContainer.append(thumb);
                });
                thumbsContainer.show();
            } else {
                thumbsContainer.hide();
            }

            if (typeof feather !== 'undefined') {
                feather.replace({ width: 14, height: 14 });
            }

            $('#manufactureImageModal').modal('show');
        });

        $(document).on('click', '.mfg-thumb-nav', function() {
            let src = $(this).attr('src');
            $('#mfgModalImage').attr('src', src);
            $('#mfgModalDownloadBtn').attr('href', src);
            $('.mfg-thumb-nav').removeClass('border-primary').addClass('border-secondary');
            $(this).removeClass('border-secondary').addClass('border-primary');
        });
    });
</script>
@endpush
