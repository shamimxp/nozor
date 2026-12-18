<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Branch Expenses Report — {{ $scopeLabel }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #333; }
        .header { text-align: center; margin-bottom: 16px; border-bottom: 2px solid #111c38; padding-bottom: 10px; }
        .header h1 { font-size: 17px; color: #111c38; margin-bottom: 4px; }
        .header p { font-size: 10px; color: #666; }
        .meta { margin-bottom: 12px; font-size: 9px; color: #555; }
        .meta span { background: #f3f4f6; padding: 3px 8px; border-radius: 4px; border: 1px solid #e5e7eb; margin-right: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        thead tr { background: #111c38; color: #fff; }
        thead th { padding: 7px 5px; text-align: left; font-size: 9px; font-weight: bold; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        tbody td { padding: 6px 5px; border-bottom: 1px solid #e5e7eb; font-size: 9px; vertical-align: middle; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals-row { background: #eef2f7 !important; font-weight: bold; }
        .totals-row td { border-top: 2px solid #111c38; }
        .footer { margin-top: 20px; font-size: 8px; color: #999; text-align: center; border-top: 1px solid #eee; padding-top: 8px; }
    </style>
</head>
<body>
<div class="header">
    <h1>Branch Expenses Report</h1>
    <p>Scope: <strong>{{ $scopeLabel }}</strong> &bull; Period: <strong>{{ $dateRange }}</strong></p>
</div>
<div class="meta">
    <span>Total Entries: {{ $expenses->count() }}</span>
    <span>Generated: {{ date('d M Y, h:i A') }}</span>
</div>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Date</th>
            @if($isMainBranch && !$scopedBranchId)
            <th>Branch</th>
            @endif
            <th>Expense Type</th>
            <th>Payment Method</th>
            <th>Description</th>
            <th class="text-right">Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse($expenses as $i => $row)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $row->date?->format('d M, Y') ?? '-' }}</td>
            @if($isMainBranch && !$scopedBranchId)
            <td>{{ $row->branch?->name ?? ('Branch #' . $row->branch_id) }}</td>
            @endif
            <td><strong>{{ $row->expenseType?->name ?? 'N/A' }}</strong></td>
            <td>{{ ucfirst(str_replace('_', ' ', (string) $row->payment_type)) }}</td>
            <td>{{ $row->description ?: '-' }}</td>
            <td class="text-right">৳{{ number_format((float) $row->amount, 2) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="{{ ($isMainBranch && !$scopedBranchId) ? 7 : 6 }}" class="text-center" style="padding: 18px; color: #888;">No expense records found.</td>
        </tr>
        @endforelse
        @if($expenses->count() > 0)
        <tr class="totals-row">
            <td colspan="{{ ($isMainBranch && !$scopedBranchId) ? 6 : 5 }}" class="text-right"><strong>TOTAL EXPENSES</strong></td>
            <td class="text-right"><strong>৳{{ number_format($totalAmount, 2) }}</strong></td>
        </tr>
        @endif
    </tbody>
</table>
<div class="footer">
    Generated automatically &bull; {{ $scopeLabel }}
</div>
</body>
</html>
