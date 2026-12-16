@extends('layouts.branch')
@section('title', 'Create Branch Purchase')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Create Branch Purchase</h2>
    <a href="{{ route('branch.purchase.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

@if($errors->any())
<div class="alert alert-danger p-1"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

@php
    $productOptionsHtml = '<option value="">-- Select Product --</option>';
    foreach ($products as $p) {
        $img = $p->featured_image
            ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
            : asset('images/no-image.png');
        $label = e($p->name . ($p->model_no ? " ({$p->model_no})" : ''));
        $cost = (float) ($p->cost_price ?? 0);
        $productOptionsHtml .= '<option value="' . $p->id . '" data-image="' . e($img) . '" data-cost="' . $cost . '">' . $label . '</option>';
    }
@endphp

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.purchase.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Vendor <span class="text-danger">*</span></label>
                    <select name="vendor_id" class="form-control select2" required>
                        <option value="">-- Select Vendor --</option>
                        @foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Paid Amount</label>
                    <input type="number" step="0.01" min="0" name="paid_amount" class="form-control" value="0">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-1">
                <h5 class="mb-0">Purchase Items</h5>
                <button type="button" id="addPurchaseRow" class="btn btn-sm btn-outline-primary">+ Add Item</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="purchaseItemsTable">
                    <thead>
                        <tr><th style="width:50%">Product</th><th style="width:18%">Qty</th><th style="width:22%">Unit Cost</th><th style="width:10%">Remove</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="items[0][product_id]" class="form-control select2 purchase-product-select" required>
                                    {!! $productOptionsHtml !!}
                                </select>
                            </td>
                            <td><input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="form-control" value="1" required></td>
                            <td><input type="number" step="0.01" min="0" name="items[0][unit_cost]" class="form-control purchase-unit-cost" value="0" required></td>
                            <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-prow">&times;</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="form-group mt-1">
                <label>Note</label>
                <input type="text" name="note" class="form-control" placeholder="Optional purchase note">
            </div>
            <button type="submit" class="btn btn-primary">Save Purchase (Pending Receive)</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
let pIdx = 1;
const productOptions = @json($productOptionsHtml);

$('#addPurchaseRow').on('click', function() {
    const idx = pIdx++;
    const $row = $(`
        <tr>
            <td><select name="items[${idx}][product_id]" class="form-control select2 purchase-product-select" required>${productOptions}</select></td>
            <td><input type="number" step="0.01" min="0.01" name="items[${idx}][quantity]" class="form-control" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" class="form-control purchase-unit-cost" value="0" required></td>
            <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-prow">&times;</button></td>
        </tr>
    `);
    $('#purchaseItemsTable tbody').append($row);
    if (window.initBranchSelect2) {
        window.initBranchSelect2($row);
    }
});

$(document).on('change', '.purchase-product-select', function() {
    const cost = $(this).find(':selected').data('cost');
    if (cost !== undefined) {
        const $costInput = $(this).closest('tr').find('.purchase-unit-cost');
        if (parseFloat($costInput.val()) === 0 || $costInput.val() === '') {
            $costInput.val(cost);
        }
    }
});

$(document).on('click', '.remove-prow', function() {
    $(this).closest('tr').remove();
});
</script>
@endpush
