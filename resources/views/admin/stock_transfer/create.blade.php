@extends('layouts.admin')
@section('title', 'New Stock Transfer Request')
@section('content-header-right')
    <a href="{{ route('admin.stock-transfer.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
@endsection
@section('content')

@if($errors->any())
<div class="alert alert-danger p-1"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.stock-transfer.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>From Branch (Supplying Branch) <span class="text-danger">*</span></label>
                    <select name="from_branch_id" id="from_branch_id" class="form-control select2" required>
                        <option value="">-- Select Source Branch --</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>To Branch (Requesting Branch) <span class="text-danger">*</span></label>
                    <select name="to_branch_id" id="to_branch_id" class="form-control select2" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $b->id == $mainBranchId ? 'selected' : '' }}>{{ $b->name }} ({{ $b->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Request Note</label>
                    <input type="text" name="request_note" class="form-control" value="{{ old('request_note') }}" placeholder="Optional note">
                </div>
            </div>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h5 class="mb-0">Requested Products</h5>
                <button type="button" id="addRowBtn" class="btn btn-sm btn-outline-primary">+ Add Product</button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered" id="transferItemsTable">
                    <thead>
                        <tr>
                            <th style="width: 55%">Product</th>
                            <th style="width: 20%">Source Stock</th>
                            <th style="width: 15%">Requested Qty</th>
                            <th style="width: 10%">Remove</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <button type="submit" class="btn btn-primary mt-2">Submit Stock Request (Pending)</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    let sourceProducts = [];
    let rowIdx = 0;

    function formatProductOpt(option) {
        if (!option.id) return option.text;
        const img = $(option.element).data('image');
        if (!img) return option.text;
        const fallback = "{{ asset('images/no-image.png') }}";
        return $(`<span class="d-inline-flex align-items-center" style="gap:8px;"><img src="${img}" onerror="this.src='${fallback}'" style="width:28px;height:28px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;flex-shrink:0;" /><span>${$('<div>').text(option.text).html()}</span></span>`);
    }

    function buildOptions() {
        let opts = '<option value="">-- Select Product --</option>';
        sourceProducts.forEach(p => {
            const img = p.image || "{{ asset('images/no-image.png') }}";
            opts += `<option value="${p.id}" data-stock="${p.stock}" data-image="${img}">${p.name} ${p.sku ? '(' + p.sku + ')' : ''} [Stock: ${p.stock}]</option>`;
        });
        return opts;
    }

    function addRow() {
        const idx = rowIdx++;
        const $tr = $(`
            <tr>
                <td>
                    <select name="items[${idx}][product_id]" class="form-control select2 product-select" required>
                        ${buildOptions()}
                    </select>
                </td>
                <td class="align-middle"><span class="badge badge-light-info source-stock-val">-</span></td>
                <td><input type="number" step="0.01" min="0.01" name="items[${idx}][requested_qty]" class="form-control" required value="1"></td>
                <td class="align-middle text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
            </tr>
        `);
        $('#transferItemsTable tbody').append($tr);
        if ($.fn.select2) {
            $tr.find('.product-select').select2({
                width: '100%',
                templateResult: formatProductOpt,
                templateSelection: formatProductOpt,
                escapeMarkup: m => m
            });
        }
    }

    $('#from_branch_id').on('change', function() {
        const fromId = $(this).val();
        $('#transferItemsTable tbody').empty();
        sourceProducts = [];
        if (!fromId) return;

        $.get("{{ route('admin.stock-transfer.source-products', ':id') }}".replace(':id', fromId), function(res) {
            sourceProducts = res.products || [];
            addRow();
        });
    });

    $('#addRowBtn').on('click', function() {
        if (!$('#from_branch_id').val()) {
            if (window.toastr) toastr.warning('Please select a Source Branch first.');
            return;
        }
        addRow();
    });

    $(document).on('change', '.product-select', function() {
        const stock = $(this).find(':selected').data('stock');
        $(this).closest('tr').find('.source-stock-val').text(stock !== undefined ? stock : '-');
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
})();
</script>
@endpush
