@extends('layouts.admin')
@section('title', 'Dealer Wallets')

@section('breadcrumb')
<h2 class="content-header-title float-left mb-0">Dealer Wallets</h2>
<div class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('admin.dealer-order.index') }}">Dealer Orders</a></li>
        <li class="breadcrumb-item active">Dealer Wallets</li>
    </ol>
</div>
@endsection

@section('content')
<!-- Metrics Overview -->
<div class="row match-height">
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">TOTAL DEALERS</h5>
                <div class="avatar bg-light-primary p-50 m-0">
                    <div class="avatar-content"><i data-feather="users" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-primary">{{ number_format($totalDealers ?? 0) }}</h3>
                <span class="text-muted font-small-2">Registered dealer accounts</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">WALLET BALANCES HELD</h5>
                <div class="avatar bg-light-success p-50 m-0">
                    <div class="avatar-content"><i data-feather="credit-card" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-success">৳ {{ number_format($totalWalletBalance ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">Total credit in dealer wallets</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">DELIVERED ORDERS DUE</h5>
                <div class="avatar bg-light-danger p-50 m-0">
                    <div class="avatar-content"><i data-feather="alert-circle" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-danger">৳ {{ number_format($totalDeliveredDue ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">Awaiting wallet settlement</span>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between pb-0">
                <h5 class="card-title text-muted font-small-3 font-weight-bolder">TOTAL DEALER ORDERS</h5>
                <div class="avatar bg-light-info p-50 m-0">
                    <div class="avatar-content"><i data-feather="package" class="font-medium-5"></i></div>
                </div>
            </div>
            <div class="card-body pt-1">
                <h3 class="font-weight-bolder mb-25 text-info">৳ {{ number_format($totalOrdersAmount ?? 0, 2) }}</h3>
                <span class="text-muted font-small-2">All-time order volume</span>
            </div>
        </div>
    </div>
</div>

<!-- Main Wallets Table Card -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header border-bottom py-1">
                <div class="d-flex justify-content-between align-items-center w-100">
                    <h4 class="card-title mb-0"><i data-feather="credit-card" class="mr-50 text-primary"></i> Dealer Wallets & Due Summary</h4>
                    @can('collection.create')
                        <a href="{{ route('admin.collections.create') }}" class="btn btn-primary btn-sm">
                        <i data-feather="plus-circle" class="mr-25"></i> Add Collection / Deposit
                    </a>
                        @endcan
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table id="walletsTable" class="table table-bordered table-hover text-nowrap w-100">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Dealer & Shop</th>
                                <th>Wallet Balance</th>
                                <th>Total Orders</th>
                                <th>Total Paid</th>
                                <th>Delivered Due</th>
                                <th style="width: 140px;">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Deposit Modal -->
<div class="modal fade" id="depositModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 500px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <form id="quickDepositForm">
                @csrf
                <input type="hidden" id="depositDealerId">

                <div class="modal-header dw-modal-header">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="dw-modal-icon">
                            <i data-feather="plus-circle"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 text-white font-weight-bold" style="font-size: 15.5px;">Add Deposit to Dealer Wallet</h5>
                            <small style="color: rgba(255,255,255,0.72); font-size: 12px;">Credit wallet &amp; auto-settle delivered dues</small>
                        </div>
                    </div>
                    <button type="button" class="close dw-modal-close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body" style="background: #FDFAF5; padding: 20px 22px;">
                    <div class="dw-dealer-card mb-2">
                        <div class="dw-dealer-top">
                            <span class="dw-dealer-kicker">Target Dealer</span>
                            <div class="dw-dealer-shop" id="depositShopName">--</div>
                            <div class="dw-dealer-name" id="depositDealerName">--</div>
                        </div>
                        <div class="dw-dealer-stats">
                            <div class="dw-stat-pill dw-stat-wallet">
                                <span>Wallet Balance</span>
                                <strong id="depositCurrentWallet">৳ 0.00</strong>
                            </div>
                            <div class="dw-stat-pill dw-stat-due">
                                <span>Delivered Due</span>
                                <strong id="depositDeliveredDue">৳ 0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-1">
                        <label class="font-weight-bold mb-25" style="font-size: 13px; color: #1e293b;" for="depositAmount">Deposit Amount (৳) <span class="text-danger">*</span></label>
                        <div class="input-group dw-amount-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text dw-currency-prefix">৳</span>
                            </div>
                            <input type="number" name="amount" id="depositAmount" class="form-control dw-amount-input" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 col-12">
                            <div class="form-group mb-1">
                                <label class="font-weight-bold mb-25" style="font-size: 13px; color: #1e293b;" for="depositMethod">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" id="depositMethod" class="form-control bg-white font-weight-bold" style="height: 40px;" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Bank">Bank Transfer</option>
                                    <option value="bKash">bKash</option>
                                    <option value="Nagad">Nagad</option>
                                    <option value="Rocket">Rocket</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 col-12">
                            <div class="form-group mb-1">
                                <label class="font-weight-bold mb-25" style="font-size: 13px; color: #1e293b;" for="depositDate">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="depositDate" class="form-control bg-white" style="height: 40px;" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    <div id="modalBankDetails" style="display: none;" class="p-1 mb-1 bg-white rounded border">
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group mb-0">
                                    <label class="font-small-2 font-weight-bold">Bank Name</label>
                                    <input type="text" name="bank_name" id="modalBankName" class="form-control form-control-sm" placeholder="Bank name">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group mb-0">
                                    <label class="font-small-2 font-weight-bold">Account No</label>
                                    <input type="text" name="account_no" id="modalAccountNo" class="form-control form-control-sm" placeholder="Account no">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="modalOnlineDetails" style="display: none;" class="p-1 mb-1 bg-white rounded border">
                        <div class="form-group mb-0">
                            <label class="font-small-2 font-weight-bold">Transaction ID (TrxID)</label>
                            <input type="text" name="transaction_id" id="modalTrxId" class="form-control form-control-sm" placeholder="e.g. 9K72BXYZ10">
                        </div>
                    </div>

                    <div class="form-group mb-1">
                        <label class="font-weight-bold mb-25" style="font-size: 13px; color: #1e293b;" for="depositNote">Note / Remarks</label>
                        <input type="text" name="note" id="depositNote" class="form-control bg-white" style="height: 40px;" placeholder="Optional reference notes...">
                    </div>

                    <div class="dw-fifo-box">
                        <i data-feather="info" style="width: 15px; height: 15px; flex-shrink: 0; margin-top: 2px; color: #1d4ed8;"></i>
                        <div>
                            <strong style="color: #111c38;">FIFO Auto-Settlement:</strong>
                            If this dealer has delivered orders with dues, the deposit will automatically pay the earliest delivered orders first.
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top d-flex justify-content-end align-items-center" style="background: #ffffff; border-color: #efeae2 !important; padding: 14px 22px; gap: 10px;">
                    <button type="button" class="btn btn-outline-secondary dw-footer-btn" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary dw-footer-btn" id="submitDepositBtn">
                        <i data-feather="check" class="mr-50"></i> Confirm Deposit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
    #depositModal .dw-modal-header {
        background: #111c38 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 15px 22px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
    }
    #depositModal .dw-modal-icon {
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
    #depositModal .dw-modal-icon svg {
        width: 17px;
        height: 17px;
        stroke: #ffffff;
    }
    #depositModal .dw-modal-close {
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
    #depositModal .dw-modal-close:hover {
        background: #ea5455 !important;
        border-color: #ea5455 !important;
        opacity: 1 !important;
    }
    #depositModal .dw-modal-close span {
        font-size: 20px !important;
        line-height: 1 !important;
        color: #ffffff !important;
        margin-top: -2px;
    }
    #depositModal .dw-dealer-card {
        background: #ffffff;
        border: 1px solid #e7e0d5;
        border-radius: 10px;
        padding: 14px 16px;
    }
    #depositModal .dw-dealer-top {
        text-align: center;
        margin-bottom: 12px;
    }
    #depositModal .dw-dealer-kicker {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #64748b;
        display: block;
    }
    #depositModal .dw-dealer-shop {
        font-size: 16px;
        font-weight: 800;
        color: #111c38;
        margin-top: 2px;
    }
    #depositModal .dw-dealer-name {
        font-size: 12.5px;
        color: #64748b;
        font-weight: 500;
    }
    #depositModal .dw-dealer-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    #depositModal .dw-stat-pill {
        border-radius: 8px;
        padding: 8px 10px;
        text-align: center;
    }
    #depositModal .dw-stat-pill span {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
    }
    #depositModal .dw-stat-pill strong {
        font-size: 14px;
        font-weight: 800;
    }
    #depositModal .dw-stat-wallet {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
    }
    #depositModal .dw-stat-wallet strong {
        color: #047857;
    }
    #depositModal .dw-stat-due {
        background: #fef2f2;
        border: 1px solid #fecaca;
    }
    #depositModal .dw-stat-due strong {
        color: #dc2626;
    }
    #depositModal .dw-currency-prefix {
        background: #ecfdf5 !important;
        border: 1px solid #dfd7cc !important;
        border-right: none !important;
        color: #047857 !important;
        font-weight: 800 !important;
        font-size: 16px !important;
        padding: 0 14px !important;
        border-top-left-radius: 8px !important;
        border-bottom-left-radius: 8px !important;
    }
    #depositModal .dw-amount-input {
        height: 44px !important;
        font-size: 17px !important;
        font-weight: 800 !important;
        color: #111c38 !important;
        background: #ffffff !important;
        border: 1px solid #dfd7cc !important;
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
    }
    #depositModal .dw-fifo-box {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12px;
        color: #475569;
        line-height: 1.45;
    }
    #depositModal .dw-footer-btn {
        height: 38px !important;
        padding: 0 18px !important;
        border-radius: 8px !important;
        font-size: 13px !important;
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

        var table = $('#walletsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('admin.dealer-wallets.index') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'dealer_info', name: 'shop_name'},
                {data: 'wallet_balance', name: 'wallet_balance'},
                {data: 'total_orders', name: 'id', orderable: false, searchable: false},
                {data: 'total_paid', name: 'id', orderable: false, searchable: false},
                {data: 'total_due', name: 'id', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ],
            drawCallback: function() {
                if (feather) {
                    feather.replace({ width: 14, height: 14 });
                }
            }
        });

        if ($('#depositModal').length && !$('#depositModal').parent().is('body')) {
            $('#depositModal').appendTo('body');
        }

        // Open deposit modal
        $(document).on('click', '.addDepositBtn', function() {
            var btn = $(this);
            $('#depositDealerId').val(btn.data('id'));
            $('#depositShopName').text(btn.data('shop'));
            $('#depositDealerName').text(btn.data('name'));
            $('#depositCurrentWallet').text('৳ ' + parseFloat(btn.data('balance')).toFixed(2));
            $('#depositDeliveredDue').text('৳ ' + parseFloat(btn.data('due')).toFixed(2));
            $('#depositAmount').val('');
            $('#depositNote').val('');
            $('#depositMethod').val('Cash').trigger('change');

            $('#depositModal').modal('show');
            if (feather) {
                feather.replace({ width: 14, height: 14 });
            }
        });

        $('#depositMethod').on('change', function() {
            var m = $(this).val();
            if (m === 'Bank') {
                $('#modalBankDetails').slideDown(150);
                $('#modalOnlineDetails').slideUp(150);
            } else if (['bKash', 'Nagad', 'Rocket'].includes(m)) {
                $('#modalOnlineDetails').slideDown(150);
                $('#modalBankDetails').slideUp(150);
            } else {
                $('#modalBankDetails, #modalOnlineDetails').slideUp(150);
            }
        });

        // Submit quick deposit
        $('#quickDepositForm').on('submit', function(e) {
            e.preventDefault();

            var dealerId = $('#depositDealerId').val();
            var amount = parseFloat($('#depositAmount').val()) || 0;

            if (amount <= 0) {
                toastr.warning('Please enter a valid deposit amount.');
                $('#depositAmount').focus();
                return;
            }

            $('#submitDepositBtn').html('<span class="spinner-border spinner-border-sm mr-25"></span> Depositing...').attr('disabled', true);

            $.ajax({
                url: "{{ url('/admin/dealer-wallets') }}/" + dealerId + "/deposit",
                type: "POST",
                data: $('#quickDepositForm').serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#depositModal').modal('hide');
                    $('#submitDepositBtn').html('<i data-feather="check" class="mr-25"></i> Confirm Deposit').attr('disabled', false);
                    toastr.success(response.message || 'Deposit processed successfully!');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    $('#submitDepositBtn').html('<i data-feather="check" class="mr-25"></i> Confirm Deposit').attr('disabled', false);
                    var msg = 'Failed to process deposit.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    toastr.error(msg);
                }
            });
        });
    });
</script>
@endpush
