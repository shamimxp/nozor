<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Money Receipt #{{ $collection->collection_no }}</title>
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
            margin: 18px 22px;
        }
        body {
            font-family: 'NotoSansBengali', 'DejaVu Sans', sans-serif;
            font-size: 11.5px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .company-watermark {
            position: fixed;
            top: 38%;
            left: -5%;
            width: 110%;
            text-align: center;
            transform: rotate(-28deg);
            font-size: 44px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #111c38;
            opacity: 0.055;
            z-index: -1;
            text-transform: uppercase;
            line-height: 1.15;
        }
        .company-watermark-sub {
            display: block;
            font-size: 16px;
            letter-spacing: 5px;
            margin-top: 4px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-name {
            font-size: 17px;
            font-weight: bold;
            color: #111c38;
            margin-bottom: 3px;
        }
        .company-meta {
            font-size: 10px;
            color: #475569;
            line-height: 1.4;
        }
        .status-stamp {
            display: inline-block;
            padding: 3px 10px;
            border: 1.5px solid #10b981;
            background: #ecfdf5;
            color: #047857;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 4px;
        }
        .divider {
            border-top: 2px solid #111c38;
            margin: 8px 0 12px 0;
        }
        .receipt-title-bar {
            text-align: center;
            margin-bottom: 12px;
        }
        .receipt-title {
            display: inline-block;
            background: #111c38;
            color: #ffffff;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 5px 20px;
            border-radius: 4px;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-grid td {
            width: 50%;
            vertical-align: top;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 11px;
            line-height: 1.55;
        }
        .meta-heading {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
        }
        .meta-primary {
            font-size: 12.5px;
            font-weight: bold;
            color: #111c38;
        }
        .amount-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background: #f0fdf4;
            border: 1.5px solid #86efac;
        }
        .amount-table td {
            padding: 10px 14px;
            vertical-align: middle;
        }
        .amount-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #166534;
        }
        .amount-words {
            font-size: 10.5px;
            color: #334155;
            margin-top: 2px;
        }
        .amount-value {
            font-size: 19px;
            font-weight: bold;
            color: #047857;
            text-align: right;
            white-space: nowrap;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 11.5px;
        }
        .summary-table th {
            background: #111c38;
            color: #ffffff;
            text-align: left;
            padding: 7px 11px;
            font-size: 10px;
            text-transform: uppercase;
        }
        .summary-table th.text-right,
        .summary-table td.text-right {
            text-align: right;
        }
        .summary-table td {
            padding: 8px 11px;
            border: 1px solid #cbd5e1;
        }
        .row-highlight td {
            background: #f8fafc;
            font-weight: bold;
        }
        .val-paid { color: #047857; font-weight: bold; }
        .val-due { color: #dc2626; font-weight: bold; }
        .val-due-clear { color: #047857; font-weight: bold; }
        .val-wallet { color: #1d4ed8; font-weight: bold; }
        .note-box {
            border: 1px dashed #cbd5e1;
            background: #fdfaf5;
            padding: 8px 11px;
            font-size: 11px;
            margin-bottom: 10px;
        }
        .snapshot-note {
            font-size: 9.5px;
            color: #64748b;
            font-style: italic;
            margin-bottom: 36px;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .sig-table td {
            width: 50%;
            vertical-align: bottom;
        }
        .sig-line {
            width: 170px;
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-size: 10.5px;
            font-weight: bold;
            color: #334155;
            text-align: center;
        }
        .sig-sub {
            font-size: 9.5px;
            color: #64748b;
            font-weight: normal;
        }
        .footer-tagline {
            text-align: center;
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 10px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="company-watermark">
        WOOD MACHINERY
    </div>
    <table class="header-table">
        <tr>
            <td style="width: 135px;">
                @php
                    $logoPath = public_path('admin/app-assets/images/logo/edited_red_letters.svg');
                @endphp
                @if(file_exists($logoPath))
                    <img src="{{ $logoPath }}" alt="Logo" style="width: 125px; height: auto;">
                @endif
            </td>
            <td style="text-align: center;">
                <div class="company-name">Wood Machinery</div>
                <div class="company-meta">
                    Purbo Padardiya (Shahabuddin Road Shonglogno) Shatarkul Road, Badda, Dhaka-1212<br>
                    Phone: 01674-088383 | Email: info@woodmachinery.com.bd
                </div>
            </td>
            <td style="width: 110px; text-align: right;">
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

    <table class="amount-table">
        <tr>
            <td>
                <div class="amount-label">Received Amount (Present Paid)</div>
                <div class="amount-words"><strong>In Words:</strong> {{ $amountInWords }}</div>
            </td>
            <td class="amount-value">Tk. {{ number_format((float) $collection->amount, 2) }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <thead>
            <tr>
                <th>Account Summary</th>
                <th class="text-right" style="width: 190px;">Amount (BDT)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Present Paid / Received Amount</strong></td>
                <td class="text-right val-paid">Tk. {{ number_format((float) $collection->amount, 2) }}</td>
            </tr>
            <tr class="row-highlight">
                <td>
                    Remaining Delivered Due
                    @if($totalDue > $deliveredDue)
                        <div style="font-size: 9.5px; font-weight: normal; color: #64748b;">
                            (Total Due including Undelivered Orders: Tk. {{ number_format($totalDue, 2) }})
                        </div>
                    @endif
                </td>
                <td class="text-right {{ $deliveredDue > 0 ? 'val-due' : 'val-due-clear' }}">
                    Tk. {{ number_format($deliveredDue, 2) }}
                </td>
            </tr>
            <tr class="row-highlight">
                <td>Wallet / Advance Deposit Balance</td>
                <td class="text-right val-wallet">Tk. {{ number_format($walletBalance, 2) }}</td>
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
</body>
</html>
