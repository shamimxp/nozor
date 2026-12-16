<!-- Official Wood Machinery Print Template for Stock Transfer -->
<div id="print-view">
    <div class="print-container">
        <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" class="watermark" alt="Watermark">

        <table class="header-table">
            <tr>
                <td class="header-logo">
                    <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="Logo">
                </td>
                <td class="header-content">
                    <div class="header-title">Wood Machinery</div>
                    <div class="header-address">
                        Purbo Padardiya (Shahabuddin Road Shonglogno) Shatarkul Road, Badda, Dhaka-1212<br>
                        Phone Number 01674-088383<br>
                        Email: info@woodmachinery.com.bd
                    </div>
                </td>
                <td class="header-empty"></td>
            </tr>
        </table>

        <div class="divider"></div>

        <div class="invoice-title">Stock Transfer Voucher</div>

        <table class="info-table">
            <tr>
                <td class="info-left">
                    <strong>Transfer No :</strong> {{ $transfer->transfer_number }}<br>
                    <strong>From Branch (Supplier) :</strong> {{ $transfer->fromBranch?->name ?? '-' }} ({{ $transfer->fromBranch?->code ?? '-' }})<br>
                    @if($transfer->fromBranch?->phone)
                        <strong>Supplier Phone :</strong> {{ $transfer->fromBranch->phone }}<br>
                    @endif
                    <strong>To Branch (Requester) :</strong> {{ $transfer->toBranch?->name ?? '-' }} ({{ $transfer->toBranch?->code ?? '-' }})<br>
                    @if($transfer->toBranch?->phone)
                        <strong>Requester Phone :</strong> {{ $transfer->toBranch->phone }}
                    @endif
                </td>
                <td class="info-right">
                    <strong>Status :</strong> {{ strtoupper($transfer->status) }}<br>
                    <strong>Requested Date :</strong> {{ $transfer->created_at ? $transfer->created_at->format('d M Y, h:i A') : '-' }}<br>
                    @if($transfer->approved_at)
                        <strong>Approved Date :</strong> {{ $transfer->approved_at->format('d M Y, h:i A') }}<br>
                    @endif
                    @if($transfer->received_at)
                        <strong>Received Date :</strong> {{ $transfer->received_at->format('d M Y, h:i A') }}
                    @endif
                </td>
            </tr>
        </table>

        @php
            $pTotalReq = $transfer->items->sum(fn($i) => (float)$i->requested_qty);
            $pTotalApp = $transfer->items->sum(fn($i) => (float)($i->approved_qty ?? 0));
            $pTotalRec = $transfer->items->sum(fn($i) => (float)($i->received_qty ?? 0));
        @endphp

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 6%;">SL</th>
                    <th style="width: 40%; text-align: left;">Product Name</th>
                    <th style="width: 15%;">SKU / Model</th>
                    <th style="width: 13%;">Requested Qty</th>
                    <th style="width: 13%;">Approved Qty</th>
                    <th style="width: 13%;">Received Qty</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transfer->items as $index => $item)
                <tr>
                    <td class="text-center"><b>{{ $index + 1 }}</b></td>
                    <td class="text-left">{{ $item->product?->name ?? 'Deleted Product' }}</td>
                    <td class="text-center">{{ $item->product?->model_no ?: '-' }}</td>
                    <td class="text-center">{{ number_format((float)$item->requested_qty, 2) }}</td>
                    <td class="text-center">{{ $item->approved_qty !== null ? number_format((float)$item->approved_qty, 2) : '—' }}</td>
                    <td class="text-center">{{ $item->received_qty !== null ? number_format((float)$item->received_qty, 2) : '—' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right"><b>Total Quantity :</b></td>
                    <td class="text-center"><b>{{ number_format($pTotalReq, 2) }}</b></td>
                    <td class="text-center"><b>{{ $transfer->approved_at ? number_format($pTotalApp, 2) : '—' }}</b></td>
                    <td class="text-center"><b>{{ $transfer->received_at ? number_format($pTotalRec, 2) : '—' }}</b></td>
                </tr>
            </tfoot>
        </table>

        <div class="description-box">
            @if($transfer->request_note)
                <div>Request Note: <span>{{ $transfer->request_note }}</span></div>
            @endif
            @if($transfer->approve_note)
                <div>Approve Note: <span>{{ $transfer->approve_note }}</span></div>
            @endif
            @if($transfer->receive_note)
                <div>Receive Note: <span>{{ $transfer->receive_note }}</span></div>
            @endif
            @if($transfer->cancel_reason)
                <div>Cancel Reason: <span>{{ $transfer->cancel_reason }}</span></div>
            @endif
            @if(!$transfer->request_note && !$transfer->approve_note && !$transfer->receive_note && !$transfer->cancel_reason)
                <div>Note: <span>N/A</span></div>
            @endif
        </div>

        <div class="signature-section">
            <table>
                <tr>
                    <td class="text-left" style="width: 33%;">
                        <div class="sign-line" style="float: left;">
                            Requested By<br>
                            <small style="font-weight:normal;">{{ $transfer->requestedByAdmin?->name ?? $transfer->requestedByBranchUser?->name ?? '' }}</small>
                        </div>
                    </td>
                    <td class="text-center" style="width: 34%;">
                        <div class="sign-line" style="margin: 0 auto;">
                            Approved By<br>
                            <small style="font-weight:normal;">{{ $transfer->approvedByAdmin?->name ?? $transfer->approvedByBranchUser?->name ?? '' }}</small>
                        </div>
                    </td>
                    <td class="text-right" style="width: 33%;">
                        <div class="sign-line" style="float: right;">
                            Received By<br>
                            <small style="font-weight:normal;">{{ $transfer->receivedByAdmin?->name ?? $transfer->receivedByBranchUser?->name ?? '' }}</small>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer-text">
            Committed to Your Satisfaction
        </div>
    </div>
</div>

@push('styles')
<style>
    @media screen {
        #print-view { display: none !important; }
    }

    @media print {
        .header-navbar,
        .main-menu,
        .footer,
        .content-header,
        .st-screen-view,
        .d-print-none,
        .header-navbar-shadow,
        .sidenav-overlay,
        .drag-target,
        .scroll-to-top,
        .customizer {
            display: none !important;
        }

        body, html, .app-content, .content-wrapper, .content-body {
            margin: 0 !important;
            padding: 0 !important;
            background-color: #ffffff !important;
            height: auto !important;
            min-height: auto !important;
        }

        #print-view {
            display: block !important;
            position: relative !important;
            width: 100% !important;
            font-family: serif;
            color: #333;
            font-size: 13px;
        }
        #print-view .print-container { padding: 30px; }
        #print-view .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.1;
            z-index: -1;
            width: 400px;
        }
        #print-view .header-table { width: 100%; margin-bottom: 5px; }
        #print-view .header-table td { vertical-align: middle; border: none; padding: 0; }
        #print-view .header-logo { width: 25%; text-align: left; }
        #print-view .header-logo img { width: 140px; }
        #print-view .header-content { width: 50%; text-align: center; }
        #print-view .header-empty { width: 25%; }
        #print-view .header-title { font-size: 20px; font-weight: bold; line-height: 1.1; margin-bottom: 5px; }
        #print-view .header-address { font-size: 13px; line-height: 1.3; }
        #print-view .divider { border-bottom: 2px solid #555; margin: 10px 0; }
        #print-view .invoice-title { text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 15px; }
        #print-view .info-table { width: 100%; margin-bottom: 15px; }
        #print-view .info-table td { vertical-align: top; padding: 2px 0; border: none; line-height: 1.5; }
        #print-view .info-left { width: 58%; }
        #print-view .info-right { width: 42%; text-align: right; }
        #print-view .items-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        #print-view .items-table th, #print-view .items-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            font-size: 12px;
        }
        #print-view .items-table th { text-align: center; font-weight: bold; background: #f5f5f5; }
        #print-view .text-center { text-align: center !important; }
        #print-view .text-left { text-align: left !important; }
        #print-view .text-right { text-align: right !important; }
        #print-view .description-box {
            margin-top: 10px;
            font-weight: bold;
            font-size: 12px;
            line-height: 1.5;
        }
        #print-view .description-box span { font-weight: normal; }
        #print-view .signature-section { width: 100%; margin-top: 70px; }
        #print-view .signature-section table { width: 100%; }
        #print-view .signature-section td { border: none; vertical-align: top; }
        #print-view .sign-line {
            border-top: 1px solid #000;
            width: 150px;
            text-align: center;
            font-weight: bold;
            padding-top: 5px;
            font-size: 12px;
        }
        #print-view .footer-text {
            text-align: center;
            margin-top: 25px;
            font-size: 11px;
            font-weight: bold;
        }
    }
</style>
@endpush
