@extends('layouts.admin')
@section('title', 'Dealer Yearly Incentives')

@section('breadcrumb')
    <h2 class="content-header-title float-left mb-0">Dealer Yearly Incentives</h2>
    <div class="breadcrumb-wrapper">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.dealer-wallets.index') }}">Dealer Wallets</a></li>
            <li class="breadcrumb-item active">Dealer Incentives</li>
        </ol>
    </div>
@endsection

@section('content-header-right')
    @can('dealer_incentive.create')
    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createIncentiveModal">
        <i data-feather="award" class="mr-25"></i> Create Yearly Incentive
    </button>
    @endcan
@endsection

@section('content')

<!-- 4 Summary KPI Cards -->
<div class="row match-height">
    <div class="col-xl-3 col-sm-6 col-12 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <span class="fieldora-stat-label">Total Credited Incentives</span>
                <h3 class="mt-50 mb-25 font-weight-bold text-success">৳ {{ number_format($stats['totalCreditedAmount'], 2) }}</h3>
                <small class="text-muted">{{ $stats['totalCreditedCount'] }} credited payouts</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <span class="fieldora-stat-label">Pending Approval</span>
                <h3 class="mt-50 mb-25 font-weight-bold text-warning">৳ {{ number_format($stats['pendingAmount'], 2) }}</h3>
                <small class="text-muted">{{ $stats['pendingCount'] }} awaiting credit</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <span class="fieldora-stat-label">{{ $currentYear }} Credited</span>
                <h3 class="mt-50 mb-25 font-weight-bold" style="color: #111c38;">৳ {{ number_format($stats['thisYearCredited'], 2) }}</h3>
                <small class="text-muted">Current calendar year</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <span class="fieldora-stat-label">Rewarded Dealers</span>
                <h3 class="mt-50 mb-25 font-weight-bold text-primary">{{ number_format($stats['dealersRewarded']) }}</h3>
                <small class="text-muted">1 incentive per dealer/year</small>
            </div>
        </div>
    </div>
</div>

<!-- Filters + History Table -->
<div class="card shadow-sm border-0">
    <div class="card-header border-bottom pb-1">
        <div>
            <h4 class="card-title mb-0">Incentive History &amp; Approvals</h4>
            <small class="text-muted">Base Buy Amount = Delivered Net Product Value (excluding carrying charge &amp; approved returns) for the selected year</small>
        </div>
    </div>

    <!-- Dedicated Responsive Filter Bar (4x2 Balanced Grid) -->
    <div class="card-body border-bottom pt-2 pb-1">
        <form id="incentiveFilterForm">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">Incentive #</label>
                    <input type="text" id="filter_incentive_no" class="form-control" placeholder="e.g. INC-2026-0001">
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">Dealer</label>
                    <select id="filter_dealer" class="form-control select2" style="width: 100%;">
                        <option value="">All Dealers</option>
                        @foreach($dealers as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}{{ $d->shop_name ? ' (' . $d->shop_name . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">Year</label>
                    <select id="filter_year" class="form-control">
                        <option value="">All Years</option>
                        @foreach($years as $yr)
                            <option value="{{ $yr }}">{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">Incentive Type</label>
                    <select id="filter_type" class="form-control">
                        <option value="">All Types</option>
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed (৳)</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">Status</label>
                    <select id="filter_status" class="form-control">
                        <option value="">All Status</option>
                        <option value="pending">Pending Approval</option>
                        <option value="credited">Credited</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">From Date</label>
                    <input type="date" id="filter_start_date" class="form-control">
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                    <label class="small font-weight-bold mb-25">To Date</label>
                    <input type="date" id="filter_end_date" class="form-control">
                </div>
                <div class="col-lg-3 col-md-6 col-12 form-group mb-1 d-flex flex-column justify-content-end">
                    <label class="small font-weight-bold mb-25 d-none d-md-block">&nbsp;</label>
                    <div class="d-flex" style="gap: 8px;">
                        <button type="button" id="applyFilterBtn" class="btn btn-primary flex-fill d-inline-flex align-items-center justify-content-center text-nowrap" style="height: 38px;">
                            <i data-feather="filter" style="width: 14px; height: 14px;" class="mr-50"></i> Filter
                        </button>
                        <button type="button" id="resetFilterBtn" class="btn btn-outline-secondary flex-fill d-inline-flex align-items-center justify-content-center text-nowrap" style="height: 38px;">
                            <i data-feather="rotate-ccw" style="width: 14px; height: 14px;" class="mr-50"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="card-body table-responsive pt-2">
        <table id="dealerIncentivesTable" class="table table-bordered table-hover w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Incentive #</th>
                    <th>Dealer</th>
                    <th>Year</th>
                    <th>Net Buy Amount</th>
                    <th>Rule</th>
                    <th>Incentive</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Create Yearly Incentive Modal -->
@can('dealer_incentive.create')
<div class="modal fade" id="createIncentiveModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.dealer-incentives.store') }}" method="POST" id="createIncentiveForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Create Yearly Dealer Incentive (Pending Approval)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label class="font-weight-bold">Select Dealer <span class="text-danger">*</span></label>
                            <select name="dealer_id" id="modal_dealer_id" class="form-control select2" required>
                                <option value="">-- Choose Dealer --</option>
                                @foreach($dealers as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }}{{ $d->shop_name ? ' — ' . $d->shop_name : '' }} ({{ $d->phone }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Incentive Year <span class="text-danger">*</span></label>
                            <select name="incentive_year" id="modal_incentive_year" class="form-control" required>
                                @foreach($years as $yr)
                                    <option value="{{ $yr }}" {{ $yr === $currentYear ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Live Yearly Net Product Value Breakdown -->
                    <div id="yearlyPreviewBox" class="border rounded p-1 mb-2" style="background: #FDFAF5; border-color: #efeae2 !important; display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong style="color: #111c38;">Yearly Eligible Buy Breakdown (<span id="pv_year"></span>)</strong>
                            <span class="badge badge-light-primary"><span id="pv_orders">0</span> Delivered Orders</span>
                        </div>
                        <div class="row text-center">
                            <div class="col-6 col-md-3 mb-50">
                                <small class="text-muted d-block">Gross Product Value</small>
                                <strong id="pv_gross">৳0.00</strong>
                            </div>
                            <div class="col-6 col-md-3 mb-50">
                                <small class="text-muted d-block">Carrying (Excluded)</small>
                                <span class="text-muted" id="pv_carrying">৳0.00</span>
                            </div>
                            <div class="col-6 col-md-3 mb-50">
                                <small class="text-muted d-block">Approved Returns</small>
                                <strong class="text-danger" id="pv_returns">-৳0.00</strong>
                            </div>
                            <div class="col-6 col-md-3 mb-50">
                                <small class="text-muted d-block">Net Eligible Amount</small>
                                <strong class="text-success" style="font-size: 1.05rem;" id="pv_net">৳0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div id="duplicateWarningBox" class="alert alert-danger p-1 mb-2" style="display: none;"></div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Incentive Type <span class="text-danger">*</span></label>
                            <select name="incentive_type" id="modal_incentive_type" class="form-control" required>
                                <option value="percentage">Percentage (%) of Net Buy Amount</option>
                                <option value="fixed">Fixed Amount (৳)</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold" id="modal_value_label">Percentage (%) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="incentive_value" id="modal_incentive_value" class="form-control" placeholder="e.g. 2.5" required>
                        </div>
                    </div>

                    <!-- Live Calculated Payout Preview -->
                    <div class="alert alert-info p-1 mb-2 d-flex justify-content-between align-items-center">
                        <span><strong>Estimated Incentive to Credit:</strong> <small class="d-block">Saved as Pending first; credited to wallet &amp; FIFO-settled upon approval.</small></span>
                        <span class="h4 mb-0 font-weight-bold text-primary" id="pv_calculated">৳0.00</span>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Note / Remarks (Optional)</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="e.g. Annual sales target achievement bonus"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveIncentiveBtn">Save as Pending Incentive</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
$(function () {
    var currentNetBuy = 0;
    var hasDuplicate = false;

    var table = $('#dealerIncentivesTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 15,
        ajax: {
            url: "{{ route('admin.dealer-incentives.index') }}",
            data: function (d) {
                d.incentive_no = $('#filter_incentive_no').val();
                d.incentive_year = $('#filter_year').val();
                d.dealer_id = $('#filter_dealer').val();
                d.incentive_type = $('#filter_type').val();
                d.status = $('#filter_status').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'incentive_no', name: 'incentive_no' },
            { data: 'dealer_info', orderable: false, searchable: false },
            { data: 'incentive_year', name: 'incentive_year' },
            { data: 'buy_breakdown', orderable: false, searchable: false },
            { data: 'rule_label', orderable: false, searchable: false },
            { data: 'calculated_amount', name: 'calculated_amount', searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });

    $('#filter_year, #filter_dealer, #filter_type, #filter_status, #filter_start_date, #filter_end_date').on('change', function () {
        table.ajax.reload();
    });

    $('#filter_incentive_no').on('keyup', function (e) {
        if (e.key === 'Enter') {
            table.ajax.reload();
        }
    });

    $('#applyFilterBtn').on('click', function () {
        table.ajax.reload();
    });

    $('#resetFilterBtn').on('click', function () {
        $('#filter_incentive_no, #filter_start_date, #filter_end_date').val('');
        $('#filter_year, #filter_type, #filter_status').val('');
        $('#filter_dealer').val('').trigger('change');
        table.ajax.reload();
    });

    function recalcPreview() {
        var type = $('#modal_incentive_type').val();
        var val = parseFloat($('#modal_incentive_value').val()) || 0;
        var amount = 0;

        if (type === 'percentage') {
            $('#modal_value_label').html('Percentage (%) <span class="text-danger">*</span>');
            $('#modal_incentive_value').attr('max', '100');
            amount = (currentNetBuy * val) / 100;
        } else {
            $('#modal_value_label').html('Fixed Amount (৳) <span class="text-danger">*</span>');
            $('#modal_incentive_value').removeAttr('max');
            amount = val;
        }

        if (amount < 0) amount = 0;
        $('#pv_calculated').text('৳' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    function loadYearlyPreview() {
        var dealerId = $('#modal_dealer_id').val();
        var year = $('#modal_incentive_year').val();
        if (!dealerId || !year) {
            $('#yearlyPreviewBox, #duplicateWarningBox').hide();
            currentNetBuy = 0;
            hasDuplicate = false;
            $('#saveIncentiveBtn').prop('disabled', false);
            recalcPreview();
            return;
        }

        $.get("{{ route('admin.dealer-incentives.preview') }}", { dealer_id: dealerId, year: year }, function (res) {
            if (!res.success) return;
            var d = res.data;
            currentNetBuy = parseFloat(d.base_buy_amount) || 0;
            hasDuplicate = !!d.already_exists;

            $('#pv_year').text(d.incentive_year);
            $('#pv_orders').text(d.eligible_orders_count);
            $('#pv_gross').text('৳' + Number(d.gross_product_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }));
            $('#pv_carrying').text('৳' + Number(d.carrying_charge_excluded).toLocaleString('en-US', { minimumFractionDigits: 2 }));
            $('#pv_returns').text('-৳' + Number(d.returns_deducted).toLocaleString('en-US', { minimumFractionDigits: 2 }));
            $('#pv_net').text('৳' + Number(d.base_buy_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }));
            $('#yearlyPreviewBox').slideDown(150);

            if (hasDuplicate && d.existing_incentive) {
                $('#duplicateWarningBox').html(
                    '<strong>Duplicate Blocked:</strong> This dealer already has a <strong>' + d.existing_incentive.status.toUpperCase() +
                    '</strong> incentive (<code>' + d.existing_incentive.incentive_no + '</code> — ৳' +
                    Number(d.existing_incentive.calculated_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) +
                    ') for year <strong>' + d.incentive_year + '</strong>. Only 1 incentive per dealer per year is allowed.'
                ).show();
                $('#saveIncentiveBtn').prop('disabled', true);
            } else {
                $('#duplicateWarningBox').hide();
                $('#saveIncentiveBtn').prop('disabled', false);
            }

            recalcPreview();
        });
    }

    $('#modal_dealer_id, #modal_incentive_year').on('change', loadYearlyPreview);
    $('#modal_incentive_type, #modal_incentive_value').on('change keyup', recalcPreview);

    // Approve & Credit to Wallet
    $(document).on('click', '.btn-approve-incentive', function () {
        var id = $(this).data('id');
        var no = $(this).data('no');
        var amount = $(this).data('amount');

        Swal.fire({
            title: 'Approve & Credit to Wallet?',
            html: 'Incentive <strong>' + no + '</strong> (' + amount + ') will be credited to the dealer\'s wallet and auto-settle any open delivered orders (FIFO). This action cannot be undone.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Approve & Credit',
            customClass: { confirmButton: 'btn btn-success', cancelButton: 'btn btn-outline-secondary ml-1' },
            buttonsStyling: false
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post("{{ route('admin.dealer-incentives.approve', ':id') }}".replace(':id', id), {
                _token: '{{ csrf_token() }}'
            }).done(function (res) {
                if (res.success) {
                    toastr.success(res.message);
                    table.ajax.reload();
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    toastr.error(res.message || 'Failed to approve incentive.');
                }
            }).fail(function (xhr) {
                toastr.error(xhr.responseJSON?.message || 'Failed to approve incentive.');
            });
        });
    });

    // Cancel Pending Incentive
    $(document).on('click', '.btn-cancel-incentive', function () {
        var id = $(this).data('id');
        var no = $(this).data('no');

        Swal.fire({
            title: 'Cancel Pending Incentive?',
            text: 'Cancel ' + no + '? You will be able to create a new incentive for this dealer and year.',
            input: 'text',
            inputPlaceholder: 'Reason for cancellation (optional)',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Cancel It',
            customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary ml-1' },
            buttonsStyling: false
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post("{{ route('admin.dealer-incentives.cancel', ':id') }}".replace(':id', id), {
                _token: '{{ csrf_token() }}',
                cancel_reason: result.value || ''
            }).done(function (res) {
                if (res.success) {
                    toastr.success(res.message);
                    table.ajax.reload();
                } else {
                    toastr.error(res.message || 'Failed to cancel.');
                }
            }).fail(function (xhr) {
                toastr.error(xhr.responseJSON?.message || 'Failed to cancel.');
            });
        });
    });
});
</script>
@endpush
