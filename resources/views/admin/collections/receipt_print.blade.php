<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, maximum-scale=5.0">
    <title>Money Receipt #{{ $collection->collection_no }} | Wood Machinery</title>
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
            padding: 20px;
            background: #edf2f7;
            font-family: 'NotoSansBengali', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
        }
        .action-bar {
            max-width: 780px;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .action-bar-left {
            font-size: 13px;
            color: #475569;
            font-weight: 600;
        }
        .action-bar-right {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-navy {
            background: #111c38;
            color: #ffffff;
        }
        .btn-navy:hover {
            background: #1e293b;
        }
        .btn-teal {
            background: #0f766e;
            color: #ffffff;
        }
        .btn-teal:hover {
            background: #0d5f59;
        }
        .btn-outline {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-outline:hover {
            background: #f8fafc;
        }
        .receipt-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #dbe2ea;
            border-radius: 10px;
            padding: 28px 32px;
            box-shadow: 0 8px 24px rgba(17, 28, 56, 0.08);
            position: relative;
            overflow: hidden;
        }
        .watermark-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-28deg);
            font-size: 48px;
            font-weight: 800;
            letter-spacing: 3px;
            color: rgba(17, 28, 56, 0.055);
            text-transform: uppercase;
            text-align: center;
            white-space: nowrap;
            pointer-events: none;
            user-select: none;
            z-index: 0;
            line-height: 1.15;
        }
        .watermark-text span {
            display: block;
            font-size: 16px;
            letter-spacing: 6px;
            margin-top: 4px;
        }
        .receipt-inner {
            position: relative;
            z-index: 1;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .header-logo {
            width: 155px;
        }
        .header-logo img {
            max-width: 145px;
            height: auto;
            display: block;
        }
        .header-center {
            text-align: center;
            padding: 0 10px;
        }
        .company-name {
            font-size: 21px;
            font-weight: 800;
            color: #111c38;
            margin: 0 0 3px 0;
            letter-spacing: 0.2px;
        }
        .company-meta {
            font-size: 11.5px;
            color: #475569;
            line-height: 1.45;
        }
        .header-right {
            width: 155px;
            text-align: right;
        }
        .status-stamp {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1.5px solid #10b981;
            color: #047857;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .divider {
            border-top: 2px solid #111c38;
            margin: 12px 0 14px 0;
        }
        .receipt-title-bar {
            text-align: center;
            margin-bottom: 16px;
        }
        .receipt-title {
            display: inline-block;
            background: #111c38;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 6px 24px;
            border-radius: 6px;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-grid td {
            width: 50%;
            vertical-align: top;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 12.5px;
            line-height: 1.65;
        }
        .meta-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #64748b;
            margin-bottom: 5px;
        }
        .meta-primary {
            font-size: 14px;
            font-weight: 700;
            color: #111c38;
        }
        .amount-banner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 14px;
            gap: 12px;
            flex-wrap: wrap;
        }
        .amount-banner-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #166534;
        }
        .amount-banner-words {
            font-size: 12.5px;
            color: #334155;
            margin-top: 3px;
        }
        .amount-banner-value {
            font-size: 24px;
            font-weight: 800;
            color: #047857;
            white-space: nowrap;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 13px;
        }
        .summary-table th {
            background: #111c38;
            color: #ffffff;
            text-align: left;
            padding: 9px 14px;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .summary-table th.text-right,
        .summary-table td.text-right {
            text-align: right;
        }
        .summary-table td {
            padding: 9px 14px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .summary-table tr.row-highlight td {
            background: #f8fafc;
            font-weight: 700;
        }
        .val-paid {
            color: #047857;
            font-weight: 800;
        }
        .val-due {
            color: #dc2626;
            font-weight: 800;
        }
        .val-due-clear {
            color: #047857;
            font-weight: 700;
        }
        .val-wallet {
            color: #1d4ed8;
            font-weight: 800;
        }
        .note-box {
            border: 1px dashed #cbd5e1;
            background: #fdfaf5;
            border-radius: 6px;
            padding: 9px 14px;
            font-size: 12.5px;
            margin-bottom: 12px;
        }
        .snapshot-note {
            font-size: 11px;
            color: #64748b;
            font-style: italic;
            margin-bottom: 28px;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
        }
        .sig-table td {
            width: 50%;
            vertical-align: bottom;
        }
        .sig-line {
            width: 190px;
            border-top: 1px solid #334155;
            padding-top: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            text-align: center;
        }
        .sig-sub {
            font-size: 11px;
            color: #64748b;
            font-weight: 400;
        }
        .footer-tagline {
            text-align: center;
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 11.5px;
            color: #64748b;
            letter-spacing: 0.3px;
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
            .receipt-sheet {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                padding: 18px 22px !important;
            }
        }
    </style>
</head>
<body>
    <div class="action-bar no-print">
        <div class="action-bar-left">
            Receipt #{{ $collection->collection_no }}
        </div>
        <div class="action-bar-right">
            <button type="button" class="btn btn-navy" onclick="window.print()">Print Receipt</button>
            @if(!empty($pdfUrl))
                <a href="{{ $pdfUrl }}" class="btn btn-teal">Download PDF</a>
            @endif
            <button type="button" class="btn btn-outline" onclick="window.close(); history.back();">Back</button>
        </div>
    </div>

    <div class="receipt-sheet">
        <div class="watermark-text">
            WOOD MACHINERY
        </div>
        <div class="receipt-inner">
            <table class="header-table">
                <tr>
                    <td class="header-logo">
                        <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="Wood Machinery">
                    </td>
                    <td class="header-center">
                        <div class="company-name">Wood Machinery</div>
                        <div class="company-meta">
                            Purbo Padardiya (Shahabuddin Road Shonglogno) Shatarkul Road, Badda, Dhaka-1212<br>
                            Phone: 01674-088383 | Email: info@woodmachinery.com.bd
                        </div>
                    </td>
                    <td class="header-right">
                        <span class="status-stamp">Accepted</span>
                    </td>
                </tr>
            </table>

            <div class="divider"></div>

            <div class="receipt-title-bar">
                <span class="receipt-title">Dealer Money Receipt</span>
            </div>

            <table class="meta-grid">
                <tr>
                    <td>
                        <div class="meta-heading">Received From (Dealer)</div>
                        <div class="meta-primary">{{ $dealer->shop_name ?? 'N/A' }}</div>
                        <div><strong>Name:</strong> {{ $dealer->name ?? 'N/A' }}</div>
                        <div><strong>Phone:</strong> {{ $dealer->phone ?? 'N/A' }}</div>
                        @if(!empty($dealer->address))
                            <div><strong>Address:</strong> {{ $dealer->address }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="meta-heading">Receipt Details</div>
                        <div><strong>Receipt No:</strong> #{{ $collection->collection_no }}</div>
                        <div><strong>Payment Date:</strong> {{ $collection->payment_date ? $collection->payment_date->format('d M, Y') : $collection->created_at->format('d M, Y') }}</div>
                        <div><strong>Payment Method:</strong> {{ $collection->payment_method }}</div>
                        @if(!empty($collection->transaction_id))
                            <div><strong>Transaction ID:</strong> {{ $collection->transaction_id }}</div>
                        @endif
                        @if(!empty($collection->bank_name))
                            <div><strong>Bank:</strong> {{ $collection->bank_name }}@if(!empty($collection->account_no)) ({{ $collection->account_no }})@endif</div>
                        @endif
                        @if(!empty($linkedOrder))
                            <div><strong>Ref Order:</strong> #{{ $linkedOrder->order_number }}</div>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="amount-banner">
                <div>
                    <div class="amount-banner-label">Received Amount (Present Paid)</div>
                    <div class="amount-banner-words"><strong>In Words:</strong> {{ $amountInWords }}</div>
                </div>
                <div class="amount-banner-value">৳ {{ number_format((float) $collection->amount, 2) }}</div>
            </div>

            <table class="summary-table">
                <thead>
                    <tr>
                        <th>Account Summary</th>
                        <th class="text-right" style="width: 210px;">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Present Paid / Received Amount</strong></td>
                        <td class="text-right val-paid">৳ {{ number_format((float) $collection->amount, 2) }}</td>
                    </tr>
                    <tr class="row-highlight">
                        <td>
                            Remaining Delivered Due
                            @if($totalDue > $deliveredDue)
                                <div style="font-size: 11px; font-weight: 400; color: #64748b;">
                                    (Total Due including Undelivered Orders: ৳ {{ number_format($totalDue, 2) }})
                                </div>
                            @endif
                        </td>
                        <td class="text-right {{ $deliveredDue > 0 ? 'val-due' : 'val-due-clear' }}">
                            ৳ {{ number_format($deliveredDue, 2) }}
                        </td>
                    </tr>
                    <tr class="row-highlight">
                        <td>Wallet / Advance Deposit Balance</td>
                        <td class="text-right val-wallet">৳ {{ number_format($walletBalance, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            @if(!empty($collection->note))
                <div class="note-box">
                    <strong>Note / Remarks:</strong> {{ $collection->note }}
                </div>
            @endif

            <div class="snapshot-note">
                @if($isHistoricalSnapshot)
                    * Due &amp; Wallet Deposit balances reflect the exact account status at the time this receipt was accepted ({{ $collection->accepted_at ? $collection->accepted_at->format('d M, Y h:i A') : $collection->updated_at->format('d M, Y h:i A') }}).
                @else
                    * Due &amp; Wallet Deposit balances reflect the current account summary as of {{ now()->format('d M, Y h:i A') }}.
                @endif
            </div>

            <table class="sig-table">
                <tr>
                    <td>
                        <div class="sig-line">
                            Dealer Signature
                            <div class="sig-sub">{{ $dealer->name ?? '' }}</div>
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <div class="sig-line" style="margin-left: auto;">
                            Authorized Signature
                            <div class="sig-sub">Received by: {{ $receivedByName }}</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="footer-tagline">
                Wood Machinery &mdash; Committed to Your Satisfaction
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
