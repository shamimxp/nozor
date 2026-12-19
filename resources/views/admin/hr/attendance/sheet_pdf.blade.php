<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Sheet — {{ $monthName }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; }
        .header { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #111c38; padding-bottom: 6px; }
        .header h1 { font-size: 14px; color: #111c38; margin-bottom: 2px; }
        .header p { font-size: 9px; color: #555; }
        .legend { margin-bottom: 8px; font-size: 8px; }
        .legend span { display: inline-block; margin-right: 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #111c38; color: #fff; padding: 4px 2px; font-size: 7.5px; text-align: center; border: 1px solid #2d3a5c; }
        thead th.emp-col { text-align: left; padding-left: 5px; width: 110px; }
        tbody td { padding: 3px 2px; text-align: center; border: 1px solid #e5e7eb; font-size: 7.5px; }
        tbody td.emp-col { text-align: left; padding-left: 5px; font-weight: bold; }
        .p  { background: #dcfce7; color: #15803d; font-weight: bold; }
        .l  { background: #fef3c7; color: #b45309; font-weight: bold; }
        .a  { background: #fee2e2; color: #b91c1c; font-weight: bold; }
        .lv { background: #dbeafe; color: #1d4ed8; font-weight: bold; }
        .h  { background: #ede9fe; color: #6d28d9; font-weight: bold; }
        .wk { background: #f3f4f6; }
        .sum { background: #f8fafc; font-weight: bold; }
        .footer { margin-top: 10px; font-size: 7.5px; color: #777; text-align: center; }
    </style>
</head>
<body>
<div class="header">
    <h1>MONTHLY ATTENDANCE SHEET — {{ strtoupper($monthName) }}</h1>
    <p>Scope: <strong>{{ $scopeLabel }}</strong> &bull; Employees: {{ count($rows) }} &bull; Generated: {{ date('d M Y, h:i A') }}</p>
</div>
<div class="legend">
    <span><strong>P</strong> = Present ({{ $totals['present'] }})</span>
    <span><strong>L</strong> = Late ({{ $totals['late'] }})</span>
    <span><strong>A</strong> = Absent ({{ $totals['absent'] }})</span>
    <span><strong>LV</strong> = Leave ({{ $totals['leave'] }})</span>
    <span><strong>H</strong> = Holiday ({{ $holidayCount ?? 0 }})</span>
</div>
<table>
    <thead>
        <tr>
            <th class="emp-col">Employee</th>
            @foreach($days as $d)
                <th>{{ sprintf('%02d', $d['day']) }}<br>{{ substr($d['short_day'], 0, 2) }}</th>
            @endforeach
            <th>P</th>
            <th>L</th>
            <th>A</th>
            <th>LV</th>
            <th>%</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
        <tr>
            <td class="emp-col">{{ $row['employee']->name }}<br><span style="font-weight:normal;color:#666;">{{ $row['employee']->employee_code }}</span></td>
            @foreach($days as $d)
                @php $st = ($row['days'][$d['day']] ?? null)?->status; @endphp
                @if($d['is_holiday'] && $st !== 'present' && $st !== 'late')
                    <td class="h">H</td>
                @else
                    <td class="{{ $st === 'present' ? 'p' : ($st === 'late' ? 'l' : ($st === 'absent' ? 'a' : ($st === 'leave' ? 'lv' : ($d['is_weekend'] ? 'wk' : '')))) }}">
                        {{ $st === 'present' ? 'P' : ($st === 'late' ? 'L' : ($st === 'absent' ? 'A' : ($st === 'leave' ? 'LV' : '-'))) }}
                    </td>
                @endif
            @endforeach
            <td class="sum">{{ $row['present'] }}</td>
            <td class="sum">{{ $row['late'] }}</td>
            <td class="sum">{{ $row['absent'] }}</td>
            <td class="sum">{{ $row['leave'] }}</td>
            <td class="sum">{{ $row['rate'] }}%</td>
        </tr>
        @empty
        <tr><td colspan="{{ count($days) + 6 }}">No records found.</td></tr>
        @endforelse
    </tbody>
</table>
<div class="footer">HR Management System &bull; {{ $monthName }}</div>
</body>
</html>
