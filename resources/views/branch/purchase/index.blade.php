@extends('layouts.branch')
@section('title', 'Branch Purchases')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">{{ $isMainBranch ? 'Purchases (All Branches)' : 'Branch Purchases' }}</h2>
        <small class="text-muted">Manage stock purchases, record due payments, and track vendor balances</small>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
        <a href="{{ route('branch.purchase.vendor-history') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="file-text" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Vendor Due History</span>
        </a>
        @if(auth('branch')->user()->can('inventory_purchase.create'))
        <a href="{{ route('branch.purchase.create') }}" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Create Purchase</span>
        </a>
        @endif
    </div>
</div>

<!-- Summary KPI Cards (FieldOra stat-card style) -->
<div class="row match-height mb-2">
    <div class="col-md-4 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Purchased</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50" style="color: #111c38; font-weight: 700;">
                            ৳ <span id="summaryTotalAmount">0.00</span>
                        </h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Excl. Cancelled</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38;">
                        <i data-feather="shopping-bag"></i>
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
                        <span class="fieldora-stat-label d-block">Total Paid</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">
                            ৳ <span id="summaryPaidAmount">0.00</span>
                        </h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Paid to Vendors</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;">
                        <i data-feather="check-circle"></i>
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
                        <span class="fieldora-stat-label d-block">Total Due</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-danger" style="font-weight: 700;">
                            ৳ <span id="summaryDueAmount">0.00</span>
                        </h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Payable Balance</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;">
                        <i data-feather="alert-circle"></i>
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
            @if($isMainBranch)
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) request('branch_id') === (string) $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Purchase #</label>
                <input type="text" id="filter_purchase_number" class="form-control" placeholder="STK-PUR-...">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Vendor</label>
                <select id="filter_vendor_id" class="form-control select2">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ (string) request('vendor_id') === (string) $v->id ? 'selected' : '' }}>
                            {{ $v->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_purchase_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="confirm">Confirm</option>
                    <option value="received">Received</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">From Date</label>
                <input type="date" id="filter_date_from" class="form-control">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">To Date</label>
                <input type="date" id="filter_date_to" class="form-control">
            </div>
            <div class="col-md-2 col-12 form-group mb-1">
                <button type="button" id="resetPurchaseFilter" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Purchases Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="branchPurchasesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Purchase #</th>
                        @if($isMainBranch)
                        <th>Branch</th>
                        @endif
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Add Purchase Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="paymentForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Purchase Payment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="paymentPurchaseId">
                <div class="border rounded p-1 mb-1 bg-light">
                    <div><strong>Purchase #:</strong> <span id="modalPurchaseNumber"></span></div>
                    <div><strong>Vendor:</strong> <span id="modalVendorName"></span></div>
                    <div><strong>Remaining Due:</strong> <span class="text-danger font-weight-bold">৳<span id="modalDueAmount">0.00</span></span></div>
                </div>
                <div class="form-group">
                    <label>Payment Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="paymentAmount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Payment Date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" id="paymentDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="paymentMethod" class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label>Note</label>
                    <textarea name="note" id="paymentNote" class="form-control" rows="2" placeholder="Optional payment reference or note"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="savePaymentBtn" class="btn btn-success">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment History Modal -->
<div class="modal fade" id="paymentHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payment History — <span id="historyPurchaseNumber"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-1">
                    <div class="col-md-6"><strong>Vendor:</strong> <span id="historyVendorName">-</span></div>
                    <div class="col-md-6 text-md-right"><strong>Branch:</strong> <span id="historyBranchName">-</span></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4">Total: <strong>৳<span id="historyTotalAmount">0.00</span></strong></div>
                    <div class="col-4 text-success">Paid: <strong>৳<span id="historyPaidAmount">0.00</span></strong></div>
                    <div class="col-4 text-danger">Due: <strong>৳<span id="historyDueAmount">0.00</span></strong></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Recorded By</th>
                                <th>Note</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="paymentHistoryBody">
                            <tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var isMainBranch = @json($isMainBranch);
    var searchTimer = null;

    var columns = [
        { data: 'DT_RowIndex', orderable: false, searchable: false },
        { data: 'purchase_number', name: 'purchase_number' }
    ];
    if (isMainBranch) {
        columns.push({ data: 'branch_name', orderable: false, searchable: false });
    }
    columns = columns.concat([
        { data: 'purchase_date', name: 'purchase_date' },
        { data: 'vendor_name', orderable: false },
        { data: 'total_amount', name: 'total_amount', searchable: false },
        { data: 'paid_amount', name: 'paid_amount', searchable: false },
        { data: 'due_amount', name: 'due_amount', searchable: false },
        { data: 'status_badge', name: 'status', searchable: false },
        { data: 'action', orderable: false, searchable: false, className: 'text-right' }
    ]);

    var table = $('#branchPurchasesTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 15,
        ajax: {
            url: "{{ route('branch.purchase.index') }}",
            data: function(d) {
                if (isMainBranch) {
                    d.branch_id = $('#filter_branch_id').val();
                }
                d.purchase_number = $('#filter_purchase_number').val();
                d.vendor_id = $('#filter_vendor_id').val();
                d.status = $('#filter_purchase_status').val();
                d.date_from = $('#filter_date_from').val();
                d.date_to = $('#filter_date_to').val();
            }
        },
        columns: columns,
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#summaryTotalAmount').text(json.summary.total_amount);
                $('#summaryPaidAmount').text(json.summary.paid_amount);
                $('#summaryDueAmount').text(json.summary.due_amount);
            }
        }
    });

    $('#filter_branch_id, #filter_vendor_id, #filter_purchase_status, #filter_date_from, #filter_date_to').on('change', function() {
        table.ajax.reload();
    });

    $('#filter_purchase_number').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 300);
    });

    $('#resetPurchaseFilter').on('click', function() {
        $('#filter_purchase_number, #filter_date_from, #filter_date_to, #filter_purchase_status').val('');
        $('#filter_vendor_id').val('').trigger('change.select2');
        if (isMainBranch) {
            $('#filter_branch_id').val('').trigger('change.select2');
        }
        table.ajax.reload();
    });

    // Open Pay Modal
    $(document).on('click', '.payPurchaseBtn', function() {
        var id = $(this).data('id');
        var num = $(this).data('purchase-number');
        var vendor = $(this).data('vendor-name');
        var due = parseFloat($(this).data('due')) || 0;

        $('#paymentPurchaseId').val(id);
        $('#modalPurchaseNumber').text(num);
        $('#modalVendorName').text(vendor);
        $('#modalDueAmount').text(due.toFixed(2));
        $('#paymentAmount').attr('max', due.toFixed(2)).val(due.toFixed(2));
        $('#paymentNote').val('');
        $('#paymentModal').modal('show');
    });

    // Submit Payment
    $('#paymentForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#paymentPurchaseId').val();
        var url = "{{ url('branch/purchase') }}/" + id + "/payment";
        var btn = $('#savePaymentBtn');
        btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#paymentModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Payment added successfully.');
                table.ajax.reload(null, false);
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save payment.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            },
            complete: function() {
                btn.prop('disabled', false).text('Save Payment');
            }
        });
    });

    // Open Payment History Modal
    $(document).on('click', '.paymentHistoryBtn', function() {
        var id = $(this).data('id');
        var num = $(this).data('purchase-number');
        $('#historyPurchaseNumber').text(num);
        $('#paymentHistoryBody').html('<tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>');
        $('#paymentHistoryModal').modal('show');

        $.get("{{ url('branch/purchase') }}/" + id + "/payment-history", function(res) {
            $('#historyVendorName').text(res.vendor_name || '-');
            $('#historyBranchName').text(res.branch_name || '-');
            $('#historyTotalAmount').text(res.total_amount || '0.00');
            $('#historyPaidAmount').text(res.paid_amount || '0.00');
            $('#historyDueAmount').text(res.due_amount || '0.00');

            if (!res.payments || res.payments.length === 0) {
                $('#paymentHistoryBody').html('<tr><td colspan="6" class="text-center text-muted">No payment records found.</td></tr>');
                return;
            }
            var html = '';
            $.each(res.payments, function(i, p) {
                html += '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td>' + p.date + '</td>'
                    + '<td><span class="badge badge-light-primary">' + p.method + '</span></td>'
                    + '<td>' + (p.recorded_by || '-') + '</td>'
                    + '<td>' + (p.note || '-') + '</td>'
                    + '<td class="text-right font-weight-bold text-success">৳' + p.amount + '</td>'
                    + '</tr>';
            });
            $('#paymentHistoryBody').html(html);
        }).fail(function() {
            $('#paymentHistoryBody').html('<tr><td colspan="6" class="text-center text-danger">Failed to load payment history.</td></tr>');
        });
    });
});
</script>
@endpush
