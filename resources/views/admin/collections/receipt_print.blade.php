<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, maximum-scale=5.0">
    <title>Money Receipt - {{ $collection->collection_no }} | Wood Machinery</title>
    <style>
        @font-face {
            font-family: 'NotoSansBengali';
            font-style: normal;
            font-weight: 400;
            src: url('{{ asset("fonts/NotoSansBengali-Regular.ttf") }}') format('truetype');
        }
        @font-face {
            font-family: 'NotoSansBengali';
            font-style: normal;
            font-weight: 700;
            src: url('{{ asset("fonts/NotoSansBengali-Bold.ttf") }}') format('truetype');
        }

        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 20px 15px;
            background: #f1f5f9;
            font-family: 'NotoSansBengali', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #0f172a;
        }

        .action-bar {
            max-width: 1020px;
            margin: 0 auto 14px auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .action-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-outline {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-outline:hover {
            background: #f8fafc;
        }
        .btn-success {
            background: #0f766e;
            color: #ffffff;
        }
        .btn-success:hover {
            background: #0d5f59;
        }
        .btn-primary {
            background: #111c38;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #1e293b;
        }

        /* ── Authentic Bank Cheque / Money Receipt Styling ── */
        .cheque-wrapper {
            max-width: 1020px;
            margin: 0 auto;
        }
        .bank-cheque {
            background: #ffffff;
            background-image:
                radial-gradient(#e2e8f0 0.75px, transparent 0.75px),
                radial-gradient(#e2e8f0 0.75px, #ffffff 0.75px);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
            border: 2px solid #334155;
            border-radius: 12px;
            padding: 24px 28px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
        }
        .cheque-inner-border {
            border: 1px dashed #94a3b8;
            padding: 20px 22px;
            border-radius: 8px;
            position: relative;
            z-index: 2;
        }
        .cheque-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-22deg);
            font-size: 3.6rem;
            font-weight: 900;
            color: rgba(148, 163, 184, 0.09);
            text-transform: uppercase;
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
            letter-spacing: 6px;
            z-index: 1;
        }

        .cheque-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1 1 auto;
            min-width: 0;
        }
        .brand-wrap img {
            max-height: 44px;
            max-width: 110px;
            width: auto;
            flex-shrink: 0;
            display: block;
        }
        .brand-title {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .brand-sub {
            display: block;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            white-space: nowrap;
        }
        .header-meta {
            text-align: right;
        }
        .receipt-badge {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-size: 12px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 6px;
            margin-bottom: 6px;
        }
        .date-row {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }
        .date-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
        }
        .date-boxes {
            display: inline-flex;
            border: 1px solid #334155;
            border-radius: 4px;
            overflow: hidden;
        }
        .date-box {
            width: 22px;
            height: 25px;
            border-right: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            color: #0f172a;
            background: #ffffff;
        }
        .date-box:last-child {
            border-right: none;
        }
        .date-box.sep {
            width: 4px;
            background: #f1f5f9;
        }

        .cheque-divider {
            border: 0;
            border-top: 1.5px solid #0f172a;
            margin: 14px 0 18px 0;
        }

        .cheque-line {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 14px;
        }
        .line-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            min-width: 145px;
            flex-shrink: 0;
            color: #475569;
        }
        .underline-fill {
            border-bottom: 1.5px dotted #334155;
            font-weight: 700;
            color: #0f172a;
            padding: 2px 8px;
            flex: 1;
            min-width: 0;
            word-break: break-word;
            font-size: 15px;
        }
        .amount-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 16px;
        }
        .amount-words-wrap {
            display: flex;
            align-items: baseline;
            gap: 10px;
            flex: 1;
            min-width: 240px;
        }
        .amount-words {
            font-style: italic;
            font-size: 14px;
        }
        .amount-box {
            border: 2px solid #0f172a;
            background: #f8fafc;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 1.3rem;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 0.6px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
            white-space: nowrap;
        }

        .balance-strip {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 14px;
        }
        .strip-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }
        .strip-method {
            min-width: 180px;
        }
        .strip-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            display: block;
            margin-bottom: 3px;
        }
        .method-val {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 700;
            font-size: 14px;
            color: #0f172a;
        }
        .method-val img {
            width: 22px;
            height: 22px;
            object-fit: contain;
        }
        .strip-metrics {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            align-items: center;
        }
        .metric-item {
            text-align: right;
        }
        .metric-val {
            font-size: 15px;
            font-weight: 800;
            white-space: nowrap;
        }
        .val-paid { color: #059669; }
        .val-due { color: #dc2626; }
        .val-due-clear { color: #059669; }
        .val-wallet { color: #1d4ed8; }
        .strip-note {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 12px;
            color: #475569;
        }

        .sig-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 40px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #334155;
            padding-top: 5px;
        }
        .sig-sub {
            display: block;
            font-size: 10.5px;
            font-weight: 400;
            text-transform: none;
            color: #64748b;
            margin-top: 2px;
        }

        .micr-line {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12.5px;
            letter-spacing: 4px;
            color: #64748b;
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            overflow-x: auto;
            white-space: nowrap;
        }

        @media (max-width: 767.98px) {
            body { padding: 12px 8px; }
            .bank-cheque { padding: 14px 10px; border-radius: 8px; }
            .cheque-inner-border { padding: 14px 12px; }
            .cheque-watermark { font-size: 1.9rem; letter-spacing: 3px; }
            .header-meta { text-align: left; }
            .date-row { justify-content: flex-start; }
            .cheque-line, .amount-words-wrap { flex-direction: column; gap: 4px; }
            .underline-fill { width: 100%; }
            .metric-item { text-align: left; }
            .sig-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; margin-top: 28px; }
            .micr-line { font-size: 10px; letter-spacing: 2px; }
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .cheque-wrapper {
                max-width: 100% !important;
            }
            .bank-cheque {
                box-shadow: none !important;
                border: 2px solid #000000 !important;
                border-radius: 8px !important;
            }
        }
    </style>
</head>
<body>
    <div class="action-bar no-print">
        <button type="button" class="btn btn-outline" onclick="window.close(); history.back();">← Back</button>
        <div class="action-group">
            @if(!empty($pdfUrl))
                <a href="{{ $pdfUrl }}" class="btn btn-success">Download Money Receipt</a>
            @endif
            <button type="button" class="btn btn-primary" onclick="window.print()">Print Money Receipt</button>
        </div>
    </div>

    <div class="cheque-wrapper">
        <div class="bank-cheque">
            <div class="cheque-watermark">WOOD MACHINERY</div>

            <div class="cheque-inner-border">
                <!-- Header -->
                <div class="cheque-header">
                    <div class="brand-wrap">
                        <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="Wood Machinery" onerror="this.style.display='none'">
                        <div>
                            <h5 class="brand-title">WOOD MACHINERY</h5>
                            <span class="brand-sub">Dealer Money Receipt / Voucher</span>
                        </div>
                    </div>

                    <div class="header-meta">
                        <div>
                            <span class="receipt-badge">RECEIPT NO: {{ $collection->collection_no }}</span>
                        </div>
                        <div class="date-row">
                            <span class="date-label">DATE:</span>
                            @php
                                $payDate = $collection->payment_date ?? $collection->created_at;
                                $d = $payDate ? $payDate->format('d') : date('d');
                                $m = $payDate ? $payDate->format('m') : date('m');
                                $y = $payDate ? $payDate->format('Y') : date('Y');
                            @endphp
                            <div class="date-boxes">
                                <span class="date-box">{{ $d[0] }}</span>
                                <span class="date-box">{{ $d[1] }}</span>
                                <span class="date-box sep"></span>
                                <span class="date-box">{{ $m[0] }}</span>
                                <span class="date-box">{{ $m[1] }}</span>
                                <span class="date-box sep"></span>
                                <span class="date-box">{{ $y[0] }}</span>
                                <span class="date-box">{{ $y[1] }}</span>
                                <span class="date-box">{{ $y[2] }}</span>
                                <span class="date-box">{{ $y[3] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="cheque-divider">

                <!-- Received From Row -->
                <div class="cheque-line">
                    <span class="line-label">Received From:</span>
                    <span class="underline-fill">
                        {{ $dealer->shop_name ?? ($dealer->name ?? 'N/A') }}
                        @if(!empty($dealer->name) && $dealer->name !== $dealer->shop_name)
                            <span style="font-size: 13px; font-weight: 600; color: #475569;">({{ $dealer->name }})</span>
                        @endif
                        @if(!empty($dealer->phone))
                            <span style="font-size: 13px; font-weight: 600; color: #64748b;">— Phone: {{ $dealer->phone }}</span>
                        @endif
                    </span>
                </div>

                <!-- Amount in Words & Box Row -->
                <div class="amount-row">
                    <div class="amount-words-wrap">
                        <span class="line-label">The Sum Of (Taka):</span>
                        <span class="underline-fill amount-words">{{ $amountInWords }}</span>
                    </div>
                    <div class="amount-box">
                        <span style="font-size: 1.05rem; color: #64748b; margin-right: 4px;">৳</span>{{ number_format((float) $collection->amount, 2) }} /-
                    </div>
                </div>

                <!-- Payment Method & Balance Strip -->
                <div class="balance-strip">
                    <div class="strip-grid">
                        <div class="strip-method">
                            <span class="strip-label">Received Via</span>
                            @php
                                $method = $collection->payment_method;
                                $methodFile = public_path('images/payments/' . strtolower($method) . '.svg');
                                $refExtra = collect([
                                    $collection->transaction_id ? 'Trx: ' . $collection->transaction_id : null,
                                    $collection->bank_name ?: null,
                                    !empty($linkedOrder) ? 'Order #' . $linkedOrder->order_number : null,
                                ])->filter()->implode(' | ');
                            @endphp
                            <div class="method-val">
                                @if(file_exists($methodFile))
                                    <img src="{{ asset('images/payments/' . strtolower($method) . '.svg') }}" alt="{{ $method }}">
                                @endif
                                <span>{{ $method }}</span>
                                @if($refExtra)
                                    <span style="font-size: 11.5px; font-weight: 500; color: #64748b;">({{ $refExtra }})</span>
                                @endif
                            </div>
                        </div>

                        <div class="strip-metrics">
                            <div class="metric-item">
                                <span class="strip-label">Amount Paid</span>
                                <span class="metric-val val-paid">৳ {{ number_format((float) $collection->amount, 2) }}</span>
                            </div>
                            <div class="metric-item">
                                <span class="strip-label">Remaining Due</span>
                                <span class="metric-val {{ $deliveredDue > 0 ? 'val-due' : 'val-due-clear' }}">৳ {{ number_format($deliveredDue, 2) }}</span>
                            </div>
                            <div class="metric-item">
                                <span class="strip-label">Wallet / Deposit</span>
                                <span class="metric-val val-wallet">৳ {{ number_format($walletBalance, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    @if(!empty($collection->note))
                        <div class="strip-note">
                            <strong>Note:</strong> {{ $collection->note }}
                        </div>
                    @endif
                </div>

                <!-- Signatures -->
                <div class="sig-grid">
                    <div class="sig-line">
                        Received By
                        <span class="sig-sub">{{ $receivedByName }}</span>
                    </div>
                    <div class="sig-line">
                        Checked By
                        <span class="sig-sub">Accounts Dept</span>
                    </div>
                    <div class="sig-line">
                        Authorized Signatory
                        <span class="sig-sub">Management</span>
                    </div>
                    <div class="sig-line">
                        Dealer Signature
                        <span class="sig-sub">{{ $dealer->name ?? 'Dealer' }}</span>
                    </div>
                </div>

                <!-- MICR Band -->
                <div class="micr-line">
                    ⑈ {{ str_pad($collection->id, 6, '0', STR_PAD_LEFT) }} ⑈ {{ $collection->collection_no }} ⑈ {{ str_pad($dealer->id ?? 0, 8, '0', STR_PAD_LEFT) }} ⑈
                </div>
            </div>
        </div>
    </div>

    @if(request()->boolean('auto_print'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>
