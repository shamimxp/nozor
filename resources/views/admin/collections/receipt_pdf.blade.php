<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Money Receipt - {{ $collection->collection_no }}</title>
    <style>
        @font-face {
            font-family: 'NotoSansBengali';
            font-style: normal;
            font-weight: normal;
            src: url('{{ public_path("fonts/NotoSansBengali-Regular.ttf") }}') format("truetype");
        }
        @font-face {
            font-family: 'NotoSansBengali';
            font-style: normal;
            font-weight: bold;
            src: url('{{ public_path("fonts/NotoSansBengali-Bold.ttf") }}') format("truetype");
        }

        @page {
            size: 842pt 360pt;
            margin: 12pt;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'NotoSansBengali', 'DejaVu Sans', sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.3;
            background-color: #ffffff;
        }

        .cheque-outer {
            border: 2px solid #334155;
            border-radius: 10px;
            padding: 10px;
            background-color: #ffffff;
            position: relative;
        }

        .cheque-inner {
            border: 1px dashed #94a3b8;
            border-radius: 8px;
            padding: 14px 18px 12px 18px;
            background-color: #ffffff;
            position: relative;
        }

        .bg-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .content-layer {
            position: relative;
            z-index: 1;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-img {
            height: 40px;
            vertical-align: middle;
        }
        .company-name {
            font-size: 15px;
            font-weight: bold;
            color: #1e293b;
            margin: 0;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .company-sub {
            font-size: 8px;
            font-weight: bold;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            white-space: nowrap;
        }

        .token-badge {
            background-color: #eff6ff;
            color: #1d4ed8;
            font-weight: bold;
            font-size: 9.5px;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #bfdbfe;
            display: inline-block;
        }

        .date-table {
            border-collapse: collapse;
            display: inline-table;
            vertical-align: middle;
            margin-left: 4px;
        }
        .date-cell {
            border: 1px solid #334155;
            width: 15px;
            height: 17px;
            text-align: center;
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
            background-color: #ffffff;
        }
        .date-sep {
            width: 4px;
            background-color: #f1f5f9;
        }

        .divider {
            border-bottom: 1.5px solid #1e293b;
            margin: 8px 0 12px 0;
        }

        .line-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .line-label {
            width: 138px;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.5px;
            vertical-align: middle;
        }
        .line-fill {
            border-bottom: 1px dotted #64748b;
            font-size: 13px;
            font-weight: bold;
            color: #1e293b;
            padding-bottom: 2px;
            vertical-align: middle;
        }
        .amount-words {
            font-style: italic;
            font-size: 11.5px;
            color: #1e293b;
            vertical-align: middle;
        }

        .amount-box {
            border: 2px solid #0f172a;
            background-color: #f8fafc;
            border-radius: 6px;
            padding: 5px 12px;
            white-space: nowrap;
            display: inline-block;
            text-align: right;
        }

        .strip-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin: 8px 0 10px 0;
        }
        .strip-table td {
            padding: 8px 12px;
            vertical-align: middle;
        }
        .strip-lbl {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            display: block;
            margin-bottom: 2px;
        }
        .strip-val {
            font-size: 12.5px;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }

        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
        }
        .sig-cell {
            width: 22%;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            border-top: 1px solid #334155;
            padding-top: 4px;
            color: #334155;
            vertical-align: top;
        }
        .sig-gap {
            width: 4%;
        }

        .micr-text {
            text-align: center;
            letter-spacing: 4px;
            font-size: 9.5px;
            color: #64748b;
            margin-top: 12px;
            white-space: nowrap;
        }
    </style>
</head>
<body>

    <div class="cheque-outer">
        <div class="cheque-inner">

            <!-- Dot Pattern & Diagonal Company Name Watermark -->
            <div class="bg-layer">
                <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="dotPattern" width="20" height="20" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="0.75" fill="#cbd5e1" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#dotPattern)" />
                    <text x="180" y="220"
                          font-size="64"
                          font-family="'NotoSansBengali', sans-serif"
                          font-weight="bold"
                          fill="#64748b"
                          fill-opacity="0.08"
                          transform="rotate(-15 180 220)"
                          letter-spacing="10">WOOD MACHINERY</text>
                </svg>
            </div>

            <div class="content-layer">
                <!-- Header -->
                <table class="header-table">
                    <tr>
                        <td style="width: 58%; vertical-align: middle;">
                            <table style="border-collapse: collapse;">
                                <tr>
                                    @php
                                        $logoPath = public_path('admin/app-assets/images/logo/edited_red_letters.svg');
                                    @endphp
                                    @if(file_exists($logoPath))
                                        <td style="vertical-align: middle; padding-right: 10px;">
                                            <img src="{{ $logoPath }}" class="logo-img" alt="Logo">
                                        </td>
                                    @endif
                                    <td style="vertical-align: middle;">
                                        <div class="company-name">WOOD MACHINERY</div>
                                        <div class="company-sub">DEALER MONEY RECEIPT / VOUCHER</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 42%; text-align: right; vertical-align: middle;">
                            <div style="margin-bottom: 4px;">
                                <span class="token-badge">RECEIPT NO: {{ $collection->collection_no }}</span>
                            </div>
                            <div>
                                <span style="font-size: 9px; font-weight: bold; color: #94a3b8; vertical-align: middle;">DATE:</span>
                                @php
                                    $payDate = $collection->payment_date ?? $collection->created_at;
                                    $d = $payDate ? $payDate->format('d') : date('d');
                                    $m = $payDate ? $payDate->format('m') : date('m');
                                    $y = $payDate ? $payDate->format('Y') : date('Y');
                                @endphp
                                <table class="date-table">
                                    <tr>
                                        <td class="date-cell">{{ $d[0] }}</td>
                                        <td class="date-cell">{{ $d[1] }}</td>
                                        <td class="date-sep"></td>
                                        <td class="date-cell">{{ $m[0] }}</td>
                                        <td class="date-cell">{{ $m[1] }}</td>
                                        <td class="date-sep"></td>
                                        <td class="date-cell">{{ $y[0] }}</td>
                                        <td class="date-cell">{{ $y[1] }}</td>
                                        <td class="date-cell">{{ $y[2] }}</td>
                                        <td class="date-cell">{{ $y[3] }}</td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="divider"></div>

                <!-- Received From Row -->
                <table class="line-table">
                    <tr>
                        <td class="line-label">RECEIVED FROM:</td>
                        <td class="line-fill">
                            <span style="font-size: 13px; font-weight: bold; color: #1e293b;">{{ $dealer->shop_name ?? ($dealer->name ?? 'N/A') }}</span>
                            @if(!empty($dealer->name) && $dealer->name !== $dealer->shop_name)
                                <span style="font-size: 10.5px; color: #475569; font-weight: normal; margin-left: 4px;">({{ $dealer->name }})</span>
                            @endif
                            @if(!empty($dealer->phone))
                                <span style="font-size: 10px; color: #64748b; font-weight: normal; margin-left: 4px;">— Phone: {{ $dealer->phone }}</span>
                            @endif
                        </td>
                    </tr>
                </table>

                <!-- Amount in Words & Box Row -->
                <table class="line-table">
                    <tr>
                        <td class="line-label">THE SUM OF (TAKA):</td>
                        <td class="line-fill amount-words">
                            {{ $amountInWords }}
                        </td>
                        <td style="width: 175px; text-align: right; vertical-align: middle; padding-left: 8px;">
                            <div class="amount-box">
                                <span style="color: #64748b; font-size: 12px; font-weight: bold; margin-right: 3px;">৳</span><span style="font-size: 14px; font-weight: bold; color: #0f172a;">{{ number_format((float) $collection->amount, 2) }} /-</span>
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Payment Method & Balance Strip -->
                <table class="strip-table">
                    <tr>
                        <td style="width: 40%; vertical-align: middle;">
                            <span class="strip-lbl">RECEIVED VIA</span>
                            <table style="border-collapse: collapse; margin-top: 2px;">
                                <tr>
                                    @php
                                        $methodName = $collection->payment_method;
                                        $methodIcon = public_path('images/payments/' . strtolower($methodName) . '.svg');
                                        $refExtra = collect([
                                            $collection->transaction_id ? 'Trx: ' . $collection->transaction_id : null,
                                            $collection->bank_name ?: null,
                                            !empty($linkedOrder) ? 'Order #' . $linkedOrder->order_number : null,
                                        ])->filter()->implode(' | ');
                                    @endphp
                                    @if(file_exists($methodIcon))
                                        <td style="vertical-align: middle; padding-right: 6px; padding-top: 0; padding-bottom: 0; padding-left: 0;">
                                            <img src="{{ $methodIcon }}" style="width: 20px; height: 20px; display: block;" alt="{{ $methodName }}">
                                        </td>
                                    @endif
                                    <td style="vertical-align: middle; padding: 0;">
                                        <strong style="font-size: 12px; color: #0f172a;">{{ $methodName }}</strong>
                                        @if($refExtra)
                                            <span style="font-size: 8.5px; color: #64748b; margin-left: 4px;">({{ $refExtra }})</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 20%; text-align: right; vertical-align: middle;">
                            <span class="strip-lbl" style="color: #059669;">AMOUNT PAID</span>
                            <span class="strip-val" style="color: #059669;">৳ {{ number_format((float) $collection->amount, 2) }}</span>
                        </td>
                        <td style="width: 20%; text-align: right; vertical-align: middle;">
                            <span class="strip-lbl" style="color: {{ $deliveredDue > 0 ? '#dc2626' : '#059669' }};">REMAINING DUE</span>
                            <span class="strip-val" style="color: {{ $deliveredDue > 0 ? '#dc2626' : '#059669' }};">৳ {{ number_format($deliveredDue, 2) }}</span>
                        </td>
                        <td style="width: 20%; text-align: right; vertical-align: middle;">
                            <span class="strip-lbl" style="color: #1d4ed8;">WALLET / DEPOSIT</span>
                            <span class="strip-val" style="color: #1d4ed8;">৳ {{ number_format($walletBalance, 2) }}</span>
                        </td>
                    </tr>
                    @if(!empty($collection->note))
                    <tr>
                        <td colspan="4" style="border-top: 1px solid #e2e8f0; padding-top: 4px; padding-bottom: 4px; font-size: 9px; color: #64748b;">
                            <strong>Note:</strong> {{ $collection->note }}
                        </td>
                    </tr>
                    @endif
                </table>

                <!-- Signature Lines -->
                <table class="sig-table">
                    <tr>
                        <td class="sig-cell">
                            RECEIVED BY<br>
                            <span style="font-size: 8px; font-weight: normal; color: #94a3b8;">{{ $receivedByName }}</span>
                        </td>
                        <td class="sig-gap"></td>
                        <td class="sig-cell">
                            CHECKED BY<br>
                            <span style="font-size: 8px; font-weight: normal; color: #94a3b8;">ACCOUNTS DEPT</span>
                        </td>
                        <td class="sig-gap"></td>
                        <td class="sig-cell">
                            AUTHORIZED SIGNATORY<br>
                            <span style="font-size: 8px; font-weight: normal; color: #94a3b8;">MANAGEMENT</span>
                        </td>
                        <td class="sig-gap"></td>
                        <td class="sig-cell">
                            DEALER SIGNATURE<br>
                            <span style="font-size: 8px; font-weight: normal; color: #94a3b8;">{{ $dealer->name ?? 'Dealer' }}</span>
                        </td>
                    </tr>
                </table>

                <!-- Security MICR Code Band -->
                <div class="micr-text">
                    ⑈ {{ str_pad($collection->id, 6, '0', STR_PAD_LEFT) }} ⑈ {{ $collection->collection_no }} ⑈ {{ str_pad($dealer->id ?? 0, 8, '0', STR_PAD_LEFT) }} ⑈
                </div>
            </div>

        </div>
    </div>

</body>
</html>
