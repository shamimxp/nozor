@extends('layouts.admin')
@section('title', 'Monthly Attendance Sheet')

@push('styles')
<style>
    .att-sheet-wrap {
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }
    .att-sheet-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 0 !important;
        font-size: 12px;
    }
    .att-sheet-table thead th {
        background: #111c38 !important;
        color: #ffffff !important;
        text-align: center;
        padding: 8px 4px !important;
        border-right: 1px solid rgba(255,255,255,0.12);
        font-weight: 600;
        white-space: nowrap;
    }
    .att-sheet-table thead th.col-emp {
        position: sticky;
        left: 0;
        z-index: 3;
        min-width: 195px;
        text-align: left;
        padding-left: 12px !important;
    }
    .att-sheet-table thead th.col-weekend {
        background: #24335a !important;
        color: #fde68a !important;
    }
    .att-sheet-table thead th.col-holiday {
        background: #4c1d95 !important;
        color: #ede9fe !important;
    }
    .att-sheet-table tbody td {
        padding: 6px 3px !important;
        text-align: center;
        vertical-align: middle !important;
        border-bottom: 1px solid #e5e7eb;
        border-right: 1px solid #f1f5f9;
        background: #ffffff !important;
    }
    .att-sheet-table tbody td.col-emp {
        position: sticky;
        left: 0;
        z-index: 2;
        text-align: left;
        padding: 8px 12px !important;
        background: #fdfaf5 !important;
        border-right: 2px solid #cbd5e1;
        min-width: 195px;
    }
    .att-sheet-table tbody td.col-weekend {
        background: #f8fafc !important;
    }
    .att-sheet-table tbody td.col-holiday {
        background: #f5f3ff !important;
    }
    .att-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11px;
        letter-spacing: 0.2px;
    }
    .att-p  { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .att-l  { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .att-a  { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .att-lv { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .att-h  { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
    .att-none { color: #cbd5e1; font-weight: 600; }
    .att-sum-cell {
        font-weight: 700;
        background: #f8fafc !important;
        min-width: 36px;
    }
    @media (max-width: 767.98px) {
        .att-sheet-table thead th.col-emp,
        .att-sheet-table tbody td.col-emp {
            position: static;
            min-width: 140px;
        }
    }
    .att-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        font-size: 12px;
    }
    @media print {
        .no-print, .main-menu, .header-navbar, .footer { display: none !important; }
        .app-content { margin-left: 0 !important; padding: 0 !important; }
        .att-sheet-wrap { overflow: visible !important; border: none !important; }
    }
</style>
@endpush

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end no-print" style="gap: 8px;">
    <a href="{{ route('admin.hr.attendance.index') }}" class="btn btn-outline-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="check-square" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Mark Daily</span>
    </a>
    <button type="button" onclick="window.print()" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="printer" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Print</span>
    </button>
    <a href="{{ route('admin.hr.attendance.sheet-pdf', request()->query()) }}" class="btn btn-danger d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="file-text" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Export PDF</span>
    </a>
</div>
@endsection

@section('content')
<!-- Filter Bar -->
<div class="card mb-2 no-print">
    <div class="card-body py-1">
        <form method="GET" action="{{ route('admin.hr.attendance.sheet') }}" class="row align-items-end">
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Month</label>
                <select name="month" class="form-control">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Year</label>
                <select name="year" class="form-control">
                    @for($y = date('Y') + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Employee</label>
                <select name="employee_id" class="form-control select2">
                    <option value="">All Active Employees</option>
                    @foreach($allEmployees as $emp)
                        <option value="{{ $emp->id }}" {{ (int) $employeeId === (int) $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }} ({{ $emp->employee_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select name="branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (int) $branchId === (int) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-12 form-group mb-1 d-flex" style="gap: 6px;">
                <button type="submit" class="btn btn-primary flex-fill">Show</button>
                <a href="{{ route('admin.hr.attendance.sheet') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Present</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-success" style="font-weight: 700;">{{ $totals['present'] }}</h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">{{ $monthName }}</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;"><i data-feather="check-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Late</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-warning" style="font-weight: 700;">{{ $totals['late'] }}</h3>
                        <span class="badge badge-light-warning py-25 px-50 font-weight-bold">Late Arrivals</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(255, 159, 67, 0.14); color: #ff9f43;"><i data-feather="clock"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-sm-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Absent</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-danger" style="font-weight: 700;">{{ $totals['absent'] }}</h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Unexcused</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;"><i data-feather="x-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Leave</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-info" style="font-weight: 700;">{{ $totals['leave'] }}</h3>
                        <span class="badge badge-light-info py-25 px-50 font-weight-bold">Approved / Marked</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(0, 207, 232, 0.12); color: #00cfe8;"><i data-feather="calendar"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Full Month Matrix Card -->
<div class="card mb-2">
    <div class="card-header border-bottom py-1 d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Attendance Sheet — {{ $monthName }}</h4>
            <small class="text-muted">Full-month register ({{ $daysInMonth }} days) &bull; {{ count($rows) }} Employee(s)</small>
        </div>
        <div class="att-legend">
            <span><span class="att-pill att-p">P</span> Present</span>
            <span><span class="att-pill att-l">L</span> Late</span>
            <span><span class="att-pill att-a">A</span> Absent</span>
            <span><span class="att-pill att-lv">LV</span> Leave</span>
            <span><span class="att-pill att-h">H</span> Holiday ({{ $holidayCount ?? 0 }})</span>
            <span class="text-muted"><strong>Fri</strong> = Weekend</span>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="att-sheet-wrap">
            <table class="att-sheet-table">
                <thead>
                    <tr>
                        <th class="col-emp">Employee</th>
                        @foreach($days as $d)
                            <th class="{{ $d['is_holiday'] ? 'col-holiday' : ($d['is_weekend'] ? 'col-weekend' : '') }}" title="{{ $d['holiday_title'] ? ($d['date'] . ' — Holiday: ' . $d['holiday_title']) : $d['date'] }}">
                                <div>{{ sprintf('%02d', $d['day']) }}</div>
                                <div style="font-size: 9px; opacity: 0.85;">{{ $d['short_day'] }}</div>
                            </th>
                        @endforeach
                        <th>P</th>
                        <th>L</th>
                        <th>A</th>
                        <th>LV</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr>
                        <td class="col-emp">
                            <strong class="text-dark d-block">{{ $row['employee']->name }}</strong>
                            <small class="text-muted">{{ $row['employee']->employee_code }} &bull; {{ $row['employee']->designation ?: 'Staff' }}</small>
                        </td>
                        @foreach($days as $d)
                            @php
                                $att = $row['days'][$d['day']] ?? null;
                                $st = $att?->status;
                                $cellClass = $d['is_holiday'] ? 'col-holiday' : ($d['is_weekend'] ? 'col-weekend' : '');
                                $tip = $d['is_holiday']
                                    ? ('Holiday: ' . $d['holiday_title'])
                                    : ($att ? (ucfirst($st) . ($att->check_in ? ' • In: ' . substr($att->check_in, 0, 5) : '') . ($att->note ? ' • ' . $att->note : '')) : 'Not Marked');
                            @endphp
                            <td class="{{ $cellClass }}" title="{{ $tip }}">
                                @if($d['is_holiday'] && $st !== 'present' && $st !== 'late')
                                    <span class="att-pill att-h">H</span>
                                @elseif($st === 'present')
                                    <span class="att-pill att-p">P</span>
                                @elseif($st === 'late')
                                    <span class="att-pill att-l">L</span>
                                @elseif($st === 'absent')
                                    <span class="att-pill att-a">A</span>
                                @elseif($st === 'leave')
                                    <span class="att-pill att-lv">LV</span>
                                @else
                                    <span class="att-none">&middot;</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="att-sum-cell text-success">{{ $row['present'] }}</td>
                        <td class="att-sum-cell text-warning">{{ $row['late'] }}</td>
                        <td class="att-sum-cell text-danger">{{ $row['absent'] }}</td>
                        <td class="att-sum-cell text-info">{{ $row['leave'] }}</td>
                        <td class="att-sum-cell">{{ $row['rate'] }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ count($days) + 6 }}" class="text-center text-muted py-3">No employee attendance records found for {{ $monthName }}.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($singleDetail)
<!-- Single Employee Day-by-Day Detailed Log -->
<div class="card">
    <div class="card-header border-bottom py-1">
        <h4 class="card-title mb-0">Day-by-Day Attendance Log — {{ $singleDetail['employee']->name }} ({{ $monthName }})</h4>
    </div>
    <div class="card-body table-responsive pt-2">
        <table class="table table-bordered table-sm mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th class="text-center">Status</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                @foreach($days as $d)
                @php $att = $singleDetail['days'][$d['day']] ?? null; @endphp
                <tr class="{{ $d['is_weekend'] ? 'table-light' : '' }}">
                    <td><strong>{{ \Carbon\Carbon::parse($d['date'])->format('d M, Y') }}</strong></td>
                    <td>{{ $d['short_day'] }}{{ $d['is_weekend'] ? ' (Weekend)' : '' }}</td>
                    <td class="text-center">
                        @if($att)
                            @php
                                $bMap = ['present' => 'success', 'late' => 'warning', 'absent' => 'danger', 'leave' => 'info'];
                            @endphp
                            <span class="badge badge-light-{{ $bMap[$att->status] ?? 'secondary' }} text-uppercase font-weight-bold">{{ $att->status }}</span>
                        @else
                            <span class="text-muted small">Not Marked</span>
                        @endif
                    </td>
                    <td>{{ $att?->check_in ? substr($att->check_in, 0, 5) : '-' }}</td>
                    <td>{{ $att?->check_out ? substr($att->check_out, 0, 5) : '-' }}</td>
                    <td>{{ $att?->note ?: '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
