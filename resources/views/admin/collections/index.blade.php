@extends('layouts.admin')
@section('title', 'Collections Ledger')

@section('breadcrumb')
<h2 class="content-header-title float-left mb-0">Collections</h2>
<div class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item active">Collections Ledger</li>
    </ol>
</div>
@endsection

@section('content')
<!-- Metrics Overview -->
<div class="row match-height">
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-left-success" style="border-left: 4px solid #28c76f !important;">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">ACCEPTED COLLECTIONS</h5>
                <div class="avatar bg-light-success p-50 m-0">
                    <div class="avatar-content"><i data-feather="check-circle" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-success">৳ {{ number_format($totalCollected ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">Verified & credited revenue</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-left-warning" style="border-left: 4px solid #ff9f43 !important;">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">PENDING APPROVAL</h5>
                <div class="avatar bg-light-warning p-50 m-0">
                    <div class="avatar-content"><i data-feather="clock" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-warning">৳ {{ number_format($pendingAmount ?? 0, 2) }}</h3>
                <span class="badge badge-pill badge-light-warning font-small-2">{{ $pendingCount ?? 0 }} pending receipts</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-left-primary" style="border-left: 4px solid #7367f0 !important;">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">DEALER COLLECTIONS</h5>
                <div class="avatar bg-light-primary p-50 m-0">
                    <div class="avatar-content"><i data-feather="briefcase" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-primary">৳ {{ number_format($dealerCollected ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">Credited to Dealer Wallets</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-left-info" style="border-left: 4px solid #00cfe8 !important;">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">POS COLLECTIONS</h5>
                <div class="avatar bg-light-info p-50 m-0">
                    <div class="avatar-content"><i data-feather="shopping-bag" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-info">৳ {{ number_format($posCollected ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">Store walk-in order dues</span>
            </div>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header border-bottom py-1">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <h4 class="card-title mb-0"><i data-feather="file-text" class="mr-50 text-primary"></i> Collections Ledger</h4>
                    <div class="d-flex">
                        <a href="{{ route('admin.dealer-wallets.index') }}" class="btn btn-outline-primary btn-sm mr-1">
                            <i data-feather="credit-card" class="mr-25"></i> Dealer Wallets
                        </a>
                        @can('collection.create')
                        <a href="{{ route('admin.collections.create') }}" class="btn btn-primary btn-sm">
                            <i data-feather="plus-circle" class="mr-25"></i> Record Collection
                        </a>
                        @endcan
                    </div>
                </div>
            </div>
            <div class="card-body pt-2">
                <!-- Filter Bar -->
                <div class="border rounded bg-light p-1 mb-2">
                    <div class="row align-items-end">
                        <div class="col-xl-4 col-md-6 col-12 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">Party / Dealer Phone or Name</label>
                            <input type="text" id="filterPartySearch" class="form-control" style="height: 38px;" placeholder="Search phone, name, shop...">
                        </div>

                        <div class="col-xl-2 col-md-3 col-6 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">Status</label>
                            <select id="filterStatus" class="form-control" style="height: 38px;">
                                <option value="" selected>All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="accepted">Accepted</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-3 col-6 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">Collection Type</label>
                            <select id="filterType" class="form-control" style="height: 38px;">
                                <option value="">All Types</option>
                                <option value="dealer">Dealer Wallet Deposit</option>
                                <option value="pos_order">POS Order Due</option>
                                <option value="web_order">Web Order</option>
                                <option value="custom_order">Custom Order</option>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-4 col-12 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">Payment Method</label>
                            <select id="filterMethod" class="form-control" style="height: 38px;">
                                <option value="">All Methods</option>
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank Transfer</option>
                                <option value="bKash">bKash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Rocket">Rocket</option>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-4 col-6 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">From Date</label>
                            <input type="date" id="filterFrom" class="form-control" style="height: 38px;">
                        </div>

                        <div class="col-xl-3 col-md-4 col-6 mb-1">
                            <label class="font-small-2 font-weight-bold mb-25">To Date</label>
                            <input type="date" id="filterTo" class="form-control" style="height: 38px;">
                        </div>

                        <div class="col-xl-6 col-md-12 col-12 d-flex justify-content-xl-end align-items-end mb-1">
                            <button type="button" id="resetFilterBtn" class="btn btn-secondary m-0" title="Reset Filters">
                                <i data-feather="rotate-ccw" class="mr-50"></i> Reset Filters
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table id="collectionsTable" class="table table-bordered table-hover text-nowrap w-100">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Receipt No</th>
                                <th>Party / Customer</th>
                                <th>Collection Type</th>
                                <th>Amount</th>
                                <th>Method & Reference</th>
                                <th>Payment Date</th>
                                <th>Status</th>
                                <th>Received By</th>
                                <th style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="viewCollectionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 500px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header col-modal-header">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="col-modal-icon">
                        <i data-feather="file-text"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 text-white font-weight-bold" style="font-size: 15.5px;">Collection Receipt Details</h5>
                        <small style="color: rgba(255,255,255,0.72); font-size: 12px;" id="modalNoHeader">#COL-000</small>
                    </div>
                </div>
                <button type="button" class="close col-modal-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background: #FDFAF5; padding: 20px 22px;">
                <div class="col-amount-hero mb-2">
                    <div>
                        <div class="col-hero-label">Received Amount</div>
                        <div class="col-hero-amount" id="modalAmount">৳ 0.00</div>
                        <div class="col-hero-no" id="modalNo">#COL-000</div>
                    </div>
                    <div id="modalStatusBadge"></div>
                </div>

                <div class="col-details-card">
                    <div class="col-detail-row">
                        <span class="col-detail-label">Party / Dealer</span>
                        <span class="col-detail-val" id="modalParty">--</span>
                    </div>
                    <div class="col-detail-row">
                        <span class="col-detail-label">Collection Type</span>
                        <span class="col-detail-val" id="modalType">--</span>
                    </div>
                    <div class="col-detail-row">
                        <span class="col-detail-label">Payment Date</span>
                        <span class="col-detail-val" id="modalDate">--</span>
                    </div>
                    <div class="col-detail-row">
                        <span class="col-detail-label">Payment Method</span>
                        <span class="col-detail-val" id="modalMethod">--</span>
                    </div>
                    <div class="col-detail-row" id="modalTrxRow">
                        <span class="col-detail-label">Transaction ID</span>
                        <span class="col-detail-val" id="modalTrx">--</span>
                    </div>
                    <div class="col-detail-row" id="modalBankRow">
                        <span class="col-detail-label">Bank Name</span>
                        <span class="col-detail-val" id="modalBank">--</span>
                    </div>
                    <div class="col-detail-row" id="modalAccRow">
                        <span class="col-detail-label">Account No</span>
                        <span class="col-detail-val" id="modalAcc">--</span>
                    </div>
                    <div class="col-detail-row">
                        <span class="col-detail-label">Received By</span>
                        <span class="col-detail-val" id="modalCreator">--</span>
                    </div>
                    <div class="col-detail-row col-detail-row-last">
                        <span class="col-detail-label">Notes</span>
                        <span class="col-detail-val text-break" id="modalNote">--</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top d-flex justify-content-between align-items-center flex-wrap" style="background: #ffffff; border-color: #efeae2 !important; padding: 14px 22px; gap: 8px;">
                <div id="modalReceiptActions" class="d-none align-items-center" style="gap: 8px;">
                    <a href="#" target="_blank" id="modalPrintReceiptBtn" class="btn btn-primary btn-sm col-footer-btn">
                        <i data-feather="printer" class="mr-50"></i> Print Receipt
                    </a>
                    <a href="#" id="modalPdfReceiptBtn" class="btn btn-outline-secondary btn-sm col-footer-btn">
                        <i data-feather="download" class="mr-50"></i> PDF
                    </a>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm col-footer-btn ml-auto" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    #viewCollectionModal .col-modal-header {
        background: #111c38 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 15px 22px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
    }
    #viewCollectionModal .col-modal-icon {
        width: 36px;
        height: 36px;
        min-width: 36px;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.16);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
    }
    #viewCollectionModal .col-modal-icon svg {
        width: 17px;
        height: 17px;
        stroke: #ffffff;
    }
    #viewCollectionModal .col-modal-close {
        position: static !important;
        background: rgba(255, 255, 255, 0.12) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        border-radius: 8px !important;
        width: 32px !important;
        height: 32px !important;
        color: #ffffff !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0 !important;
        opacity: 0.9 !important;
        transform: none !important;
        box-shadow: none !important;
        text-shadow: none !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
    }
    #viewCollectionModal .col-modal-close:hover {
        background: #ea5455 !important;
        border-color: #ea5455 !important;
        opacity: 1 !important;
    }
    #viewCollectionModal .col-modal-close span {
        font-size: 20px !important;
        line-height: 1 !important;
        color: #ffffff !important;
        margin-top: -2px;
    }
    #viewCollectionModal .col-amount-hero {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 10px;
        padding: 14px 16px;
    }
    #viewCollectionModal .col-hero-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #047857;
    }
    #viewCollectionModal .col-hero-amount {
        font-size: 24px;
        font-weight: 800;
        color: #065f46;
        line-height: 1.2;
        margin-top: 2px;
    }
    #viewCollectionModal .col-hero-no {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-top: 2px;
    }
    #viewCollectionModal .col-details-card {
        background: #ffffff;
        border: 1px solid #e7e0d5;
        border-radius: 10px;
        overflow: hidden;
    }
    #viewCollectionModal .col-detail-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        padding: 10px 14px;
        border-bottom: 1px solid #f1ece3;
        font-size: 13px;
    }
    #viewCollectionModal .col-detail-row-last {
        border-bottom: none;
    }
    #viewCollectionModal .col-detail-label {
        color: #64748b;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
    }
    #viewCollectionModal .col-detail-val {
        color: #111c38;
        font-weight: 600;
        text-align: right;
    }
    #viewCollectionModal .col-footer-btn {
        height: 36px !important;
        padding: 0 14px !important;
        border-radius: 7px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
    }
</style>
@endpush
@include('admin.partials.image-preview-modal')
@endsection

@push('scripts')
<script>
    $(function () {
        if (feather) {
            feather.replace({ width: 14, height: 14 });
        }

        var table = $('#collectionsTable').DataTable({
            processing: true,
            serverSide: true,
            order: [[0, 'desc']],
            ajax: {
                url: "{{ route('admin.collections.index') }}",
                data: function(d) {
                    d.status = $('#filterStatus').val();
                    d.collection_type = $('#filterType').val();
                    d.payment_method = $('#filterMethod').val();
                    d.date_from = $('#filterFrom').val();
                    d.date_to = $('#filterTo').val();
                    d.party_search = $('#filterPartySearch').val();
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false},
                {data: 'collection_no', name: 'collection_no'},
                {data: 'party_info', name: 'party_id'},
                {data: 'type_badge', name: 'collection_type'},
                {data: 'amount', name: 'amount'},
                {data: 'method_badge', name: 'payment_method'},
                {data: 'date', name: 'payment_date'},
                {data: 'status_badge', name: 'status'},
                {data: 'creator', name: 'created_by', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ],
            drawCallback: function() {
                if (feather) {
                    feather.replace({ width: 14, height: 14 });
                }
            }
        });

        $('#filterStatus, #filterType, #filterMethod, #filterFrom, #filterTo').on('change', function() {
            table.ajax.reload();
        });

        var partySearchTimer = null;
        $('#filterPartySearch').on('keyup input', function() {
            clearTimeout(partySearchTimer);
            partySearchTimer = setTimeout(function() {
                table.ajax.reload();
            }, 300);
        });

        $('#resetFilterBtn').on('click', function() {
            $('#filterStatus, #filterType, #filterMethod, #filterFrom, #filterTo, #filterPartySearch').val('');
            table.ajax.reload();
        });

        // Accept Collection Click
        $(document).on('click', '.acceptCollectionBtn', function() {
            var btn = $(this);
            var id = btn.data('id');
            var no = btn.data('no');
            var amount = btn.data('amount');

            Swal.fire({
                title: 'Accept Collection?',
                text: "Are you sure you want to accept " + no + " (" + amount + ")? This will verify the payment and credit the funds to the account / order.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Accept It!',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-outline-secondary ml-1'
                },
                buttonsStyling: false
            }).then(function(result) {
                if (result.isConfirmed) {
                    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
                    $.ajax({
                        url: '/admin/collections/' + id + '/accept',
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(res) {
                            if (res.success) {
                                toastr.success(res.message);
                                table.ajax.reload(null, false);
                            } else {
                                toastr.error(res.message);
                                btn.prop('disabled', false).html('<i data-feather="check"></i> Accept');
                                if (feather) feather.replace();
                            }
                        },
                        error: function(xhr) {
                            toastr.error(xhr.responseJSON?.message || 'Error accepting collection.');
                            btn.prop('disabled', false).html('<i data-feather="check"></i> Accept');
                            if (feather) feather.replace();
                        }
                    });
                }
            });
        });

        // Reject Collection Click
        $(document).on('click', '.rejectCollectionBtn', function() {
            var btn = $(this);
            var id = btn.data('id');
            var no = btn.data('no');

            Swal.fire({
                title: 'Reject Collection?',
                text: "Provide a reason for rejecting " + no + ":",
                input: 'text',
                inputPlaceholder: 'Reason for rejection...',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Reject',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-danger',
                    cancelButton: 'btn btn-outline-secondary ml-1'
                },
                buttonsStyling: false
            }).then(function(result) {
                if (result.isConfirmed) {
                    btn.prop('disabled', true);
                    $.ajax({
                        url: '/admin/collections/' + id + '/reject',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            reason: result.value || 'Rejected by admin'
                        },
                        success: function(res) {
                            if (res.success) {
                                toastr.warning(res.message);
                                table.ajax.reload(null, false);
                            } else {
                                toastr.error(res.message);
                                btn.prop('disabled', false);
                            }
                        },
                        error: function(xhr) {
                            toastr.error(xhr.responseJSON?.message || 'Error rejecting collection.');
                            btn.prop('disabled', false);
                        }
                    });
                }
            });
        });

        if ($('#viewCollectionModal').length && !$('#viewCollectionModal').parent().is('body')) {
            $('#viewCollectionModal').appendTo('body');
        }

        // View Details Modal
        $(document).on('click', '.viewCollectionBtn', function() {
            var btn = $(this);
            var no = btn.data('no') || '-';
            $('#modalNo').text('#' + no);
            $('#modalNoHeader').text('#' + no);
            $('#modalParty').text(btn.data('party') || 'N/A');
            $('#modalType').text(btn.data('type') || '-');
            $('#modalCreator').text(btn.data('creator') || 'Admin');
            $('#modalAmount').text(btn.data('amount'));
            $('#modalDate').text(btn.data('date'));
            $('#modalMethod').text(btn.data('method'));
            $('#modalNote').text(btn.data('note') || '-');

            var status = btn.data('status');
            var statusBadge = '';
            if (status === 'pending') {
                statusBadge = '<span class="badge badge-light-warning font-weight-bold"><i data-feather="clock" class="mr-25"></i> Pending</span>';
            } else if (status === 'accepted') {
                statusBadge = '<span class="badge badge-light-success font-weight-bold"><i data-feather="check-circle" class="mr-25"></i> Accepted</span>';
            } else if (status === 'rejected') {
                statusBadge = '<span class="badge badge-light-danger font-weight-bold"><i data-feather="x-circle" class="mr-25"></i> Rejected</span>';
            }
            $('#modalStatusBadge').html(statusBadge);

            var trx = btn.data('trx');
            var bank = btn.data('bank');
            var acc = btn.data('acc');

            if (trx && trx !== '-') {
                $('#modalTrx').text(trx);
                $('#modalTrxRow').show();
            } else {
                $('#modalTrxRow').hide();
            }

            if (bank && bank !== '-') {
                $('#modalBank').text(bank);
                $('#modalBankRow').show();
            } else {
                $('#modalBankRow').hide();
            }

            if (acc && acc !== '-') {
                $('#modalAcc').text(acc);
                $('#modalAccRow').show();
            } else {
                $('#modalAccRow').hide();
            }

            var receiptUrl = btn.data('receipt-url');
            var pdfUrl = btn.data('pdf-url');
            if (receiptUrl && pdfUrl) {
                $('#modalPrintReceiptBtn').attr('href', receiptUrl);
                $('#modalPdfReceiptBtn').attr('href', pdfUrl);
                $('#modalReceiptActions').removeClass('d-none').addClass('d-flex');
            } else {
                $('#modalReceiptActions').removeClass('d-flex').addClass('d-none');
            }

            $('#viewCollectionModal').modal('show');
            if (feather) {
                feather.replace({ width: 14, height: 14 });
            }
        });
    });
</script>
@endpush
