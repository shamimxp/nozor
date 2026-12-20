@extends('layouts.branch')
@section('title', 'New Stock Request')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Create Stock Transfer Request</h2>
    <a href="{{ route('branch.stock-transfer.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

@if($errors->any())
<div class="alert alert-danger p-1"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.stock-transfer.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Request Stock From Branch <span class="text-danger">*</span></label>
                    <select name="from_branch_id" id="from_branch_id" class="form-control" required>
                        <option value="">-- Select Supplying Branch --</option>
                        @foreach($sourceBranches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }}){{ $b->is_main ? ' - Main Branch' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>Request Note</label>
                    <input type="text" name="request_note" class="form-control" value="{{ old('request_note') }}">
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap: 8px;">
                <h5 class="mb-0">Products</h5>
                <button type="button" id="addRowBtn" class="btn btn-sm btn-outline-primary">+ Add Product</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="transferItemsTable">
                    <thead>
                        <tr>
                            <th style="width:55%">Product</th>
                            <th style="width:20%">Available in Source</th>
                            <th style="width:15%">Requested Qty</th>
                            <th style="width:10%">Remove</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary mt-2">Submit Request (Pending)</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    let sourceProducts = [];
    let rowIdx = 0;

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
        const $row = $(`
            <tr>
                <td><select name="items[${idx}][product_id]" class="form-control select2 product-select" required>${buildOptions()}</select></td>
                <td class="align-middle"><span class="badge badge-light-info source-stock-val">-</span></td>
                <td><input type="number" step="0.01" min="0.01" name="items[${idx}][requested_qty]" class="form-control" required value="1"></td>
                <td class="align-middle text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
            </tr>
        `);
        $('#transferItemsTable tbody').append($row);
        if (window.initBranchSelect2) {
            window.initBranchSelect2($row);
        }
    }

    $('#from_branch_id').on('change', function() {
        const fromId = $(this).val();
        $('#transferItemsTable tbody').empty();
        sourceProducts = [];
        if (!fromId) return;
        $.get("{{ route('branch.stock-transfer.source-products', ':id') }}".replace(':id', fromId), function(res) {
            sourceProducts = res.products || [];
            addRow();
        });
    });

    $('#addRowBtn').on('click', function() {
        if (!$('#from_branch_id').val()) { if (window.toastr) toastr.warning('Select a supplying branch first.'); return; }
        addRow();
    });

    $(document).on('change', '.product-select', function() {
        const stock = $(this).find(':selected').data('stock');
        $(this).closest('tr').find('.source-stock-val').text(stock !== undefined ? stock : '-');
    });

    $(document).on('click', '.remove-row', function() { $(this).closest('tr').remove(); });
})();
</script>
@endpush
