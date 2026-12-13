@extends('layouts.admin')
@section('title', 'Create Product')

@push('styles')
<style>
    .gallery-item-wrapper {
        position: relative;
        display: inline-block;
        margin: 6px;
        vertical-align: top;
    }
    .gallery-item-wrapper img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #d8d6de;
        background-color: #fff;
        padding: 2px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        transition: all 0.2s ease;
    }
    .gallery-item-wrapper:hover img {
        border-color: #ea5455;
    }
    .gallery-remove-btn {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 20px;
        height: 20px;
        background: #ea5455;
        color: #ffffff !important;
        border: 2px solid #ffffff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: bold;
        line-height: 1;
        cursor: pointer;
        box-shadow: 0 2px 5px rgba(0,0,0,0.25);
        transition: transform 0.15s ease, background-color 0.15s ease;
        padding: 0;
        z-index: 5;
    }
    .gallery-remove-btn:hover {
        background: #c5292a;
        transform: scale(1.15);
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom p-1">
                <h4 class="card-title">Add New Product</h4>
            </div>
            <div class="card-body pt-2">
                <form id="productForm" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="name">Product Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Product Name" required>
                                <span class="text-danger error-text name_error"></span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="model_no">Model No</label>
                                <input type="text" name="model_no" id="model_no" class="form-control" placeholder="Model No">
                                <span class="text-danger error-text model_no_error"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="category_id">Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="category_id" class="form-control select2" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <span class="text-danger error-text category_id_error"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sub_category_id">Sub Category</label>
                                <select name="sub_category_id" id="sub_category_id" class="form-control select2">
                                    <option value="">Select Sub Category</option>
                                </select>
                                <span class="text-danger error-text sub_category_id_error"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sub_sub_category_id">Sub Sub Category</label>
                                <select name="sub_sub_category_id" id="sub_sub_category_id" class="form-control select2">
                                    <option value="">Select Sub Sub Category</option>
                                </select>
                                <span class="text-danger error-text sub_sub_category_id_error"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="unit_id">Unit</label>
                                <select name="unit_id" id="unit_id" class="form-control select2">
                                    <option value="">Select Unit</option>
                                    @foreach($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="stock">Product Stock</label>
                                <input type="number" name="stock" id="stock" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="selling_price">Selling Price (৳) <span class="text-danger selling-price-required">*</span></label>
                                <input type="number" step="0.01" name="selling_price" id="selling_price" class="form-control" placeholder="Leave empty for a recipe product">
                                <small class="text-muted">Recipe products can leave this empty. Body and finishing prices are set in the recipe.</small>
                                <span class="text-danger error-text selling_price_error"></span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="cost_price">Cost Price (৳) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="cost_price" id="cost_price" class="form-control" value="0" required>
                                <span class="text-danger error-text cost_price_error"></span>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="discount_type">Discount Type</label>
                                <select name="discount_type" id="discount_type" class="form-control">
                                    <option value="">No Discount</option>
                                    <option value="percent">Percentage (%)</option>
                                    <option value="amount">Fixed Amount</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="discount_amount">Discount</label>
                                <input type="number" step="0.01" name="discount_amount" id="discount_amount" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="max_order_qty">Max Order Quantity</label>
                                <input type="number" name="max_order_qty" id="max_order_qty" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mt-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" name="is_featured" id="is_featured" value="1">
                                            <label class="custom-control-label" for="is_featured">Is Featured?</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mt-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" name="is_manufacturer" id="is_manufacturer" value="1">
                                            <label class="custom-control-label" for="is_manufacturer">Is Manufacturer Product?</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group mt-2 mb-0">
                                <label class="d-block">Show Dealer</label>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" name="dealer_show" id="dealer_show" value="1" checked>
                                    <label class="custom-control-label" for="dealer_show">Active</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group mt-2 mb-0">
                                <label class="d-block">Show Customer</label>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" name="customer_show" id="customer_show" value="1" checked>
                                    <label class="custom-control-label" for="customer_show">Active</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group">
                                <label for="short_description">Short Description</label>
                                <textarea name="short_description" id="short_description" class="form-control editor" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="featured_image">Featured Image (One)</label>
                                <input type="file" name="featured_image" id="featured_image" class="form-control imageInput" accept="image/*">
                                <div class="mt-1">
                                    <div class="gallery-item-wrapper featured-preview-wrapper">
                                        <img src="{{ asset('images/no-image.png') }}" class="img-thumbnail imagePreview" data-default="{{ asset('images/no-image.png') }}" alt="Featured preview">
                                        <button type="button" class="gallery-remove-btn remove-featured-image d-none" title="Remove image">&times;</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gallery">Additional Images (Multiple)</label>
                                <input type="file" name="gallery[]" id="gallery" class="form-control" accept="image/*" multiple>
                                <div id="galleryPreview" class="mt-1 d-flex flex-wrap"></div>
                            </div>
                        </div>

                        <div class="col-md-6 mt-2">
                            <h5>Product Attributes</h5>
                            <hr>
                            <div id="attributeSection">
                                @foreach($attributes as $attribute)
                                <div class="row align-items-center mb-1">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input attr-check" name="attributes_id[]" id="attr_{{ $attribute->id }}" value="{{ $attribute->id }}">
                                            <label class="custom-control-label" for="attr_{{ $attribute->id }}">{{ $attribute->name }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <input type="text" name="attribute_values[]" class="form-control attr-val" placeholder="{{ $attribute->name }} Value" disabled>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-6 mt-2">
                            <h5>Product Variations</h5>
                            <hr>
                            <div id="variationSection">
                                @foreach($variations as $variation)
                                <div class="row align-items-center mb-1">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input variation-check" id="var_{{ $variation->id }}" value="{{ $variation->id }}">
                                            <label class="custom-control-label" for="var_{{ $variation->id }}">{{ $variation->name }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <select name="variation_values[{{ $variation->id }}][]" class="form-control select2 variation-val" multiple disabled>
                                            @foreach($variation->variationValues as $val)
                                                <option value="{{ $val->id }}">{{ $val->value }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-12 mt-2" id="product-recipe-section" style="display:none;">
                            <div class="card border">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0">Product Recipe</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted mb-1">Body Charge and Finishing Charge are used to calculate this product’s manufacture price.</p>
                                    <div class="row">
                                        @include('admin.partials.product-recipe-fields', [
                                            'raw_material' => $raw_material,
                                            'recipe' => null,
                                        ])
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary" id="saveBtn">Save Product</button>
                            <a href="{{ route('admin.product.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
    $(document).ready(function() {
        CKEDITOR.config.versionCheck = false;
        CKEDITOR.replace('short_description');
        $('.select2').select2({
            placeholder: 'Select an option'
        });

        function toggleRecipeSection() {
            let on = $('#is_manufacturer').is(':checked');
            $('#product-recipe-section').toggle(on);
            $('#selling_price').prop('required', !on);
            $('.selling-price-required').toggle(!on);
            if (on) {
                if (window.ensureRawMaterialSelect) {
                    window.ensureRawMaterialSelect();
                }
                if (window.calculateProductPricing) {
                    window.calculateProductPricing();
                }
            }
        }

        $('#is_manufacturer').on('change', toggleRecipeSection);
        toggleRecipeSection();

        // Fetch subcategories
        $('#category_id').on('change', function() {
            let category_id = $(this).val();
            $('#sub_sub_category_id').empty().append('<option value="">Select Sub Sub Category</option>');
            if (category_id) {
                $.ajax({
                    url: "{{ url('admin/get-subcategory') }}/" + category_id,
                    type: "GET",
                    success: function(data) {
                        $('#sub_category_id').empty();
                        $('#sub_category_id').append('<option value="">Select Sub Category</option>');
                        $.each(data, function(key, value) {
                            $('#sub_category_id').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    }
                });
            } else {
                $('#sub_category_id').empty().append('<option value="">Select Sub Category</option>');
            }
        });

        // Fetch sub-subcategories
        $('#sub_category_id').on('change', function() {
            let sub_category_id = $(this).val();
            if (sub_category_id) {
                $.ajax({
                    url: "{{ url('admin/get-sub-subcategory') }}/" + sub_category_id,
                    type: "GET",
                    success: function(data) {
                        $('#sub_sub_category_id').empty();
                        $('#sub_sub_category_id').append('<option value="">Select Sub Sub Category</option>');
                        $.each(data, function(key, value) {
                            $('#sub_sub_category_id').append('<option value="' + value.id + '">' + value.name + '</option>');
                        });
                    }
                });
            } else {
                $('#sub_sub_category_id').empty().append('<option value="">Select Sub Sub Category</option>');
            }
        });

        // Attribute toggle
        $('.attr-check').on('change', function() {
            let valInput = $(this).closest('.row').find('.attr-val');
            if ($(this).is(':checked')) {
                valInput.prop('disabled', false).attr('required', true);
            } else {
                valInput.prop('disabled', true).attr('required', false).val('');
            }
        });

        // Variation toggle
        $('.variation-check').on('change', function() {
            let valInput = $(this).closest('.row').find('.variation-val');
            if ($(this).is(':checked')) {
                valInput.prop('disabled', false).attr('required', true);
            } else {
                valInput.prop('disabled', true).attr('required', false).val(null).trigger('change');
            }
        });

        // Image previews
        $('.imageInput').on('change', function(){
            if (!this.files || !this.files[0]) {
                return;
            }
            let group = $(this).closest('.form-group');
            let preview = group.find('.imagePreview');
            let removeBtn = group.find('.remove-featured-image');
            let reader = new FileReader();
            reader.onload = (e) => {
                preview.attr('src', e.target.result);
                removeBtn.removeClass('d-none');
            };
            reader.readAsDataURL(this.files[0]);
        });

        $(document).on('click', '.remove-featured-image', function(e) {
            e.preventDefault();
            let group = $(this).closest('.form-group');
            let input = group.find('.imageInput');
            let preview = group.find('.imagePreview');
            input.val('');
            preview.attr('src', preview.data('default'));
            $(this).addClass('d-none');
        });

        let galleryFiles = [];
        $('#gallery').on('change', function() {
            if (this.files && this.files.length > 0) {
                Array.from(this.files).forEach(file => {
                    const exists = galleryFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
                    if (!exists) {
                        galleryFiles.push(file);
                    }
                });
                renderGalleryPreviews();
            }
        });

        function renderGalleryPreviews() {
            $('#galleryPreview').empty();
            try {
                const dt = new DataTransfer();
                galleryFiles.forEach(file => dt.items.add(file));
                const inputEl = document.getElementById('gallery');
                if (inputEl) {
                    inputEl.files = dt.files;
                }
            } catch(e) {}

            galleryFiles.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const itemHtml = `
                        <div class="gallery-item-wrapper" data-index="${index}">
                            <img src="${e.target.result}" class="img-thumbnail" alt="preview">
                            <button type="button" class="gallery-remove-btn remove-gallery-file" data-index="${index}" title="Remove image">&times;</button>
                        </div>`;
                    $('#galleryPreview').append(itemHtml);
                };
                reader.readAsDataURL(file);
            });
        }

        $(document).on('click', '.remove-gallery-file', function(e) {
            e.preventDefault();
            const index = parseInt($(this).data('index'));
            if (!isNaN(index) && index >= 0 && index < galleryFiles.length) {
                galleryFiles.splice(index, 1);
                renderGalleryPreviews();
            }
        });

        // Form Submission
        $('#productForm').on('submit', function(e) {
            e.preventDefault();
            if ($('#is_manufacturer').is(':checked') && window.autoAdjustCustomerProfit) {
                window.autoAdjustCustomerProfit();
            }
            // Sync CKEditor data
            for (instance in CKEDITOR.instances) {
                CKEDITOR.instances[instance].updateElement();
            }
            $('#saveBtn').text('Saving...').attr('disabled', true);
            $('.error-text').text('');

            let formData = new FormData(this);
            formData.delete('gallery[]');
            galleryFiles.forEach(f => formData.append('gallery[]', f));

            $.ajax({
                url: "{{ route('admin.product.store') }}",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    toastr.success(data.success);
                    setTimeout(() => {
                        window.location.href = "{{ route('admin.product.index') }}";
                    }, 1000);
                },
                error: function(data) {
                    $('#saveBtn').text('Save Product').attr('disabled', false);
                    if (data.status === 422) {
                        let errors = data.responseJSON.errors;
                        $.each(errors, function(prefix, val) {
                            $('span.' + prefix + '_error').text(val[0]);
                        });
                    } else {
                        toastr.error('Something went wrong!');
                    }
                }
            });
        });
    });
</script>
@endpush
