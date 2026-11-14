@extends('layouts.admin')
@section('title', 'Sub Sub Categories')
@section('content')
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header border-bottom p-1">
                <h4 class="card-title" id="formTitle">Add Sub Sub Category</h4>
            </div>
            <div class="card-body pt-2">
                <form id="subSubCategoryForm">
                    @csrf
                    <input type="hidden" name="sub_sub_category_id" id="sub_sub_category_id">
                    
                    <div class="form-group">
                        <label for="category_id_select">Category <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id_select" class="form-control" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <span class="text-danger error-text category_id_error"></span>
                    </div>

                    <div class="form-group">
                        <label for="sub_category_id_select">Sub Category <span class="text-danger">*</span></label>
                        <select name="sub_category_id" id="sub_category_id_select" class="form-control" required>
                            <option value="">Select Sub Category</option>
                        </select>
                        <span class="text-danger error-text sub_category_id_error"></span>
                    </div>

                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Sub Sub Category Name" required>
                        <span class="text-danger error-text name_error"></span>
                    </div>

                    <div class="form-group">
                        <label for="imageInput">Image</label>
                        <input type="file" name="image" id="imageInput" class="form-control" accept="image/*">
                        <span class="text-danger error-text image_error"></span>
                        <div class="mt-1">
                            <img id="imagePreview" src="{{ asset('images/no-image.png') }}" width="100" class="img-thumbnail" alt="">
                        </div>
                    </div>

                    <div class="mt-2">
                        @canany(['sub_sub_category.create', 'sub_sub_category.edit'])
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
                        <button type="button" class="btn btn-outline-secondary d-none" id="cancelBtn">Cancel</button>
                        @endcanany
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header border-bottom p-1 d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Sub Sub Category List</h4>
                @include('admin.partials.show_deleted_button', ['route' => route('admin.sub-sub-category.trash'), 'permission' => 'sub_sub_category.deleted-list'])
            </div>
            <div class="card-body table-responsive pt-2">
                <table id="subSubCategoryTable" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Image</th>
                            <th>Category</th>
                            <th>Sub Category</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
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

        var table = $('#subSubCategoryTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('admin.sub-sub-category.index') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'image', name: 'image', orderable: false, searchable: false},
                {data: 'category', name: 'category'},
                {data: 'sub_category', name: 'sub_category'},
                {data: 'name', name: 'name'},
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

        // Load sub-categories when category changes
        function loadSubCategories(categoryId, selectedSubId, callback) {
            var $subSelect = $('#sub_category_id_select');
            $subSelect.html('<option value="">Loading...</option>');

            if (!categoryId) {
                $subSelect.html('<option value="">Select Sub Category</option>');
                if (callback) callback();
                return;
            }

            $.ajax({
                url: "{{ url('admin/sub-sub-category/get-sub-categories') }}/" + categoryId,
                type: "GET",
                success: function (data) {
                    $subSelect.html('<option value="">Select Sub Category</option>');
                    $.each(data, function (key, value) {
                        var isSelected = (selectedSubId && selectedSubId == value.id) ? 'selected' : '';
                        $subSelect.append('<option value="' + value.id + '" ' + isSelected + '>' + value.name + '</option>');
                    });
                    if (callback) callback();
                },
                error: function () {
                    $subSelect.html('<option value="">Select Sub Category</option>');
                    if (callback) callback();
                }
            });
        }

        $('#category_id_select').on('change', function () {
            loadSubCategories($(this).val(), null);
        });

        // Image preview
        $('#imageInput').on('change', function () {
            let reader = new FileReader();
            reader.onload = (e) => {
                $('#imagePreview').attr('src', e.target.result);
            }
            if (this.files[0]) {
                reader.readAsDataURL(this.files[0]);
            }
        });

        // Form submit (Store / Update)
        $('#subSubCategoryForm').on('submit', function (e) {
            e.preventDefault();
            $('.error-text').text('');

            var id = $('#sub_sub_category_id').val();
            var url = id ? "{{ url('admin/sub-sub-category') }}/" + id : "{{ route('admin.sub-sub-category.store') }}";

            var formData = new FormData(this);
            if (id) {
                formData.append('_method', 'PUT');
            }

            $('#saveBtn').text('Saving...').attr('disabled', true);

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    $('#subSubCategoryForm').trigger("reset");
                    $('#sub_sub_category_id').val('');
                    $('#formTitle').text('Add Sub Sub Category');
                    $('#saveBtn').text('Save').attr('disabled', false);
                    $('#cancelBtn').addClass('d-none');
                    $('#imagePreview').attr('src', "{{ asset('images/no-image.png') }}");
                    $('#sub_category_id_select').html('<option value="">Select Sub Category</option>');
                    table.draw();
                    toastr.success(data.success);
                },
                error: function (data) {
                    $('#saveBtn').text('Save').attr('disabled', false);
                    if (data.status === 422) {
                        let errors = data.responseJSON.errors;
                        $.each(errors, function (prefix, val) {
                            $('span.' + prefix + '_error').text(val[0]);
                        });
                    }
                }
            });
        });

        // Edit button
        $('body').on('click', '.editSubSubCategory', function () {
            var id = $(this).data('id');
            $.get("{{ url('admin/sub-sub-category') }}/" + id + '/edit', function (data) {
                $('#formTitle').text('Edit Sub Sub Category');
                $('#saveBtn').text('Update');
                $('#cancelBtn').removeClass('d-none');
                $('#sub_sub_category_id').val(data.id);
                $('#category_id_select').val(data.category_id);
                loadSubCategories(data.category_id, data.sub_category_id);
                $('#name').val(data.name);
                $('#imagePreview').attr('src', data.image_url);
            });
        });

        // Cancel button
        $('#cancelBtn').on('click', function () {
            $('#subSubCategoryForm').trigger("reset");
            $('#sub_sub_category_id').val('');
            $('#formTitle').text('Add Sub Sub Category');
            $('#saveBtn').text('Save');
            $(this).addClass('d-none');
            $('.error-text').text('');
            $('#imagePreview').attr('src', "{{ asset('images/no-image.png') }}");
            $('#sub_category_id_select').html('<option value="">Select Sub Category</option>');
        });

        // Delete button
        $('body').on('click', '.deleteSubSubCategory', function () {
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
                        url: "{{ url('admin/sub-sub-category') }}/" + id,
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

        // Status change switch
        $('body').on('change', '.changeStatus', function () {
            var id = $(this).data('id');
            var status = $(this).prop('checked') == true ? 1 : 0;
            $.ajax({
                type: "POST",
                url: "{{ route('admin.sub_sub_category.status') }}",
                data: { 'id': id, 'status': status },
                success: function (data) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: data.success,
                        timer: 2000,
                        showConfirmButton: false,
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
