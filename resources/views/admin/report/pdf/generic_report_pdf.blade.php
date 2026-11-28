<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title }}</title>
    <style>
        @page { margin: 12mm; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #222;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #444;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h2 {
            margin: 0 0 4px 0;
            font-size: 16px;
            color: #111;
        }
        .header p {
            margin: 2px 0;
            font-size: 10px;
            color: #555;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: center;
            background: #f9f9fb;
        }
        .kpi-label {
            font-size: 9px;
            color: #666;
            text-transform: uppercase;
            display: block;
        }
        .kpi-val {
            font-size: 12px;
            font-weight: bold;
            color: #111;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #ccc;
            padding: 5px 6px;
            text-align: left;
            font-size: 10px;
        }
        table.data-table th {
            background: #eef0f4;
            font-weight: bold;
        }
        table.data-table tfoot th {
            background: #e5e8ef;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            font-size: 9px;
            color: #777;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $title }}</h2>
        @if(!empty($subtitle))
            <p>{{ $subtitle }}</p>
        @endif
        <p>Generated on: {{ date('d M, Y h:i A') }}</p>
    </div>

    @if(!empty($cards))
    <table class="kpi-table">
        <tr>
            @foreach($cards as $card)
            <td>
                <span class="kpi-label">{{ $card['label'] }}</span>
                <span class="kpi-val">{{ str_replace('৳', 'TK', $card['value']) }}</span>
            </td>
            @endforeach
        </tr>
    </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28px;">#</th>
                @foreach($columns as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($csv_rows as $idx => $row)
            <tr>
                <td>{{ $idx + 1 }}</td>
                @foreach($row as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($columns) + 1 }}" style="text-align:center;">No records found.</td>
            </tr>
            @endforelse
        </tbody>
        @if(!empty($totals))
        <tfoot>
            <tr>
                <th></th>
                @foreach($totals as $t)
                    <th>{{ str_replace('৳', 'TK', $t) }}</th>
                @endforeach
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer">
        Wood Machinery and Hardware — Computer Generated Business Report
    </div>
</body>
</html>
