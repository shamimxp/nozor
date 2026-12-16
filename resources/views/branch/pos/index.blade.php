<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $branch?->name ?? "Branch" }} || POS</title>
    <!-- bootstarp link -->
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/bootstrap.min.css')}}">
    <!-- font awesome -->
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/all.min.css')}}">
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/fontawesome.min.css')}}">
    <!-- FieldOra Typography & Theme -->
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/assets/css/fieldora-theme.css') }}?v={{ time() }}">
    <!-- css file link -->
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/global.css')}}">
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/main.css')}}">
    <link rel="stylesheet" href="{{asset('admin/pos/assets/css/responsive.css')}}">
    <!-- Select2 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <!-- Toastr CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- SweetAlert2 CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable
        {
            background-color: #0F1729!important;
            color: white!important;
        }
        /* Product box — base overrides (layout in main.css) */
        .product__box {
            transition: all 0.22s ease;
            cursor: pointer;
            position: relative;
            padding: 0 0 10px 0;
            min-height: 260px;
        }

        .product_thumb {
            width: 100%;
            max-width: none;
            aspect-ratio: 1 / 1;
            padding: 1px;
            margin: 0 0 8px 0;
            border-radius: 10px 10px 0 0;
            background: #f4f5f7;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product_thumb img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .product_title {
            padding: 4px 10px 4px;
            font-size: 15px;
            line-height: 21px;
            min-height: 42px;
        }

        /* Hover: lift + border highlight + image zoom */
        .product__box:not(.stock__out):hover {
            border-color: #001f3f;
            box-shadow: 0 6px 18px rgba(0, 31, 63, 0.14);
            transform: translateY(-3px);
        }



        /* Active: press-down */
        .product__box:not(.stock__out):active {
            transform: scale(0.96);
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
            background-color: #f5f7fa;
        }

        /* Out of stock */
        .product__box.stock__out {
            cursor: not-allowed;
            position: relative !important;
            overflow: hidden !important;
        }

        .product__box.stock__out .product_thumb {
            filter: blur(1px);
            opacity: 0.85;
        }

        .product__box.stock__out .product_title {
            color: #777;
        }

        /* Diagonal Corner Ribbon Badge (Top-Left) */
        .corner-ribbon-wrap {
            width: 85px;
            height: 85px;
            overflow: hidden;
            position: absolute;
            top: 0;
            left: 0;
            z-index: 12;
            pointer-events: none;
            border-top-left-radius: 12px;
        }

        .corner-ribbon-wrap .corner-ribbon {
            position: absolute;
            display: block;
            width: 125px;
            padding: 3px 0;
            background: #f5365c;
            background: linear-gradient(135deg, #f5365c 0%, #e11d48 100%);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.25);
            color: #ffffff !important;
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            text-align: center;
            letter-spacing: 0.8px;
            line-height: 14px;
            top: 17px;
            left: -33px;
            transform: rotate(-45deg);
            -webkit-transform: rotate(-45deg);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
            user-select: none;
            pointer-events: none;
        }

        .stock-out-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.55);
            z-index: 8;
            border-radius: 12px;
            pointer-events: none;
        }

        .pos__product_wrapper {
            overflow-y: auto;
            max-height: max(650px, calc(100vh - 185px));
            padding-bottom: 12px;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        @media (min-width: 992px) and (max-width: 1199.98px) {
            .pos__product_wrapper {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            .pos__product_wrapper {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 767.98px) {
            .pos__product_wrapper {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* Wider left product section + balanced right cart section */
        @media (min-width: 992px) {
            .pos-left-col {
                flex: 0 0 60% !important;
                max-width: 60% !important;
            }
            .pos-right-col {
                flex: 0 0 40% !important;
                max-width: 40% !important;
            }
        }
        @media (min-width: 1400px) {
            .pos-left-col {
                flex: 0 0 61.5% !important;
                max-width: 61.5% !important;
            }
            .pos-right-col {
                flex: 0 0 38.5% !important;
                max-width: 38.5% !important;
            }
        }

        /* Top-right product discount badge (% or Fixed) */
        .product_discount_badge {
            position: absolute;
            top: 7px;
            right: 7px;
            z-index: 11;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 7px;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 800;
            line-height: 1.35;
            letter-spacing: 0.2px;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.16);
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
        }
        .product_discount_badge.badge_percent {
            background: linear-gradient(135deg, #f5365c 0%, #e11d48 100%);
        }
        .product_discount_badge.badge_fixed {
            background: linear-gradient(135deg, #ea580c 0%, #d97706 100%);
        }

        /* Product card footer: left price, right stock */
        .product_meta_footer {
            width: 100%;
            margin-top: auto;
            padding: 8px 10px 0;
            border-top: 1px dashed #eef0f4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }
        .product_meta_footer .product_price {
            color: #f5365c;
            font-weight: 700;
            font-size: 13.5px;
            line-height: 1.2;
            white-space: nowrap;
        }
        .product_stock_pill {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            line-height: 1.35;
            white-space: nowrap;
        }
        .product_stock_pill.stock_ok {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .product_stock_pill.stock_low {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }
        .product_stock_pill.stock_zero {
            background: #fef2f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
        }
        .product_stock_pill.stock_mfg {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        /* Cart table & per-row discount + instant stock button */
        .product__table {
            overflow-x: auto;
            overflow-y: auto;
            min-height: 25vh;
            max-height: 39vh;
        }
        .pos-cart-table {
            width: 100%;
            border-collapse: separate !important;
            border-spacing: 0 8px !important;
        }
        .pos-cart-table thead tr th {
            font-size: 11.5px !important;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 8px 6px !important;
            white-space: nowrap;
        }
        .pos-cart-table tbody tr td {
            padding: 7px 6px !important;
            background: #fdfaf6;
        }
        .cart-qty-group {
            display: inline-flex;
            align-items: stretch;
            width: 94px;
            margin: 0 auto;
        }
        .cart-qty-group .qty-btn {
            width: 26px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            background: #001f3f;
            color: #fff;
            font-size: 10px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .cart-qty-group .qty-btn:hover {
            background: #0d325c;
        }
        .cart-qty-group .quantity_input {
            width: 42px;
            height: 28px;
            padding: 2px 3px;
            font-size: 12.5px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            border-left: 0;
            border-right: 0;
            border-radius: 0;
            text-align: center;
            -moz-appearance: textfield;
        }
        .cart-qty-group .quantity_input::-webkit-outer-spin-button,
        .cart-qty-group .quantity_input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .cart-discount-group {
            display: inline-flex;
            align-items: stretch;
            width: 118px;
            margin: 0 auto;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            background: #fff;
        }
        .cart-discount-group:focus-within {
            border-color: #001f3f;
            box-shadow: 0 0 0 2px rgba(0, 31, 63, 0.1);
        }
        .cart-discount-group .item_discount_value {
            width: 60px;
            height: 28px;
            border: 0;
            padding: 2px 5px;
            font-size: 12px;
            font-weight: 600;
            text-align: right;
            outline: none;
            background: transparent;
            -moz-appearance: textfield;
        }
        .cart-discount-group .item_discount_value::-webkit-outer-spin-button,
        .cart-discount-group .item_discount_value::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .cart-discount-group .item_discount_type {
            width: 58px;
            height: 28px;
            border: 0;
            border-left: 1px solid #e2e8f0;
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 11px;
            font-weight: 700;
            padding: 0 4px;
            cursor: pointer;
            outline: none;
        }
        .btn-instant-stock {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 21px;
            height: 21px;
            border-radius: 5px;
            border: 1px solid #cbd5e1;
            background: #eff6ff;
            color: #001f3f;
            font-size: 10px;
            padding: 0;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .btn-instant-stock:hover {
            background: #001f3f;
            color: #ffffff;
            border-color: #001f3f;
            transform: translateY(-1px);
        }
        .cart-mfg-tag {
            font-size: 9.5px;
            font-weight: 700;
            padding: 1px 5px;
            border-radius: 4px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            flex-shrink: 0;
        }

        /* Select2 POS Styling */
        .select2-container .select2-selection--single {
            height: 38px !important;
            border-radius: 0 !important;
            border: 1px solid #dee2e6 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
        }
        .btn-navy {
            background-color: #001f3f !important;
            color: white !important;
        }
    </style>
</head>

<body class="main_body">
<!-- pos header -->
<header class="pos_header">
    <!-- container -->
    <div class="container-fluid">
        <!-- row -->
        <div class="row gy-2 align-items-center">
            <!-- header left -->
            <div class="col-sm-6">
                <div class="header_right d-flex gap-2 align-items-center">
                    <p id="time" class="text-white"></p><span class="badge bg-light text-dark fw-semibold px-2 py-1 ms-2">{{ $branch?->name }} ({{ $branch?->code }})</span>
                    <script>
                        function updateTime() {
                            var currentDate = new Date();
                            var dateString = currentDate.toLocaleString();
                            document.getElementById('time').innerHTML = dateString;
                        }
                        setInterval(updateTime, 1000);
                        updateTime();
                    </script>
                </div>
            </div>
            <!-- header right -->
            <div class="col-sm-6">
                <!-- all button -->
                <div class="header_btnwrapper">
                    <div class="d-flex align-items-stretch justify-content-end gap-2 header___left">
                        <!-- add expense -->
                        <button type="button" title="Add Expense" class="btn_main header_btn bg-purple"
                                data-bs-toggle="modal" data-bs-target="#add_expense">
                            <span><i class="fa fas fa-minus-circle"></i> Add Expense</span>
                        </button>
                        <!-- add expence modal -->
                        <div class="modal fade" id="add_expense">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <!-- modal header -->
                                    <div class="modal-header">
                                        <h2 class="modal-title">Add Expense</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <!-- modal body -->
                                    <div class="modal-body">
                                        <!-- expenese -->
                                        <div class="expense_row">
                                            <div class="row gy-3">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Business
                                                            Location:</label>
                                                        <!-- select location -->
                                                        <select name="" id="" class="form-select rounded-0">
                                                            <option value="" hidden selected>Please Select
                                                            </option>
                                                            <option value="">Tateeghar Branch</option>
                                                            <option value="">Tateeghar Branch</option>
                                                            <option value="">Tateeghar Branch</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Expense
                                                            Category:</label>
                                                        <!-- select category -->
                                                        <select name="" id="" class="form-select rounded-0">
                                                            <option value="" hidden selected>Please Select
                                                            </option>
                                                            <option value="">Hasiful Islam</option>
                                                            <option value="">Rashedul</option>
                                                            <option value="">Jeasmine Soap</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Reference No:</label>
                                                        <!-- Reference no -->
                                                        <input type="text" class="form-control rounded-0">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Date:</label>
                                                        <!-- date -->
                                                        <input type="date" class="form-control rounded-0">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Expense for:</label>
                                                        <!-- Expense -->
                                                        <select name="" id="" class="form-select rounded-0">
                                                            <option value="" hidden selected>Please Select
                                                            </option>
                                                            <option value="">None</option>
                                                            <option value="">Sky Mart</option>
                                                            <option value="">Test</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Applicable Tax:</label>
                                                        <!-- tax -->
                                                        <select name="" id="" class="form-select rounded-0">
                                                            <option value="" hidden selected>Please Select
                                                            </option>
                                                            <option value="">None</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Total amount:</label>
                                                        <!-- total amount -->
                                                        <input type="number" class="form-control rounded-0">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Expense note:</label>
                                                        <!-- note -->
                                                        <textarea name="" id=""
                                                                  class="form-control rounded-0"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- payment -->
                                        <div class="payment_row mt-4">
                                            <div class="row gy-3">
                                                <div class="col-md-6">
                                                    <label for="" class="form-label">Amount:</label>
                                                    <div class="input-group">
                                                        <button class="input-group-text rounded-0">
                                                            <i class="fa-solid fa-money-bill"></i>
                                                        </button>
                                                        <!-- amount -->
                                                        <input type="number" class="form-control rounded-0">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Paid on:</label>
                                                        <input type="date" class="form-control rounded-0">
                                                    </div>
                                                </div>
                                                <!-- payment method -->
                                                <div class="col-md-6">
                                                    <label for="" class="form-label">Payment Method:</label>
                                                    <select name="" id="paymentMethod"
                                                            class="paymentMethod form-select rounded-0">
                                                        <option value="" selected hidden>Select Payment</option>
                                                        <option value="Cash">Cash</option>
                                                        <option value="Card">Card</option>
                                                        <option value="Cheque">Cheque</option>
                                                        <option value="Bank Transfer">Bank Transfer</option>
                                                        <option value="Other">Other</option>
                                                        <option value="Customer Payment 1">Customer Payment 1
                                                        </option>
                                                        <option value="Customer Payment 2">Customer Payment 2
                                                        </option>
                                                    </select>
                                                </div>
                                                <!-- card payment row -->
                                                <div class="cardpayment_row">
                                                    <div class="row gy-3">
                                                        <div class="col-md-4">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Card
                                                                    Number:</label>
                                                                <!-- Reference no -->
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Card Number">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Card holder
                                                                    name:</label>
                                                                <!-- Reference no -->
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Card holder name">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Card
                                                                    Transaction No:</label>
                                                                <!-- Reference no -->
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Card Transaction No">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Card
                                                                    Type:</label>
                                                                <!-- Reference no -->
                                                                <select name="" id="" class="form-select rounded-0">
                                                                    <option value="" selected hidden>Select Card
                                                                    </option>
                                                                    <option value="">Credit Card</option>
                                                                    <option value="">Debit Card</option>
                                                                    <option value="">Visa</option>
                                                                    <option value="">Master Card</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Month</label>
                                                                <!-- Reference no -->
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Month">
                                                            </div>
                                                        </div>
                                                        <!-- payment note -->
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Year:</label>
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Year">
                                                            </div>
                                                        </div>
                                                        <!-- payment note -->
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Security
                                                                    Code:</label>
                                                                <input type="text" class="form-control rounded-0"
                                                                       placeholder="Security Code">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- checque payment row -->
                                                <div class="cheque_payment_row">
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Cheque
                                                                    No.</label>
                                                                <input type="text" class="form-control rounded-0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- checque payment row -->
                                                <div class="bank_payment_row">
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Bank Account
                                                                    No.</label>
                                                                <input type="text" class="form-control rounded-0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- cutomer payment row -->
                                                <div class="cutomer_payment_row">
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <div class="form-group">
                                                                <label for="" class="form-label">Transaction
                                                                    No.</label>
                                                                <input type="text" class="form-control rounded-0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- payment note -->
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Payment note:</label>
                                                        <textarea class="form-control rounded-0" rows="" id=""
                                                                  name="" cols="50"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- hr -->
                                        <hr class="my-3">
                                        <div class="expense_payment_content text-end">
                                            <strong>Payment due:</strong>
                                            <span id="expense_payment_due">0.00</span>
                                        </div>
                                    </div>
                                    <!-- modal footer -->
                                    <div class="modal-footer">
                                        <button type="submit"
                                                class="btn_main footer_innerbtn misty-color">Save</button>
                                        <button type="button" class="btn_main footer_innerbtn bg-navy"
                                                data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- suspend button -->
                        <button type="button" data-bs-target="#suspend_modal" data-bs-toggle="modal"
                                title="View Suspended Details" class="btn_main header_btn bg-yellow">
                            <span><i class="fa fa-pause-circle fa-lg"></i></span>
                        </button>
                        <!-- suspend modal -->
                        <div class="modal fade" id="suspend_modal">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <!-- modal header -->
                                    <div class="modal-header">
                                        <h2 class="modal-title">Suspended Sales</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <!-- modal body -->
                                    <div class="modal-body">
                                        <div class="suspended_row">
                                            <div class="row gy-3">
                                                <div class="col-md-6">
                                                    <!-- suspend item-->
                                                    <div class="suspend_noteItem">
                                                        <!-- content -->
                                                        <div class="suspend_note_content">
                                                            <!-- title -->
                                                            <h4 class="suspend_note_title"> Not Sale This
                                                                product</h4>
                                                            <!-- user category -->
                                                            <p class="suspend_user_category"> Walk-In Customer
                                                            </p>
                                                            <p class="suspend_total_item">Total Items:
                                                                <span>4</span>
                                                            </p>
                                                            <p class="suspend_total_amount">Total:
                                                                <span>31055</span>৳
                                                            </p>
                                                            <p class="suspend_userid">0066</p>
                                                        </div>
                                                        <!-- footer -->
                                                        <div class="suspend_note_footer">
                                                            <div
                                                                class="d-flex align-items-center justify-content-between">
                                                                <p class="suspend_date">12-08-2023</p>
                                                                <!-- action -->
                                                                <div class="suspend_note_action">
                                                                    <button
                                                                        class="btn_main footer_innerbtn misty-color">
                                                                            <span><i
                                                                                    class="fa-solid fa-pen-to-square"></i></span>
                                                                    </button>
                                                                    <button
                                                                        class="btn_main footer_innerbtn bg-navy">
                                                                            <span><i
                                                                                    class="fa-solid fa-trash"></i></span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <!-- suspend item-->
                                                    <div class="suspend_noteItem">
                                                        <!-- content -->
                                                        <div class="suspend_note_content">
                                                            <!-- title -->
                                                            <h4 class="suspend_note_title"> Not Sale This
                                                                product</h4>
                                                            <!-- user category -->
                                                            <p class="suspend_user_category"> Walk-In Customer
                                                            </p>
                                                            <p class="suspend_total_item">Total Items:
                                                                <span>4</span>
                                                            </p>
                                                            <p class="suspend_total_amount">Total:
                                                                <span>31055</span>৳
                                                            </p>
                                                            <p class="suspend_userid">0066</p>
                                                        </div>
                                                        <!-- footer -->
                                                        <div class="suspend_note_footer">
                                                            <div
                                                                class="d-flex align-items-center justify-content-between">
                                                                <p class="suspend_date">12-08-2023</p>
                                                                <!-- action -->
                                                                <div class="suspend_note_action">
                                                                    <button
                                                                        class="btn_main footer_innerbtn misty-color">
                                                                            <span><i
                                                                                    class="fa-solid fa-pen-to-square"></i></span>
                                                                    </button>
                                                                    <button
                                                                        class="btn_main footer_innerbtn bg-navy">
                                                                            <span><i
                                                                                    class="fa-solid fa-trash"></i></span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <!-- suspend item-->
                                                    <div class="suspend_noteItem">
                                                        <!-- content -->
                                                        <div class="suspend_note_content">
                                                            <!-- title -->
                                                            <h4 class="suspend_note_title"> Not Sale This
                                                                product</h4>
                                                            <!-- user category -->
                                                            <p class="suspend_user_category"> Walk-In Customer
                                                            </p>
                                                            <p class="suspend_total_item">Total Items:
                                                                <span>4</span>
                                                            </p>
                                                            <p class="suspend_total_amount">Total:
                                                                <span>31055</span>৳
                                                            </p>
                                                            <p class="suspend_userid">0066</p>
                                                        </div>
                                                        <!-- footer -->
                                                        <div class="suspend_note_footer">
                                                            <div
                                                                class="d-flex align-items-center justify-content-between">
                                                                <p class="suspend_date">12-08-2023</p>
                                                                <!-- action -->
                                                                <div class="suspend_note_action">
                                                                    <button
                                                                        class="btn_main footer_innerbtn misty-color">
                                                                            <span><i
                                                                                    class="fa-solid fa-pen-to-square"></i></span>
                                                                    </button>
                                                                    <button
                                                                        class="btn_main footer_innerbtn bg-navy">
                                                                            <span><i
                                                                                    class="fa-solid fa-trash"></i></span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <!-- suspend item-->
                                                    <div class="suspend_noteItem">
                                                        <!-- content -->
                                                        <div class="suspend_note_content">
                                                            <!-- title -->
                                                            <h4 class="suspend_note_title"> Not Sale This
                                                                product</h4>
                                                            <!-- user category -->
                                                            <p class="suspend_user_category"> Walk-In Customer
                                                            </p>
                                                            <p class="suspend_total_item">Total Items:
                                                                <span>4</span>
                                                            </p>
                                                            <p class="suspend_total_amount">Total:
                                                                <span>31055</span>৳
                                                            </p>
                                                            <p class="suspend_userid">0066</p>
                                                        </div>
                                                        <!-- footer -->
                                                        <div class="suspend_note_footer">
                                                            <div
                                                                class="d-flex align-items-center justify-content-between">
                                                                <p class="suspend_date">12-08-2023</p>
                                                                <!-- action -->
                                                                <div class="suspend_note_action">
                                                                    <button
                                                                        class="btn_main footer_innerbtn misty-color">
                                                                            <span><i
                                                                                    class="fa-solid fa-pen-to-square"></i></span>
                                                                    </button>
                                                                    <button
                                                                        class="btn_main footer_innerbtn bg-navy">
                                                                            <span><i
                                                                                    class="fa-solid fa-trash"></i></span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- modal footer -->
                                    <div class="modal-footer">
                                        <button type="button" class="btn_main footer_innerbtn bg-navy"
                                                data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!--  fullsecreen button -->
                        <button type="button" title="Click Fullsecreen" class="btn_main header_btn bg-primary"
                                id="fullsecreen_btn">
                            <span><i class="fa-solid fa-expand"></i></span>
                        </button>

                        <!-- calculator -->
                        <div class="position-relative">
                            <!--  calculator button -->
                            <button type="button" title="Calculator" class="btn_main header_btn bg-info"
                                    id="calculator_btn">
                                <span><i class="fa-solid fa-calculator"></i></span>
                            </button>
                            <!-- calculator -->
                            <div class="calculator" id="calculator">
                                <div class="display">
                                    <span id="current-calc"></span>
                                    <span id="result">0</span>
                                </div>
                                <div class="cal_row">
                                    <span data-key="Backspace" id="other">&#8592;</span>
                                    <span data-key="?" id="other">&plusmn;</span>
                                    <span data-key="%" id="operator">&percnt;</span>
                                    <span data-key="/" id="operator">&divide;</span>
                                </div>
                                <div class="cal_row">
                                    <span data-key="7" id="num">7</span>
                                    <span data-key="8" id="num">8</span>
                                    <span data-key="9" id="num">9</span>
                                    <span data-key="*" id="operator">&times;</span>
                                </div>
                                <div class="cal_row">
                                    <span data-key="4" id="num">4</span>
                                    <span data-key="5" id="num">5</span>
                                    <span data-key="6" id="num">6</span>
                                    <span data-key="-" id="operator">&minus;</span>
                                </div>
                                <div class="cal_row">
                                    <span data-key="1" id="num">1</span>
                                    <span data-key="2" id="num">2</span>
                                    <span data-key="3" id="num">3</span>
                                    <span data-key="+" id="operator">&plus;</span>
                                </div>
                                <div class="cal_row">
                                    <span data-key="Delete" id="del">CE</span>
                                    <span data-key="0" id="num">0</span>
                                    <span data-key="." id="other">.</span>
                                    <span data-key="Enter" id="equ">&equals;</span>
                                </div>
                            </div>
                        </div>

                        <!--  register details -->
                        <button type="button" title="Register Details" class="btn_main header_btn btn-success"
                                data-bs-target="#register_details" data-bs-toggle="modal">
                            <span><i class="fa-solid fa-briefcase"></i></span>
                        </button>
                        <!-- register modal -->
                        <div class="modal fade" id="register_details">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <!-- modal header -->
                                    <div class="modal-header">
                                        <h2 class="modal-title">Register Details ( 9th Aug, 2023 10:29 AM - 12th
                                            Aug, 2023 03:26 PM )</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <!-- modal body -->
                                    <div class="modal-body">
                                        <div class="col-sm-12">
                                            <table class="table register_modaltable table-bordered table-striped">
                                                <tbody>
                                                <tr>
                                                    <th>Payment Method</th>
                                                    <th>Sell</th>
                                                    <th>Expense</th>
                                                </tr>
                                                <tr>
                                                    <td> Cash in hand: </td>
                                                    <td>
                                                        <span class="display_currency">300.00 ৳</span>
                                                    </td>
                                                    <td>--</td>
                                                </tr>
                                                <tr>
                                                    <td> Cash Payment: </td>
                                                    <td>
                                                        <span class="display_currency">61,683.75 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Cheque Payment: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Card Payment: </td>
                                                    <td>
                                                        <span class="display_currency">1,883.75 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Bank Transfer: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Advance payment: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 1: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 2: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 3: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 4: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 5: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 6: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 7: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Other Payments: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <hr class="my-3">
                                            <table class="table tableregsiter_sale table-bordered table-striped">
                                                <tbody>
                                                <tr>
                                                    <td> Total Sales: </td>
                                                    <td>
                                                        <span class="display_currency">63,567.50 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="danger">
                                                    <th>Total Refund</th>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th>Total Payment</th>
                                                    <td>
                                                        <span class="display_currency">61,983.75 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th> Credit Sales: </th>
                                                    <td>
                                                        <b><span class="display_currency">31,055.00
                                                                        ৳</span></b>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th> Total Sales: </th>
                                                    <td>
                                                        <b><span class="display_currency">94,622.50
                                                                        ৳</span></b>
                                                    </td>
                                                </tr>
                                                <tr class="danger">
                                                    <th> Total Expense: </th>
                                                    <td>
                                                        <b><span class="display_currency">0.00 ৳</span></b>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <hr class="my-3">
                                            <div class="col-md-12">
                                                <h3 class="register_soldtable_title">Details of products sold</h3>
                                                <table class="table register_soldtable table-bordered">
                                                    <tbody>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Brands</th>
                                                        <th>Quantity</th>
                                                        <th>Total amount</th>
                                                    </tr>
                                                    <tr>
                                                        <td>1.</td>
                                                        <td></td>
                                                        <td> 23.0000</td>
                                                        <td>
                                                            <span class="display_currency">94,622.50 ৳</span>
                                                        </td>
                                                    </tr>
                                                    <!-- Final details -->
                                                    <tr class="success">
                                                        <th>#</th>
                                                        <th></th>
                                                        <th>23</th>
                                                        <th>
                                                            Grand Total:
                                                            <span class="display_currency"
                                                                  data-currency_symbol="true">94,622.50 ৳</span>
                                                        </th>
                                                    </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <hr class="my-3">
                                            <div class="row">
                                                <div class="col-lg-6">
                                                    <div class="register_ruleauth">
                                                        <ul>
                                                            <li>
                                                                <span class="register_ruleauth_title">User :</span>
                                                                <span>Sky Mart</span>
                                                            </li>
                                                            <li>
                                                                <span class="register_ruleauth_title">Email :</span>
                                                                <span>admin@gmail.com</span>
                                                            </li>
                                                            <li>
                                                                    <span class="register_ruleauth_title">Business
                                                                        Location :</span>
                                                                <span>SKY MART</span>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- modal footer -->
                                    <div class="modal-footer">
                                        <button type="button" onclick="window.print()"
                                                class="btn_main footer_innerbtn misty-color">Print</button>
                                        <button type="button" class="btn_main footer_innerbtn bg-navy"
                                                data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- close register -->
                        <button type="button" title="Close Register" data-bs-target="#close_register"
                                data-bs-toggle="modal" class="btn_main header_btn misty-color">
                            <span><i class="fa-solid fa-xmark"></i></span>
                        </button>

                        <!-- close register modal -->
                        <div class="modal fade" id="close_register">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <!-- modal header -->
                                    <div class="modal-header">
                                        <h2 class="modal-title">Current Register ( 9th Aug, 2023 10:29 AM - 12th
                                            Aug, 2023 05:07 PM)</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <!-- modal body -->
                                    <div class="modal-body">
                                        <div class="col-sm-12">
                                            <table class="table register_modaltable table-bordered table-striped">
                                                <tbody>
                                                <tr>
                                                    <th>Payment Method</th>
                                                    <th>Sell</th>
                                                    <th>Expense</th>
                                                </tr>
                                                <tr>
                                                    <td> Cash in hand: </td>
                                                    <td>
                                                        <span class="display_currency">300.00 ৳</span>
                                                    </td>
                                                    <td>--</td>
                                                </tr>
                                                <tr>
                                                    <td> Cash Payment: </td>
                                                    <td>
                                                        <span class="display_currency">61,683.75 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Cheque Payment: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Card Payment: </td>
                                                    <td>
                                                        <span class="display_currency">1,883.75 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Bank Transfer: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Advance payment: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 1: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 2: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 3: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 4: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 5: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 6: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Custom Payment 7: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td> Other Payments: </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <hr class="my-3">
                                            <table class="table tableregsiter_sale table-bordered table-striped">
                                                <tbody>
                                                <tr>
                                                    <td> Total Sales: </td>
                                                    <td>
                                                        <span class="display_currency">63,567.50 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="danger">
                                                    <th>Total Refund</th>
                                                    <td>
                                                        <span class="display_currency">0.00 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th>Total Payment</th>
                                                    <td>
                                                        <span class="display_currency">61,983.75 ৳</span>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th> Credit Sales: </th>
                                                    <td>
                                                        <b><span class="display_currency">31,055.00
                                                                        ৳</span></b>
                                                    </td>
                                                </tr>
                                                <tr class="success">
                                                    <th> Total Sales: </th>
                                                    <td>
                                                        <b><span class="display_currency">94,622.50
                                                                        ৳</span></b>
                                                    </td>
                                                </tr>
                                                <tr class="danger">
                                                    <th> Total Expense: </th>
                                                    <td>
                                                        <b><span class="display_currency">0.00 ৳</span></b>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <hr class="my-3">
                                            <div class="col-md-12">
                                                <h3 class="register_soldtable_title">Details of products sold</h3>
                                                <table class="table register_soldtable table-bordered">
                                                    <tbody>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Brands</th>
                                                        <th>Quantity</th>
                                                        <th>Total amount</th>
                                                    </tr>
                                                    <tr>
                                                        <td>1.</td>
                                                        <td></td>
                                                        <td> 23.0000</td>
                                                        <td>
                                                            <span class="display_currency">94,622.50 ৳</span>
                                                        </td>
                                                    </tr>
                                                    <!-- Final details -->
                                                    <tr class="success">
                                                        <th>#</th>
                                                        <th></th>
                                                        <th>23</th>
                                                        <th>
                                                            Grand Total:
                                                            <span class="display_currency"
                                                                  data-currency_symbol="true">94,622.50 ৳</span>
                                                        </th>
                                                    </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <hr class="my-3">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Total Cash:</label>
                                                        <!-- Expense -->
                                                        <input type="text" class="form-control rounded-0"
                                                               value="61,983.75">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Total Card Slips:</label>
                                                        <!-- Expense -->
                                                        <input type="text" class="form-control rounded-0" value="0">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Total cheques:</label>
                                                        <!-- Expense -->
                                                        <input type="text" class="form-control rounded-0" value="0">
                                                    </div>
                                                </div>
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="" class="form-label">Closing Note:</label>
                                                        <textarea class="form-control rounded-0" rows="" id=""
                                                                  name="" cols="50"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <hr class="my-3">
                                            <div class="row">
                                                <div class="col-lg-6">
                                                    <div class="register_ruleauth">
                                                        <ul>
                                                            <li>
                                                                <span class="register_ruleauth_title">User :</span>
                                                                <span>Sky Mart</span>
                                                            </li>
                                                            <li>
                                                                <span class="register_ruleauth_title">Email :</span>
                                                                <span>admin@gmail.com</span>
                                                            </li>
                                                            <li>
                                                                    <span class="register_ruleauth_title">Business
                                                                        Location :</span>
                                                                <span>SKY MART</span>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- modal footer -->
                                    <div class="modal-footer">
                                        <button type="button"
                                                class="btn_main footer_innerbtn misty-color">Cancel</button>
                                        <button type="button" class="btn_main footer_innerbtn bg-navy"
                                                data-bs-dismiss="modal">Close Register</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- POS Orders & Dashboard navigation -->
                        <a href="{{ route('branch.pos-order.index') }}" title="POS Order List" class="btn_main header_btn bg-navy text-decoration-none d-inline-flex align-items-center px-2">
                            <span><i class="fa-solid fa-receipt me-1"></i> Orders</span>
                        </a>
                        <a href="{{ route('branch.dashboard') }}" title="Go Back to Dashboard" class="btn_main header_btn opacity-color text-decoration-none d-inline-flex align-items-center px-2"
                                id="back__btn">
                            <span><i class="fa-solid fa-arrow-left me-1"></i> Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<!-- pos header end -->

<!-- content main -->
<div class="content_main py-4">
    <!-- container -->
    <div class="container-fluid">
        <div class="row flex-row-reverse g-3">
            <!-- cart column -->
            <div class="col-lg-5 pos-right-col">
                <!-- cart box -->
                <div class="cart__box">
                    <!-- card box header -->
                    <div class="card_box_header mb-3">
                        <div class="row gx-2 mb-3">
                            <div class="col-6">
                                <div class="input-group">
                                    <div class="flex-grow-1" style="width: 1%; min-width: 0;">
                                        <select name="customer_id" id="customer_id" class="form-select select2-customer w-100" style="border-radius: 0;">
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $customer)
                                                <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" class="input-group-text rounded-0 bg-navy add_btn" data-bs-target="#addcustomer_modal" data-bs-toggle="modal" title="Add Customer">
                                        <i class="fa-solid fa-circle-plus"></i>
                                    </button>
                                </div>
                                <div id="customer_error_msg" class="text-danger small mt-1" style="display: none; font-size: 11px;">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i> Customer selection is required.
                                </div>
                            </div>
                             <div class="col-6">
                                <div class="input-group">
                                    <input class="form-control rounded-0" type="text" id="cart_product_search" placeholder="Scan Barcode / Enter SKU or Product Name">
                                    <a href="{{ route('branch.product.create') }}" target="_blank" class="input-group-text rounded-0 bg-navy add_btn text-decoration-none" title="Create New Product">
                                        <i class="fa-solid fa-circle-plus text-white"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- add user modal -->
                        <div class="modal fade" id="addcustomer_modal">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h2 class="modal-title">Add a new contact</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form id="add_customer_form">
                                        @csrf
                                        <div class="modal-body">
                                            <div class="addcontact_row">
                                                <div class="row gy-3">
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="form-label">Name:</label>
                                                            <input type="text" name="name" class="form-control rounded-0" placeholder="Name" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="form-label">Phone:</label>
                                                            <input type="tel" name="phone" class="form-control rounded-0" placeholder="Phone" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="form-label">Email:</label>
                                                            <input type="email" name="email" class="form-control rounded-0" placeholder="Email (Optional)">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="form-label">Address:</label>
                                                            <textarea name="address[]" class="form-control rounded-0" placeholder="Address (Optional)" rows="3"></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" class="btn_main footer_innerbtn misty-color">Save</button>
                                            <button type="button" class="btn_main footer_innerbtn bg-navy" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>



                        <!-- add new product -->
                        <div class="modal fade" id="add_product">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h2 class="modal-title">Add new product</h2>
                                        <button class="btn btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form action="" class="addproduct_modalrow">
                                            <div class="row gy-3">
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Product Name:</label><input type="text" class="form-control rounded-0"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">SKU:</label><input type="text" class="form-control rounded-0"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Barcode Type:</label><select class="form-select rounded-0"><option value="" hidden selected>Please Select</option><option value="">A</option><option value="">B</option><option value="">C</option></select></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Unit:</label><select class="form-select rounded-0"><option value="" hidden selected>Please Select</option><option value="">Pieces</option><option value="">Box</option></select></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Brand:</label><select class="form-select rounded-0"><option value="" hidden selected>Please Select</option><option value="">China</option><option value="">Itali</option><option value="">USA</option></select></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Category:</label><select class="form-select rounded-0"><option value="" hidden selected>Please Select</option><option value="">Silk</option><option value="">Reshmi</option></select></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Quantity:</label><input type="number" class="form-control rounded-0"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Selling Price:</label><input type="number" class="form-control rounded-0"></div></div>
                                                <div class="col-md-4"><div class="form-group"><label class="form-label">Product Image:</label><input type="file" class="form-control rounded-0"></div></div>
                                                <div class="col-md-12"><div class="form-group"><label class="form-label">Product Descreption:</label><textarea rows="5" class="form-control rounded-0"></textarea></div></div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn_main footer_innerbtn misty-color">Save</button>
                                        <button type="button" class="btn_main footer_innerbtn bg-navy" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- product table content -->
                    <div class="product__table_content">
                        <!-- product table -->
                        <div class="product__table">
                            <!-- table -->
                            <table class="table table-condensed table-bordered pos-cart-table w-100 mb-0">
                                <!-- table header -->
                                <thead>
                                <tr>
                                    <th class="text-center" style="width: 32px;">#</th>
                                    <th class="text-start">Product</th>
                                    <th class="text-center" style="width: 102px;">Qty</th>
                                    <th class="text-center" style="width: 126px;">Discount</th>
                                    <th class="text-end" style="width: 96px;">Subtotal</th>
                                    <th class="text-center" style="width: 44px;">Act</th>
                                </tr>
                                </thead>
                                <tbody id="cart_table_body">
                                    <tr>
                                        <td colspan="6" class="text-center p-4 text-muted">No items in cart</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Final Summary Section -->
                        <div class="pos-final-summary p-3 border-top">
                            <div class="mb-2 d-flex flex-wrap align-items-center" style="gap: 18px;">
                                <div>
                                    <span class="fw-bold">Items:</span>
                                    <span id="total_items" class="fw-bold">0</span>
                                </div>
                                <div>
                                    <span class="fw-bold">Total Product:</span>
                                    <span id="total_quantity" class="fw-bold">0</span>
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-secondary">Sub total :</span>
                                <span class="text-secondary fw-bold">৳ <span id="summary_subtotal">0.00</span></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-secondary">Product Discount:</span>
                                <span class="text-secondary fw-bold">- ৳ <span id="summary_product_discount">0.00</span></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-secondary">Extra Discount:</span>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm p-0 border-0" data-bs-toggle="modal" data-bs-target="#discount_modal">
                                        <i class="fa-solid fa-edit text-dark small"></i>
                                    </button>
                                    <span class="text-secondary fw-bold">- ৳ <span id="summary_extra_discount">0.00</span></span>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-secondary">Promotional Discount :</span>
                                <span class="text-secondary fw-bold">- ৳ <span id="summary_promotional_discount">0.00</span></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary">Delivery Charge :</span>
                                <span class="text-secondary fw-bold">৳ <span id="summary_delivery_charge">0.00</span></span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center mt-3 mb-4">
                                <h3 class="fw-bold m-0">Total :</h3>
                                <h3 class="fw-bold m-0 text-navy">৳ <span id="summary_total" class="total-amount">0.00</span></h3>
                                <input type="hidden" id="summary_total_input" value="0">
                            </div>

                            <div class="payment-methods-section mb-3">
                                <p class="small text-secondary fw-bold mb-2">Payment Method</p>
                                <div class="d-flex gap-2 payment_methods_wrapper">
                                    <button type="button" class="btn btn-navy btn-sm px-3 py-2 rounded-0 active payment-method-btn" data-method="Cash">Cash</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-0 payment-method-btn" data-method="Bank">Bank</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-0 payment-method-btn" data-method="Nagad">Nagad</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-0 payment-method-btn" data-method="Bkash">Bkash</button>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary">Paid Amount :</span>
                                <input type="number" class="form-control form-control-sm text-end w-50 bg-light border-0 py-2" id="summary_paid_amount" value="0">
                            </div>

                             <div class="d-flex justify-content-between align-items-center mb-3">
                                 <span class="text-secondary">Due Amount :</span>
                                 <span class="text-secondary fw-bold">৳ <span id="summary_due_amount">0.00</span></span>
                             </div>

                             <div class="d-flex justify-content-between align-items-center mb-4">
                                 <span class="text-secondary">Change Amount :</span>
                                 <span class="text-secondary fw-bold">৳ <span id="summary_change_amount">0.00</span></span>
                             </div>

                            <div class="d-flex gap-2 mt-3 mb-2">
                                <button type="button" id="cancel_order" class="btn btn-outline-danger flex-fill py-2 rounded-0">Cancel Order</button>
                                <button type="button" id="save_and_print_order" class="btn flex-fill py-2 text-white rounded-0" style="background-color: #0f766e;"><i class="fas fa-print me-1"></i> Save &amp; Print</button>
                                <button type="button" id="place_order" class="btn btn-navy flex-fill py-2 text-white rounded-0" style="background-color: #001f3f;">Place Order</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- product column -->
            <div class="col-lg-7 pos-left-col">
                <!-- pos product -->
                <div class="pos__productcontent">
                    <div class="product__header__filter">
                        <div class="single__filter">
                            <select name="category_id" id="category_filter" class="form-select select2">
                                <option value="">All Categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="single__filter">
                            <select name="sub_category_id" id="sub_category_filter" class="form-select select2">
                                <option value="">All Sub-Categories</option>
                            </select>
                        </div>
                        <div class="single__filter">
                            <div class="position-relative w-100">
                                <input type="search" id="product_search" class="form-control" placeholder="Search product...">
                                <i class="fa fa-search position-absolute" style="right: 10px; top: 7px; pointer-events: none;"></i>
                            </div>
                        </div>
                    </div>
                    <!-- pos product -->
                    <div class="pos__product_wrapper mt-3" id="pos_product_list">
                        <!-- Products will be loaded here via AJAX -->
                    </div>
                    <div id="load_more_loader" class="text-center my-3" style="display: none;">
                        <button id="load_more_btn" class="btn btn-navy" onclick="loadProducts(true)" style="padding: 8px 24px; font-weight: bold; border-radius: 6px;">Load More</button>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- content main end-->

<!-- footer modal list -->

<!-- suspend modal -->
<div class="modal fade" id="suspend_modalnote">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- modal header -->
            <div class="modal-header">
                <h2 class="modal-title">Suspend Sale</h2>
                <button class="btn btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- modal body -->
            <div class="modal-body">
                <div class="suspend_notebody">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="" class="form-label">Suspend Note:</label>
                                <textarea class="form-control rounded-0" rows="" id="" name="" cols="50"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- modal footer -->
            <div class="modal-footer">
                <button type="submit" class="btn_main footer_innerbtn misty-color">Save</button>
                <button type="button" class="btn_main footer_innerbtn bg-navy"
                        data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- card modal -->
<div class="modal fade" id="card_payment">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- modal header -->
            <div class="modal-header">
                <h2 class="modal-title">Suspend Sale</h2>
                <button class="btn btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- modal body -->
            <div class="modal-body">
                <div class="cardpayment_body">
                    <div class="row gy-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="" class="form-label">Card Number:</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0" placeholder="Card Number">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="" class="form-label">Card holder name:</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0" placeholder="Card holder name">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="" class="form-label">Card Transaction No.</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0"
                                       placeholder="Card Transaction No.">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="" class="form-label">Card Type</label>
                                <!-- card type no -->
                                <select name="" id="" class="rounded-0 form-select">
                                    <option value="">Visa</option>
                                    <option value="">Master Card</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="" class="form-label">Month</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0" placeholder="Month">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="" class="form-label">Year</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0" placeholder="Year">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="" class="form-label">Security Code</label>
                                <!-- Reference no -->
                                <input type="text" class="form-control rounded-0" placeholder="Security Code">
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <!-- modal footer -->
            <div class="modal-footer">
                <button type="submit" class="btn_main footer_innerbtn misty-color">Save</button>
                <button type="button" class="btn_main footer_innerbtn bg-navy"
                        data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- multiple payment -->
<div class="modal fade" id="multiple_payment">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- modal header -->
            <div class="modal-header">
                <h2 class="modal-title">Payment</h2>
                <button class="btn btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- modal body -->
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-9">
                        <!-- payment -->
                        <div class="payment_row mt-4">
                            <div class="row gy-3">
                                <div class="col-md-6">
                                    <label for="" class="form-label">Amount:</label>
                                    <div class="input-group">
                                        <button class="input-group-text rounded-0">
                                            <i class="fa-solid fa-money-bill"></i>
                                        </button>
                                        <!-- amount -->
                                        <input type="number" class="form-control rounded-0">
                                    </div>
                                </div>
                                <!-- payment method -->
                                <div class="col-md-6">
                                    <label for="" class="form-label">Payment Method:</label>
                                    <select name="" id="paymentMethod" class="paymentMethod form-select rounded-0">
                                        <option value="" selected hidden>Select Payment</option>
                                        <option value="Cash">Cash</option>
                                        <option value="Bank">Bank</option>
                                        <option value="Nagad">Nagad</option>
                                        <option value="Bkash">Bkash</option>
                                        <option value="Card">Card</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <!-- card payment row -->
                                <div class="cardpayment_row">
                                    <div class="row gy-3">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="" class="form-label">Card
                                                    Number:</label>
                                                <!-- Reference no -->
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Card Number">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="" class="form-label">Card holder
                                                    name:</label>
                                                <!-- Reference no -->
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Card holder name">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="" class="form-label">Card
                                                    Transaction No:</label>
                                                <!-- Reference no -->
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Card Transaction No">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="" class="form-label">Card
                                                    Type:</label>
                                                <!-- Reference no -->
                                                <select name="" id="" class="form-select rounded-0">
                                                    <option value="" selected hidden>Select Card
                                                    </option>
                                                    <option value="">Credit Card</option>
                                                    <option value="">Debit Card</option>
                                                    <option value="">Visa</option>
                                                    <option value="">Master Card</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="" class="form-label">Month</label>
                                                <!-- Reference no -->
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Month">
                                            </div>
                                        </div>
                                        <!-- payment note -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="" class="form-label">Year:</label>
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Year">
                                            </div>
                                        </div>
                                        <!-- payment note -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="" class="form-label">Security
                                                    Code:</label>
                                                <input type="text" class="form-control rounded-0"
                                                       placeholder="Security Code">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- checque payment row -->
                                <div class="cheque_payment_row">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="" class="form-label">Cheque
                                                    No.</label>
                                                <input type="text" class="form-control rounded-0">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- checque payment row -->
                                <div class="bank_payment_row">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="" class="form-label">Bank Account
                                                    No.</label>
                                                <input type="text" class="form-control rounded-0">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- cutomer payment row -->
                                <div class="cutomer_payment_row">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="" class="form-label">Transaction
                                                    No.</label>
                                                <input type="text" class="form-control rounded-0">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- payment note -->
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="" class="form-label">Payment note:</label>
                                        <textarea class="form-control rounded-0" rows="" id="" name=""
                                                  cols="50"></textarea>
                                    </div>
                                </div>

                                <!-- add payment row -->
                                <div class="add_payment_row mb-3">
                                    <button class="btn_main bg-navy w-100 p-2">Add Payment Row</button>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="" class="form-label">Sell note:</label>
                                            <textarea class="form-control rounded-0" rows="" id="sell_note" name="sell_note"
                                                      cols="50"></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="" class="form-label">Staff note:</label>
                                            <textarea class="form-control rounded-0" rows="" id="staff_note" name="staff_note"
                                                      cols="50"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="box box-solid bg-orange">
                            <div class="paybox_body row">
                                <div class="col-12">
                                    <strong>
                                        Total Items:
                                    </strong>
                                    <br>
                                    <span class="lead text-bold total_quantity">1.00</span>
                                </div>
                                <div class="col-12">
                                    <hr>
                                    <strong>
                                        Total Payable:
                                    </strong>
                                    <br>
                                    <span class="lead text-bold total_payable_span">1,521.25 ৳</span>
                                </div>
                                <div class="col-12">
                                    <hr>
                                    <strong>
                                        Total Paying:
                                    </strong>
                                    <br>
                                    <span class="lead text-bold total_paying">1,521.25 ৳</span>
                                </div>
                                <div class="col-12">
                                    <hr>
                                    <strong>
                                        Change Return:
                                    </strong>
                                    <br>
                                    <span class="lead text-bold change_return_span">0.00 ৳</span>
                                </div>
                                <div class="col-12">
                                    <hr>
                                    <strong>
                                        Balance:
                                    </strong>
                                    <br>
                                    <span class="lead text-bold balance_due">0.00 ৳</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- modal footer -->
            <div class="modal-footer">
                <button type="submit" class="btn_main footer_innerbtn misty-color">Save</button>
                <button type="button" class="btn_main footer_innerbtn bg-navy"
                        data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- pos footer -->
<footer class="pos_footer">
    <!-- container -->
    <div class="container-fluid">
        <!-- wrapper -->
        <div class="pos_footer_wrapper">
            <!-- pos footer button -->
            <div class="pos_footer_btn d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('branch.pos-order.due-list') }}" target="_blank" class="btn_main bg-purple footer_innerbtn text-decoration-none">
                    <span><i class="fa-solid fa-file-invoice-dollar me-1"></i></span> POS Due List
                </a>
                <button type="button" id="cash_payment_btn" class="btn_main btn-success footer_innerbtn">
                    <span><i class="fas fa-money-check-alt me-1"></i></span> Quick Full Cash
                </button>
            </div>
            <!-- recent transection -->
            <button type="button" id="recent_transactions_btn" class="btn_main bg-navy footer_innerbtn">
                <span><i class="fas fa-clock me-1"></i></span> Recent Transactions
            </button>
        </div>
    </div>
</footer>
<!-- pos footer end -->

<!-- Recent Transactions Modal -->
<div class="modal fade" id="recent_transactions_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom py-3" style="background: #f8fafc;">
                <h5 class="modal-title fw-bold mb-0" style="font-size: 16px; color: #0f172a;">
                    <i class="fas fa-clock me-2 text-dark"></i> Recent POS Transactions
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="width: 28px; height: 28px; box-shadow: none;"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead style="background: #001f3f; color: #fff;">
                            <tr>
                                <th class="py-2 ps-3">Order No</th>
                                <th class="py-2">Date</th>
                                <th class="py-2">Customer</th>
                                <th class="py-2 text-end">Payable</th>
                                <th class="py-2 text-end">Paid</th>
                                <th class="py-2 text-end">Due</th>
                                <th class="py-2 text-center">Status</th>
                                <th class="py-2 text-center pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody id="recent_transactions_tbody">
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-3 justify-content-between">
                <a href="{{ route('branch.pos-order.index') }}" target="_blank" class="btn btn-outline-dark btn-sm">View All POS Orders</a>
                <button type="button" class="btn btn-navy btn-sm text-white px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!-- Instant Stock Update Modal -->
<div class="modal fade" id="instant_stock_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow">
            <form id="instant_stock_form">
                <div class="modal-header border-bottom py-3" style="background: #f8fafc;">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0" style="font-size: 16px; color: #0f172a;">
                        <span class="d-inline-flex align-items-center justify-content-center rounded" style="width: 28px; height: 28px; background: #001f3f; color: #fff; font-size: 13px;">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </span>
                        Instant Stock Update
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="width: 28px; height: 28px; box-shadow: none;"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="instant_stock_product_id" name="product_id">
                    <div class="d-flex align-items-center gap-3 p-2 mb-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <img id="instant_stock_product_img" src="{{ asset('images/no-image.png') }}" alt="Product" style="width: 46px; height: 46px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff;">
                        <div class="overflow-hidden flex-grow-1">
                            <div id="instant_stock_product_name" class="fw-bold text-dark text-truncate" style="font-size: 14px;">Product Name</div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="small text-secondary">Current Stock:</span>
                                <span id="instant_stock_current" class="badge bg-secondary" style="font-size: 11.5px;">0</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="instant_stock_add_qty" class="form-label fw-bold small text-dark mb-1">Add Stock Quantity <span class="text-danger">*</span></label>
                        <input type="number" min="1" step="1" class="form-control rounded" id="instant_stock_add_qty" name="add_quantity" placeholder="Enter quantity to increase (e.g. 10)" required>
                        <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                            <span class="small text-muted">New Total Stock Preview:</span>
                            <span id="instant_stock_preview" class="fw-bold text-success" style="font-size: 13.5px;">0</span>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label for="instant_stock_note" class="form-label small text-secondary mb-1">Note (Optional)</label>
                        <input type="text" class="form-control form-control-sm rounded" id="instant_stock_note" name="note" placeholder="Instant stock addition from POS">
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-3 justify-content-end gap-2">
                    <button type="button" class="btn btn-light btn-sm px-3 py-2 rounded" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="submit_instant_stock_btn" class="btn btn-navy btn-sm px-4 py-2 text-white rounded">
                        <i class="fa-solid fa-plus me-1"></i> Increase Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Discount Modal -->
<div class="modal fade" id="discount_modal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <!-- modal header -->
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Update Discount</h5>
                <button class="btn btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- modal body -->
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="" class="form-label text-secondary small">Discount</label>
                            <input type="number" id="modal_discount_amount" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="" class="form-label text-secondary small">Type</label>
                            <select id="modal_discount_type" class="form-select">
                                <option value="amount">Amount (৳)</option>
                                <option value="percentage">Percentage (%)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <!-- modal footer -->
            <div class="modal-footer border-0 justify-content-end gap-2">
                <button type="button" id="reset_discount" class="btn btn-light px-4 py-2 rounded">Reset</button>
                <button type="button" id="submit_discount" class="btn btn-navy px-4 py-2 text-white rounded" style="background-color: #001f3f;">Submit</button>
            </div>
        </div>
    </div>
</div>

<!-- jquery link -->
<script src="{{asset('admin/pos/assets/js/jquery.min.js')}}"></script>
<!-- bootstrap js -->
<script src="{{asset('admin/pos/assets/js/bootstrap.bundle.min.js')}}"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Toastr JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- main js -->
<script src="{{asset('admin/pos/assets/js/calculator.js')}}"></script>
<script src="{{asset('admin/pos/assets/js/app.js')}}"></script>
<script>
$(document).ready(function() {
    // Toastr Configuration
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "timeOut": "3000"
    };

    // Initialize Select2
    $('.select2').select2({
        width: '100%'
    });

    $('.select2-customer').select2({
        width: '100%',
        placeholder: 'Select Customer'
    });

    // Realtime Customer Validation Clear
    $('#customer_id').on('change', function() {
        if ($(this).val()) {
            $(this).removeClass('is-invalid');
            $(this).next('.select2-container').find('.select2-selection').css({
                'border': '',
                'background-color': ''
            });
            $('#customer_error_msg').slideUp(150);
        }
    });

    let currentOffset = 0;
    let currentLimit = 30;
    let isLoading = false;

    window.loadProducts = function(append = false) {
        if (isLoading) return;

        isLoading = true;

        if (!append) {
            currentOffset = 0;
            currentLimit = 30;
            $('#pos_product_list').html('<div class="w-100 d-flex justify-content-center align-items-center" style="grid-column: 1 / -1; min-height: 200px;"><div class="spinner-border text-primary" role="status"></div></div>');
            $('#load_more_btn').hide();
        } else {
            $('#load_more_btn').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...').prop('disabled', true);
        }

        const category_id = $('#category_filter').val();
        const sub_category_id = $('#sub_category_filter').val();
        const search = $('#product_search').val();

        $.ajax({
            url: "{{ route('branch.pos.getProducts') }}",
            type: "GET",
            data: {
                category_id: category_id,
                sub_category_id: sub_category_id,
                search: search,
                offset: currentOffset,
                limit: currentLimit
            },
            success: function(response) {
                if (append) {
                    $('#pos_product_list').append(response.html);
                } else {
                    $('#pos_product_list').html(response.html);
                }

                if (response.has_more) {
                    $('#load_more_loader').show();
                    $('#load_more_btn').show().html('Load More').prop('disabled', false);
                    currentOffset += currentLimit;
                    currentLimit = 15;
                } else {
                    $('#load_more_loader').hide();
                    $('#load_more_btn').hide();
                }

                isLoading = false;
            },
            error: function() {
                isLoading = false;
                if (!append) {
                    $('#pos_product_list').html('<div class="col-12 text-center py-5 text-danger">Failed to load products</div>');
                } else {
                    $('#load_more_btn').html('Load More').prop('disabled', false);
                    toastr.error('Failed to load more products.');
                }
            }
        });
    }

    // Initial load
    loadProducts();

    // Filters
    $('#category_filter').on('change', function() {
        const category_id = $(this).val();

        // Load subcategories
        if (category_id) {
            $.ajax({
                url: "{{ route('branch.pos.getSubcategories', ['id' => ':id']) }}".replace(':id', category_id),
                type: "GET",
                success: function(subcategories) {
                    let options = '<option value="">All Sub-Categories</option>';
                    subcategories.forEach(sub => {
                        options += `<option value="${sub.id}">${sub.name}</option>`;
                    });
                    $('#sub_category_filter').html(options).trigger('change.select2');
                }
            });
        } else {
            $('#sub_category_filter').html('<option value="">All Sub-Categories</option>').trigger('change.select2');
        }

        loadProducts();
    });

    $('#sub_category_filter').on('change', function() {
        loadProducts();
    });

    let searchTimer;
    $('#product_search, #cart_product_search').on('input', function() {
        const val = $(this).val();
        if ($(this).attr('id') === 'cart_product_search') {
            $('#product_search').val(val);
        } else {
            $('#cart_product_search').val(val);
        }
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            loadProducts();
        }, 400);
    });

    // Barcode / SKU Enter-key instant add to cart
    $('#cart_product_search').on('keydown', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const term = $.trim($(this).val());
        if (!term) return;

        clearTimeout(searchTimer);
        $.ajax({
            url: "{{ route('branch.pos.getProducts') }}",
            type: "GET",
            data: {
                search: term,
                barcode_scan: 1,
                limit: 30
            },
            success: function(res) {
                if (res && res.exact_item) {
                    const p = res.exact_item;
                    if (p.isOutOfStock) {
                        toastr.warning(`"${p.name}" is currently out of stock!`);
                        return;
                    }
                    if (cart[p.id]) {
                        cart[p.id].stock = p.stock;
                        cart[p.id].isManufacturer = Boolean(p.isManufacturer);
                        if (cart[p.id].quantity < p.stock) {
                            cart[p.id].quantity++;
                        } else {
                            toastr.warning('No more stock available!');
                            return;
                        }
                    } else {
                        cart[p.id] = {
                            id: p.id,
                            name: p.name,
                            image: p.image,
                            price: parseFloat(p.price),
                            quantity: 1,
                            stock: parseInt(p.stock, 10),
                            isManufacturer: Boolean(p.isManufacturer),
                            discountType: normalizeDiscountType(p.discountType),
                            discountAmount: Math.max(0, parseFloat(p.discountAmount) || 0)
                        };
                    }
                    updateCart();
                    $('#cart_product_search, #product_search').val('');
                    loadProducts();
                    toastr.success(`Added "${p.name}" to cart`);
                } else {
                    $('#pos_product_list').html(res.html);
                    toastr.info('No exact barcode/SKU match — showing matching products.');
                }
            }
        });
    });

    // Recent POS Transactions modal loader
    $('#recent_transactions_btn').on('click', function() {
        const modalEl = document.getElementById('recent_transactions_modal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        $('#recent_transactions_tbody').html('<tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading recent orders...</td></tr>');
        modal.show();

        $.ajax({
            url: "{{ route('branch.pos.recentOrders') }}",
            type: "GET",
            success: function(res) {
                if (!res.orders || !res.orders.length) {
                    $('#recent_transactions_tbody').html('<tr><td colspan="8" class="text-center py-4 text-muted">No recent POS transactions found.</td></tr>');
                    return;
                }
                let rows = '';
                res.orders.forEach(function(o) {
                    const statusBadge = o.order_status === 'completed'
                        ? '<span class="badge bg-success">Completed</span>'
                        : (o.order_status === 'cancelled'
                            ? '<span class="badge bg-danger">Cancelled</span>'
                            : `<span class="badge bg-warning text-dark">${escapeHtml(o.order_status)}</span>`);
                    rows += `
                        <tr>
                            <td class="ps-3 fw-bold">#${escapeHtml(o.order_number)}</td>
                            <td>${escapeHtml(o.order_date)}</td>
                            <td>
                                <div class="fw-semibold">${escapeHtml(o.customer_name)}</div>
                                ${o.customer_phone ? `<small class="text-muted">${escapeHtml(o.customer_phone)}</small>` : ''}
                            </td>
                            <td class="text-end fw-bold">৳ ${escapeHtml(o.payable_amount)}</td>
                            <td class="text-end text-success">৳ ${escapeHtml(o.paid_amount)}</td>
                            <td class="text-end ${o.has_due ? 'text-danger fw-bold' : 'text-muted'}">৳ ${escapeHtml(o.due_amount)}</td>
                            <td class="text-center">${statusBadge}</td>
                            <td class="text-center pe-3">
                                <a href="${escapeHtml(o.show_url)}" target="_blank" class="btn btn-sm btn-outline-dark py-0 px-2 me-1" title="View / Print Invoice"><i class="fa-solid fa-eye"></i></a>
                                <a href="${escapeHtml(o.pdf_url)}" class="btn btn-sm btn-outline-danger py-0 px-2" title="Download PDF"><i class="fa-solid fa-file-pdf"></i></a>
                            </td>
                        </tr>
                    `;
                });
                $('#recent_transactions_tbody').html(rows);
            },
            error: function() {
                $('#recent_transactions_tbody').html('<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load recent transactions.</td></tr>');
            }
        });
    });

    // Infinite Scrolling removed in favor of Load More button
    // Cart lives on the admin session: a reload keeps it, logout or expiry drops it.
    let savedCart = @json((object) ($posCart ?? []));
    let cart = {};
    if (savedCart && typeof savedCart === 'object') {
        Object.keys(savedCart).forEach(function (key) {
            const item = savedCart[key];
            if (item && item.id) {
                cart[item.id] = item;
            }
        });
    }
    let cartSaveTimer = null;
    let extraDiscount = {
        amount: 0,
        type: 'amount'
    };
    let selectedPaymentMethod = 'Cash';
    const promotionalOffers = @json($promotionalOffers ?? []);
    function normalizeDiscountType(rawType) {
        const t = String(rawType || '').toLowerCase();
        return (t === 'percentage' || t === 'percent') ? 'percentage' : 'fixed';
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function calcItemMetrics(item) {
        const price = Math.max(0, parseFloat(item.price) || 0);
        const qty = Math.max(1, parseInt(item.quantity, 10) || 1);
        const gross = Math.round(price * qty * 100) / 100;
        const dType = normalizeDiscountType(item.discountType);
        const rawVal = Math.max(0, parseFloat(item.discountAmount) || 0);

        let discount = 0;
        if (dType === 'percentage') {
            const pct = Math.min(100, rawVal);
            discount = Math.round((gross * pct) / 100 * 100) / 100;
        } else {
            discount = Math.round(rawVal * 100) / 100;
        }

        if (discount > gross) discount = gross;
        if (discount < 0) discount = 0;

        const net = Math.max(0, Math.round((gross - discount) * 100) / 100);
        return { price, qty, gross, discount, net, dType };
    }

    function findPromotionalOffer(productId, quantity) {
        const qty = parseInt(quantity, 10) || 0;
        const pid = parseInt(productId, 10);
        const matches = promotionalOffers.filter(function (offer) {
            return parseInt(offer.product_id, 10) === pid
                && qty >= parseInt(offer.from_qty, 10)
                && qty <= parseInt(offer.to_qty, 10);
        });
        if (!matches.length) return null;

        matches.sort(function (a, b) {
            return calcLinePromoDiscount(0, qty, b) - calcLinePromoDiscount(0, qty, a)
                || (b.id - a.id);
        });
        return matches[0];
    }

    function calcLinePromoDiscount(unitPrice, quantity, offer) {
        if (!offer) return 0;
        const qty = parseInt(quantity, 10) || 0;
        const price = parseFloat(unitPrice) || 0;
        const lineTotal = price * qty;
        const value = parseFloat(offer.discount_value) || 0;
        let discount = 0;
        if (offer.offer_type === 'percent') {
            discount = (lineTotal * value) / 100;
        } else {
            discount = value * qty;
        }
        if (discount < 0) discount = 0;
        if (discount > lineTotal) discount = lineTotal;
        return Math.round(discount * 100) / 100;
    }

    function calcCartPromotionalDiscount() {
        let total = 0;
        for (let id in cart) {
            const item = cart[id];
            const offer = findPromotionalOffer(item.id, item.quantity);
            const candidates = promotionalOffers.filter(function (o) {
                return parseInt(o.product_id, 10) === parseInt(item.id, 10)
                    && item.quantity >= parseInt(o.from_qty, 10)
                    && item.quantity <= parseInt(o.to_qty, 10);
            });
            let best = null;
            let bestAmount = -1;
            candidates.forEach(function (o) {
                const amount = calcLinePromoDiscount(item.price, item.quantity, o);
                if (amount > bestAmount) {
                    bestAmount = amount;
                    best = o;
                }
            });
            total += best ? bestAmount : calcLinePromoDiscount(item.price, item.quantity, offer);
        }
        return Math.round(total * 100) / 100;
    }

    function calcItemPromotionalDiscount(item) {
        const qty = parseInt(item.quantity, 10) || 0;
        const price = parseFloat(item.price) || 0;
        const pid = parseInt(item.id, 10);
        let best = 0;
        promotionalOffers.forEach(function (offer) {
            if (parseInt(offer.product_id, 10) !== pid) return;
            if (qty < parseInt(offer.from_qty, 10) || qty > parseInt(offer.to_qty, 10)) return;
            const amount = calcLinePromoDiscount(price, qty, offer);
            if (amount > best) best = amount;
        });
        return Math.round(best * 100) / 100;
    }

    // Normalize restored session items
    Object.keys(cart).forEach(function (key) {
        cart[key].discountType = normalizeDiscountType(cart[key].discountType);
        cart[key].discountAmount = Math.max(0, parseFloat(cart[key].discountAmount) || 0);
        cart[key].isManufacturer = Boolean(cart[key].isManufacturer);
    });
    renderCart();

    // Add to cart
    $(document).on('click', '.product__box:not(.stock__out)', function() {
        const $card = $(this);
        const id = $card.data('id');
        const name = $card.attr('data-name') || $card.data('name');
        const image = $card.attr('data-image') || $card.find('.product_thumb img').attr('src') || "{{ asset('images/no-image.png') }}";
        const price = parseFloat($card.attr('data-price'));
        const stock = parseInt($card.attr('data-stock'), 10);
        const isManufacturer = parseInt($card.attr('data-is-manufacturer'), 10) === 1;
        const discountType = normalizeDiscountType($card.attr('data-discount-type'));
        const discountAmount = Math.max(0, parseFloat($card.attr('data-discount-amount')) || 0);

        if (isNaN(price) || price <= 0) {
            toastr.warning('This product cannot be sold because its price is 0 or invalid.');
            return;
        }

        if (cart[id]) {
            cart[id].stock = stock;
            cart[id].isManufacturer = isManufacturer;
            if (cart[id].quantity < stock) {
                cart[id].quantity++;
            } else {
                toastr.warning('No more stock available!');
            }
        } else {
            cart[id] = {
                id: id,
                name: name,
                image: image,
                price: price,
                quantity: 1,
                stock: stock,
                isManufacturer: isManufacturer,
                discountType: discountType,
                discountAmount: discountAmount
            };
        }
        updateCart();
    });

    function persistCart(immediate) {
        clearTimeout(cartSaveTimer);
        const send = function () {
            $.ajax({
                url: "{{ route('branch.pos.cart') }}",
                type: "POST",
                contentType: "application/json; charset=UTF-8",
                data: JSON.stringify({
                    version: Date.now(),
                    cart: cart
                }),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                error: function (xhr) {
                    if (xhr.status === 401 || xhr.status === 419) {
                        cart = {};
                        renderCart();
                        window.location.href = "{{ route('branch.login') }}";
                    }
                }
            });
        };
        if (immediate) {
            send();
            return;
        }
        cartSaveTimer = setTimeout(send, 200);
    }

    function updateCart() {
        renderCart();
        persistCart();
    }

    // Real-time update of row subtotals & summary without destroying active input focus
    function recalculateCartRealtime() {
        let lineCount = 0;
        let totalQty = 0;
        let subtotal = 0;
        let totalProductDiscount = 0;

        for (let id in cart) {
            const item = cart[id];
            const m = calcItemMetrics(item);

            subtotal += m.gross;
            totalProductDiscount += m.discount;
            lineCount++;
            totalQty += m.qty;

            const $row = $(`#cart_table_body tr.cart__product[data-id="${id}"]`);
            if ($row.length) {
                $row.find('.subtotal__amount').text(m.net.toFixed(2));
                if (m.discount > 0) {
                    $row.find('.gross__strike').text('৳ ' + m.gross.toFixed(2)).show();
                    $row.find('.row_disc_hint').text(`(-৳${m.discount.toFixed(2)})`).show();
                } else {
                    $row.find('.gross__strike').hide();
                    $row.find('.row_disc_hint').hide();
                }
            }
        }

        subtotal = Math.round(subtotal * 100) / 100;
        totalProductDiscount = Math.round(totalProductDiscount * 100) / 100;

        $('#total_items').text(lineCount);
        $('#total_quantity').text(totalQty);
        calculateSummary(subtotal, totalProductDiscount);
        persistCart();
    }

    function renderCart() {
        let html = '';
        let lineCount = 0;
        let totalQty = 0;
        let subtotal = 0;
        let totalProductDiscount = 0;
        let serial = 1;

        for (let id in cart) {
            const item = cart[id];
            const m = calcItemMetrics(item);

            subtotal += m.gross;
            totalProductDiscount += m.discount;
            lineCount++;
            totalQty += m.qty;

            const safeName = escapeHtml(item.name);
            const imgSrc = escapeHtml(item.image || "{{ asset('images/no-image.png') }}");
            const discInputValue = (item.discountAmount !== undefined && item.discountAmount !== null) ? item.discountAmount : 0;
            const linePromo = calcItemPromotionalDiscount(item);
            const promoHint = linePromo > 0
                ? `<small class="text-danger d-block" style="font-size: 10.5px;">Promo: -৳${linePromo.toFixed(2)}</small>`
                : '';

            const stockActionHtml = !item.isManufacturer
                ? `<button type="button" class="btn-instant-stock open_stock_modal" data-id="${item.id}" title="Instant Stock Increase">
                        <i class="fa-solid fa-boxes-stacked"></i>
                   </button>`
                : `<span class="cart-mfg-tag" title="Manufacture Product (Made to Order)">Mfg</span>`;

            const stockSubInfo = !item.isManufacturer
                ? `<span class="text-muted ms-1" style="font-size: 11px;">· Stk: <strong class="cart_item_stock_val">${item.stock}</strong></span>`
                : '';

            html += `
                <tr class="cart__product" data-id="${item.id}">
                    <td class="text-center align-middle fw-bold text-muted" style="width: 32px; font-size: 12px;">${serial++}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${imgSrc}" alt="${safeName}" style="width: 38px; height: 38px; object-fit: cover; border-radius: 6px; margin-right: 8px; border: 1px solid #e2e8f0; flex-shrink: 0;">
                            <div class="overflow-hidden flex-grow-1" style="min-width: 0;">
                                <div class="d-flex align-items-center gap-1">
                                    <h4 class="cart__product_title text-truncate mb-0" style="font-size: 12.5px; font-weight: 600;" title="${safeName}">${safeName}</h4>
                                    ${stockActionHtml}
                                </div>
                                <p class="product_cart_price mb-0" style="font-size: 12px; line-height: 1.3;">
                                    <span class="product_price_amount text-success fw-bold">৳ ${m.price.toFixed(2)}</span>
                                    ${stockSubInfo}
                                    <small class="text-danger ms-1 row_disc_hint" style="${m.discount > 0 ? '' : 'display:none;'}">(-৳${m.discount.toFixed(2)})</small>
                                    ${promoHint}
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="cart-qty-group">
                            <button type="button" class="qty-btn decress_quantity" data-id="${item.id}">
                                <i class="fa-solid fa-minus"></i>
                            </button>
                            <input class="quantity_input" type="number" min="1" data-id="${item.id}" value="${m.qty}">
                            <button type="button" class="qty-btn incress_quantity" data-id="${item.id}">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="cart-discount-group">
                            <input type="number" min="0" step="any" class="item_discount_value" data-id="${item.id}" value="${discInputValue}" placeholder="0">
                            <select class="item_discount_type" data-id="${item.id}" title="Discount Type">
                                <option value="fixed" ${m.dType === 'fixed' ? 'selected' : ''}>Fixed</option>
                                <option value="percentage" ${m.dType === 'percentage' ? 'selected' : ''}>%</option>
                            </select>
                        </div>
                    </td>
                    <td class="text-end">
                        <div class="lh-sm">
                            <small class="text-muted text-decoration-line-through d-block gross__strike" style="font-size: 10.5px; ${m.discount > 0 ? '' : 'display:none;'}">৳ ${m.gross.toFixed(2)}</small>
                            <span class="product_item_subtotal fw-bold text-dark" style="font-size: 13px; white-space: nowrap;">
                                ৳ <span class="subtotal__amount">${m.net.toFixed(2)}</span>
                            </span>
                        </div>
                    </td>
                    <td class="text-center">
                        <button type="button" class="cart_actionBtn btn_main misty-color remove_item" data-id="${item.id}" style="padding: 4px 8px;">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }

        subtotal = Math.round(subtotal * 100) / 100;
        totalProductDiscount = Math.round(totalProductDiscount * 100) / 100;

        $('#cart_table_body').html(html || '<tr><td colspan="6" class="text-center p-4 text-muted">No items in cart</td></tr>');
        $('#total_items').text(lineCount);
        $('#total_quantity').text(totalQty);
        calculateSummary(subtotal, totalProductDiscount);
    }

    function calculateSummary(subtotal, productDiscount) {
        let deliveryCharge = 0;
        let promotionalDiscount = calcCartPromotionalDiscount();

        let totalExtraDiscount = 0;
        const discountableAmount = subtotal - productDiscount;

        if (extraDiscount.type === 'percentage') {
            totalExtraDiscount = (discountableAmount * extraDiscount.amount) / 100;
        } else {
            totalExtraDiscount = extraDiscount.amount;
        }

        let total = discountableAmount - totalExtraDiscount - promotionalDiscount + deliveryCharge;
        if (total < 0) total = 0;

        $('#summary_subtotal').text(subtotal.toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#summary_product_discount').text(productDiscount.toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#summary_extra_discount').text(totalExtraDiscount.toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#summary_promotional_discount').text(promotionalDiscount.toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#summary_delivery_charge').text(deliveryCharge.toFixed(2));
        $('#summary_total').text(total.toFixed(2));
        $('#summary_total_input').val(total);
        $('#total_payment').text(total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

        // Ensure change is updated whenever total changes
        updateDynamicChange();
    }

    // // Change Calculation
    // $('#summary_paid_amount').on('keyup', function() {
    //     updateDynamicChange();
    // });

    // function updateDynamicChange() {
    //     const total = cartTotal; // Use the raw numeric total
    //     const paid = parseFloat($('#summary_paid_amount').val()) || 0;

    //     // Change is calculated if paid > total
    //     const change = paid - total;
    //     $('#summary_change_amount').text(change >= 0 ? change.toFixed(2) : '0.00');

    //     // Due is calculated if total > paid
    //     const due = total - paid;
    //     $('#summary_due_amount').text(due >= 0 ? due.toFixed(2) : '0.00');
    // }

// Corrected Event Listener for Paid Amount input
$('#summary_paid_amount').on('input', function () {
    updateDynamicChange();
});

// Corrected Calculation Function with proper DOM targeting
function updateDynamicChange() {
    // Get the raw total from the hidden input (set in calculateSummary)
    let total = parseFloat($('#summary_total_input').val()) || 0;
    // Get the paid amount from the input field, default to 0 if empty or invalid
    let paid = parseFloat($('#summary_paid_amount').val()) || 0;

    // Format numbers to 2 decimal places for consistent calculation
    total = parseFloat(total.toFixed(2));
    paid = parseFloat(paid.toFixed(2));

    let change = 0;
    let due = 0;

    // Core logic: If paid amount is greater than or equal to the total
    if (paid >= total) {
        change = paid - total;
        due = 0;
    }
    // If paid amount is less than the total
    else {
        change = 0;
        due = total - paid;
    }

    // Update the HTML elements with the calculated values
    $('#summary_change_amount').text(change.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#summary_due_amount').text(due.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

    // --- Visual Feedback (Color Coding) ---
    // Remove existing color classes from both elements
    $('#summary_change_amount').removeClass('text-success fw-bold');
    $('#summary_due_amount').removeClass('text-danger fw-bold');

    // Add back default text-secondary class
    $('#summary_change_amount').addClass('text-secondary');
    $('#summary_due_amount').addClass('text-secondary');

    // Apply special styling based on the result
    if (due > 0) {
        $('#summary_due_amount').removeClass('text-secondary').addClass('text-danger fw-bold');
    } else if (change > 0) {
        $('#summary_change_amount').removeClass('text-secondary').addClass('text-success fw-bold');
    }
}

    // Quantity actions
    $(document).on('click', '.incress_quantity', function() {
        const id = $(this).data('id');
        if (cart[id].quantity < cart[id].stock) {
            cart[id].quantity++;
            updateCart();
        } else {
            toastr.warning('No more stock available!');
        }
    });

    $(document).on('click', '.decress_quantity', function() {
        const id = $(this).data('id');
        if (cart[id] && cart[id].quantity > 1) {
            cart[id].quantity--;
            const newGross = Math.round(cart[id].price * cart[id].quantity * 100) / 100;
            if (cart[id].discountType === 'fixed' && cart[id].discountAmount > newGross) {
                cart[id].discountAmount = newGross;
            }
            updateCart();
        }
    });

    $(document).on('input', '.quantity_input', function() {
        const id = $(this).data('id');
        if (!cart[id]) return;
        const raw = parseInt($(this).val(), 10);
        if (isNaN(raw) || raw < 1) return;

        if (raw > cart[id].stock) {
            toastr.warning('Only ' + cart[id].stock + ' items in stock!');
            cart[id].quantity = cart[id].stock;
            $(this).val(cart[id].stock);
        } else {
            cart[id].quantity = raw;
        }
        recalculateCartRealtime();
    });

    $(document).on('change', '.quantity_input', function() {
        const id = $(this).data('id');
        if (!cart[id]) return;
        let newQty = parseInt($(this).val(), 10);

        if (isNaN(newQty) || newQty < 1) {
            newQty = 1;
        }

        if (newQty > cart[id].stock) {
            toastr.warning('Only ' + cart[id].stock + ' items in stock!');
            newQty = cart[id].stock;
        }

        cart[id].quantity = newQty;
        updateCart();
    });

    // Real-time per-product discount input & type handlers
    $(document).on('input', '.item_discount_value', function() {
        const id = $(this).data('id');
        if (!cart[id]) return;

        let val = parseFloat($(this).val());
        if (isNaN(val) || val < 0) {
            val = 0;
        }

        const gross = Math.round(cart[id].price * cart[id].quantity * 100) / 100;
        if (cart[id].discountType === 'percentage' && val > 100) {
            val = 100;
            $(this).val(100);
            toastr.warning('Percentage discount cannot exceed 100%.');
        } else if (cart[id].discountType === 'fixed' && val > gross) {
            val = gross;
            $(this).val(gross);
            toastr.warning('Fixed discount cannot exceed product subtotal (৳' + gross.toFixed(2) + ').');
        }

        cart[id].discountAmount = val;
        recalculateCartRealtime();
    });

    $(document).on('blur', '.item_discount_value', function() {
        const id = $(this).data('id');
        if (!cart[id]) return;
        if ($(this).val() === '' || parseFloat($(this).val()) < 0) {
            $(this).val(0);
            cart[id].discountAmount = 0;
            recalculateCartRealtime();
        }
    });

    $(document).on('change', '.item_discount_type', function() {
        const id = $(this).data('id');
        if (!cart[id]) return;

        const newType = normalizeDiscountType($(this).val());
        cart[id].discountType = newType;

        const gross = Math.round(cart[id].price * cart[id].quantity * 100) / 100;
        if (newType === 'percentage' && cart[id].discountAmount > 100) {
            cart[id].discountAmount = 100;
            toastr.info('Discount capped at 100%.');
        } else if (newType === 'fixed' && cart[id].discountAmount > gross) {
            cart[id].discountAmount = gross;
        }

        updateCart();
    });

    // Instant Stock Update Popup handlers
    $(document).on('click', '.open_stock_modal', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const id = $(this).data('id');
        const item = cart[id];
        if (!item) return;

        if (item.isManufacturer) {
            toastr.warning('Manufacture product stock cannot be increased.');
            return;
        }

        $('#instant_stock_product_id').val(item.id);
        $('#instant_stock_product_name').text(item.name);
        $('#instant_stock_product_img').attr('src', item.image || "{{ asset('images/no-image.png') }}");
        $('#instant_stock_current').text(item.stock);
        $('#instant_stock_add_qty').val('');
        $('#instant_stock_note').val('');
        $('#instant_stock_preview').text(item.stock);

        const modalEl = document.getElementById('instant_stock_modal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
        setTimeout(function() {
            $('#instant_stock_add_qty').trigger('focus');
        }, 250);
    });

    $('#instant_stock_add_qty').on('input', function() {
        const currentStock = parseInt($('#instant_stock_current').text(), 10) || 0;
        const addQty = Math.max(0, parseInt($(this).val(), 10) || 0);
        $('#instant_stock_preview').text(currentStock + addQty);
    });

    $('#instant_stock_form').on('submit', function(e) {
        e.preventDefault();

        const productId = parseInt($('#instant_stock_product_id').val(), 10);
        const addQty = parseInt($('#instant_stock_add_qty').val(), 10);
        const note = $('#instant_stock_note').val();

        if (!productId || isNaN(addQty) || addQty < 1) {
            toastr.error('Please enter a valid stock quantity (minimum 1).');
            return;
        }

        const $btn = $('#submit_instant_stock_btn');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Updating...');

        $.ajax({
            url: "{{ route('branch.pos.updateStock') }}",
            type: "POST",
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                product_id: productId,
                add_quantity: addQty,
                note: note
            },
            success: function(res) {
                if (res.success) {
                    const newStock = parseInt(res.new_stock, 10);

                    // Update cart item stock immediately
                    if (cart[productId]) {
                        cart[productId].stock = newStock;
                    }

                    // Update product card on the left grid immediately
                    const $card = $(`.product__box[data-id="${productId}"]`);
                    if ($card.length) {
                        $card.attr('data-stock', newStock).data('stock', newStock);
                        $card.attr('data-actual-stock', newStock).data('actual-stock', newStock);
                        if (newStock > 0) {
                            $card.removeClass('stock__out');
                            $card.find('.stock-out-overlay, .corner-ribbon-wrap').remove();
                        }
                        const $pill = $card.find(`[data-stock-pill="${productId}"]`);
                        if ($pill.length) {
                            $pill.removeClass('stock_ok stock_low stock_zero')
                                 .addClass(newStock <= 0 ? 'stock_zero' : (newStock <= 10 ? 'stock_low' : 'stock_ok'))
                                 .text('Stock: ' + newStock);
                        }
                    }

                    renderCart();
                    persistCart(true);

                    const modalEl = document.getElementById('instant_stock_modal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) modalInstance.hide();

                    toastr.success(res.message || 'Stock updated successfully!');
                } else {
                    toastr.error(res.message || 'Could not update stock.');
                }
            },
            error: function(xhr) {
                const json = xhr.responseJSON || {};
                if (json.errors) {
                    const msgs = Object.values(json.errors).map(arr => arr[0]).join('<br>');
                    toastr.error(msgs);
                } else {
                    toastr.error(json.message || 'Failed to update stock.');
                }
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-plus me-1"></i> Increase Stock');
            }
        });
    });


    $(document).on('click', '.remove_item', function() {
        const id = $(this).data('id');
        if (!cart[id]) {
            return;
        }
        const name = cart[id].name || 'this item';
        Swal.fire({
            title: 'Remove this item?',
            text: name + ' will be removed from the cart.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                delete cart[id];
                renderCart();
                persistCart(true);
            }
        });
    });

    // Discount Modal
    $('#submit_discount').on('click', function() {
        extraDiscount.amount = parseFloat($('#modal_discount_amount').val()) || 0;
        extraDiscount.type = $('#modal_discount_type').val();
        $('#discount_modal').modal('hide');
        updateCart();
    });

    $('#reset_discount').on('click', function() {
        $('#modal_discount_amount').val(0);
        $('#modal_discount_type').val('amount');
        extraDiscount.amount = 0;
        extraDiscount.type = 'amount';
        $('#discount_modal').modal('hide');
        updateCart();
    });

    // Payment Method
    $(document).on('click', '.payment-method-btn', function() {
        $('.payment-method-btn').removeClass('active btn-navy').addClass('btn-outline-secondary').css({'background-color': '', 'color': ''});
        $(this).removeClass('btn-outline-secondary').addClass('active btn-navy').css({'background-color': '#001f3f', 'color': 'white'});
        selectedPaymentMethod = $(this).data('method');
    });



    // Cancel Order
    $('#cancel_order').on('click', function() {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will clear all items from the cart!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#001f3f',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, clear it!'
        }).then((result) => {
            if (result.isConfirmed) {
                cart = {};
                extraDiscount = { amount: 0, type: 'amount' };
                $('#summary_paid_amount').val(0);
                renderCart();
                persistCart(true);
                toastr.info('Cart cleared');
            }
        });
    });

    function printPosOrderInvoice(orderId) {
        if (!orderId) return;
        $('#pos_print_iframe').remove();
        const iframe = document.createElement('iframe');
        iframe.id = 'pos_print_iframe';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.visibility = 'hidden';
        iframe.src = "{{ url('admin/pos-order') }}/" + orderId;
        iframe.onload = function() {
            setTimeout(function() {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    window.open(iframe.src, '_blank');
                }
            }, 300);
        };
        document.body.appendChild(iframe);
    }

    function submitPosOrder(shouldPrint) {
        const items = Object.values(cart);
        if (items.length === 0) {
            toastr.error('Cart is empty!');
            return;
        }

        const customerId = $('#customer_id').val();
        if (!customerId) {
            toastr.error('Customer selection is required! Please select a customer.');
            $('#customer_id').addClass('is-invalid');
            $('#customer_id').next('.select2-container').find('.select2-selection').css({
                'border': '1.5px solid #dc3545',
                'background-color': '#fff8f8'
            });
            $('#customer_error_msg').slideDown(150);
            $('#customer_id').select2('open');
            return;
        } else {
            $('#customer_id').removeClass('is-invalid');
            $('#customer_id').next('.select2-container').find('.select2-selection').css({
                'border': '',
                'background-color': ''
            });
            $('#customer_error_msg').hide();
        }
        const discountType = extraDiscount.type;
        const discountValue = extraDiscount.amount;
        const subtotal = parseFloat($('#summary_subtotal').text().replace(/,/g, '')) || 0;
        const productDiscountTotal = parseFloat($('#summary_product_discount').text().replace(/,/g, '')) || 0;
        const extraDiscountTotal = parseFloat($('#summary_extra_discount').text().replace(/,/g, '')) || 0;
        const totalDiscount = Math.round((productDiscountTotal + extraDiscountTotal) * 100) / 100;
        const promotionalDiscount = parseFloat($('#summary_promotional_discount').text().replace(/,/g, '')) || 0;
        const payableAmount = parseFloat($('#summary_total').text().replace(/,/g, '')) || 0;
        const paidAmount = parseFloat($('#summary_paid_amount').val()) || 0;
        const dueAmount = parseFloat($('#summary_due_amount').text().replace(/,/g, '')) || 0;
        const note = $('#sell_note').val();
        const staffNote = $('#staff_note').val();
        const paymentMethod = selectedPaymentMethod;

        const $triggerBtn = shouldPrint ? $('#save_and_print_order') : $('#place_order');
        const originalBtnHtml = $triggerBtn.html();

        Swal.fire({
            title: 'Are you sure?',
            text: "Total Payable: ৳" + payableAmount.toLocaleString(),
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: shouldPrint ? '#0f766e' : '#001f3f',
            cancelButtonColor: '#d33',
            confirmButtonText: shouldPrint ? 'Yes, save & print!' : 'Yes, place order!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#place_order, #save_and_print_order').prop('disabled', true);
                $triggerBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');

                $.ajax({
                    url: "{{ route('branch.pos.store-order') }}",
                    type: "POST",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        customer_id: customerId,
                        items: items,
                        total_amount: subtotal,
                        discount_amount: totalDiscount,
                        extra_discount_amount: extraDiscountTotal,
                        promotional_discount: promotionalDiscount,
                        payable_amount: payableAmount,
                        paid_amount: paidAmount,
                        due_amount: dueAmount,
                        payment_method: paymentMethod,
                        note: note,
                        staff_note: staffNote
                    },
                    success: function(response) {
                        if (response.success) {
                            if (shouldPrint) {
                                toastr.success(response.message || 'Order placed successfully!');
                                printPosOrderInvoice(response.order_id);
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    confirmButtonColor: '#001f3f'
                                });
                            }
                            // Reset POS
                            cart = {};
                            extraDiscount = { amount: 0, type: 'amount' };
                            $('#summary_paid_amount').val(0);
                            $('#customer_id').val('').trigger('change');
                            renderCart();
                            persistCart(true);
                            loadProducts(); // Reload products to update stock visuals
                        } else {
                            toastr.error(response.message);
                        }
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON ? xhr.responseJSON.errors : null;
                        if (errors) {
                            let msg = '';
                            for (let key in errors) {
                                msg += errors[key][0] + '<br>';
                            }
                            toastr.error(msg, 'Validation Error');
                        } else {
                            toastr.error(xhr.responseJSON ? xhr.responseJSON.message : 'Something went wrong. Please try again.');
                        }
                    },
                    complete: function() {
                        $('#place_order').prop('disabled', false).text('Place Order');
                        $('#save_and_print_order').prop('disabled', false).html('<i class="fas fa-print me-1"></i> Save &amp; Print');
                    }
                });
            }
        });
    }

    // Place Order
    $('#place_order').on('click', function() {
        submitPosOrder(false);
    });

    // Save & Print Order
    $('#save_and_print_order').on('click', function() {
        submitPosOrder(true);
    });
    // Quick Cash Payment
    $('#cash_payment_btn').on('click', function() {
        if (Object.keys(cart).length === 0) {
            toastr.error('Cart is empty!');
            return;
        }
        const total = parseFloat($('#summary_total_input').val()) || 0;
        $('#summary_paid_amount').val(total);
        updateDynamicChange();
        selectedPaymentMethod = 'Cash';
        $('.payment-method-btn').removeClass('active btn-navy').addClass('btn-outline-secondary').css({'background-color': '', 'color': ''});
        $('.payment-method-btn[data-method="Cash"]').removeClass('btn-outline-secondary').addClass('active btn-navy').css({'background-color': '#001f3f', 'color': 'white'});

        $('#place_order').trigger('click');
    });

    // Handle dynamic customer creation
    $('#add_customer_form').on('submit', function(e) {
        e.preventDefault();
        let form = $(this);
        let btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: "{{ route('branch.pos.store-customer') }}",
            type: "POST",
            data: form.serialize(),
            success: function(response) {
                if (response.success) {
                    toastr.success(response.success);
                    $('#addcustomer_modal').modal('hide');
                    form[0].reset();

                    // If the backend returned the newly created customer details, add to select2
                    if (response.customer) {
                        let newOption = new Option(response.customer.name + ' (' + response.customer.phone + ')', response.customer.id, true, true);
                        $('#customer_id').append(newOption).trigger('change');
                    }
                }
            },
            error: function(xhr) {
                const errors = xhr.responseJSON ? xhr.responseJSON.errors : null;
                if (errors) {
                    let msg = '';
                    for (let key in errors) {
                        msg += errors[key][0] + '<br>';
                    }
                    toastr.error(msg, 'Validation Error');
                } else {
                    toastr.error(xhr.responseJSON ? xhr.responseJSON.message : 'Something went wrong.');
                }
            },
            complete: function() {
                btn.prop('disabled', false).text('Save');
            }
        });
    });
});
</script>
</body>

</html>
