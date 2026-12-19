@extends('layouts.admin')
@section('title', 'Employee Profile — ' . $employee->name)

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    <a href="{{ route('admin.hr.attendance.sheet', ['employee_id' => $employee->id]) }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="calendar" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Attendance Sheet</span>
    </a>
    @can('hr.edit')
    <a href="{{ route('admin.hr.employees.edit', $employee->id) }}" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="edit-2" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Edit</span>
    </a>
    @endcan
    <a href="{{ route('admin.hr.employees.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="arrow-left" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Back</span>
    </a>
</div>
@endsection

@section('content')
<div class="card mb-2">
    <div class="card-body">
        <div class="d-flex align-items-center flex-wrap" style="gap: 16px;">
            @if($employee->photo)
                <img src="{{ asset('storage/' . ltrim($employee->photo, '/')) }}" style="width:76px;height:76px;border-radius:12px;object-fit:cover;border:1px solid #e2e8f0;" alt="">
            @else
                <div style="width:76px;height:76px;border-radius:12px;background:#eef2f7;color:#111c38;font-weight:700;font-size:24px;display:inline-flex;align-items:center;justify-content:center;">
                    {{ strtoupper(substr($employee->name, 0, 2)) }}
                </div>
            @endif
            <div class="flex-fill">
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="mb-0 font-weight-bold" style="color: #111c38;">{{ $employee->name }}</h3>
                    <span class="badge badge-light-primary">{{ $employee->employee_code }}</span>
                    <span class="badge badge-light-{{ $employee->status === 'active' ? 'success' : 'secondary' }} text-uppercase">{{ $employee->status }}</span>
                </div>
                <div class="text-muted mt-25">
                    <strong>{{ $employee->designation ?: 'Staff' }}</strong>
                    @if($employee->department) &bull; {{ $employee->department }} @endif
                    &bull; {{ $employee->branch?->name ?? 'Main Branch' }}
                </div>
                <div class="small text-muted mt-25">
                    @if($employee->phone) Phone: <strong>{{ $employee->phone }}</strong> &bull; @endif
                    @if($employee->email) Email: <strong>{{ $employee->email }}</strong> &bull; @endif
                    Joined: <strong>{{ $employee->joining_date?->format('d M, Y') ?? '-' }}</strong>
                </div>
            </div>
            <div class="text-md-right">
                <div class="small text-muted text-uppercase font-weight-bold">Assigned Monthly Salary</div>
                <h2 class="mb-0 font-weight-bolder text-primary">৳ {{ number_format((float) $employee->monthly_salary, 2) }}</h2>
                @if($employee->bank_name || $employee->bank_account_no)
                    <div class="small text-muted mt-25">{{ $employee->bank_name }} {{ $employee->bank_account_no ? '• A/C: ' . $employee->bank_account_no : '' }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Annual Leave Balance Card -->
<div class="card mb-2">
    <div class="card-header border-bottom py-1 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div>
            <h4 class="card-title mb-0">Annual Leave Balance — {{ $leaveYear }}</h4>
            <small class="text-muted">Approved leaves automatically deduct from annual quota</small>
        </div>
        <form method="GET" action="{{ route('admin.hr.employees.show', $employee->id) }}" class="d-inline-flex align-items-center" style="gap: 6px;">
            <label class="small font-weight-bold mb-0">Year:</label>
            <select name="leave_year" class="form-control form-control-sm" style="width: 95px;" onchange="this.form.submit()">
                @for($y = date('Y') + 1; $y >= 2023; $y--)
                    <option value="{{ $y }}" {{ (int) $leaveYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>
    <div class="card-body table-responsive pt-2">
        <table class="table table-bordered table-sm mb-0">
            <thead>
                <tr>
                    <th>Leave Type</th>
                    <th class="text-center">Pay Type</th>
                    <th class="text-center">Annual Quota</th>
                    <th class="text-center">Used (Approved)</th>
                    <th class="text-center">Pending</th>
                    <th class="text-center">Remaining Balance</th>
                    <th style="min-width: 150px;">Usage</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaveBalances as $bal)
                @php
                    $isUnlimited = $bal['quota'] === null;
                    $pct = (!$isUnlimited && $bal['quota'] > 0) ? min(100, (int) round(($bal['used'] / $bal['quota']) * 100)) : 0;
                    $barColor = $pct >= 90 ? '#ea5455' : ($pct >= 60 ? '#ff9f43' : '#28c76f');
                @endphp
                <tr>
                    <td><strong>{{ $bal['name'] }}</strong></td>
                    <td class="text-center">
                        <span class="badge badge-light-{{ $bal['is_paid'] ? 'success' : 'danger' }}">{{ $bal['is_paid'] ? 'Paid' : 'Unpaid' }}</span>
                    </td>
                    <td class="text-center font-weight-bold">{{ $isUnlimited ? 'Unlimited' : $bal['quota'] . ' days' }}</td>
                    <td class="text-center"><span class="badge badge-light-info font-weight-bold">{{ $bal['used'] }} day(s)</span></td>
                    <td class="text-center">
                        @if($bal['pending'] > 0)
                            <span class="badge badge-light-warning font-weight-bold">{{ $bal['pending'] }} day(s)</span>
                        @else
                            <span class="text-muted">0</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($isUnlimited)
                            <span class="badge badge-light-secondary font-weight-bold">Unlimited</span>
                        @else
                            <span class="badge badge-light-{{ $bal['remaining'] > 0 ? 'success' : 'danger' }} font-weight-bolder" style="font-size: 0.85rem;">
                                {{ $bal['remaining'] }} / {{ $bal['quota'] }} days
                            </span>
                        @endif
                    </td>
                    <td>
                        @if($isUnlimited)
                            <span class="small text-muted">No quota limit</span>
                        @else
                            <div style="height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                                <div style="width: {{ $pct }}%; height: 100%; background: {{ $barColor }};"></div>
                            </div>
                            <div class="small text-muted mt-25">{{ $pct }}% used</div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted">No active leave types configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-lg-7 col-12 mb-2">
        <div class="card h-100">
            <div class="card-header border-bottom py-1">
                <h4 class="card-title mb-0">Recent Payroll History</h4>
            </div>
            <div class="card-body table-responsive pt-1">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th class="text-right">Net Salary</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Due</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Payslip</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employee->payrolls as $p)
                        <tr>
                            <td><strong>{{ date('F Y', mktime(0, 0, 0, $p->month, 1, $p->year)) }}</strong></td>
                            <td class="text-right">৳{{ number_format((float) $p->net_salary, 2) }}</td>
                            <td class="text-right text-success">৳{{ number_format((float) $p->paid_amount, 2) }}</td>
                            <td class="text-right text-danger">৳{{ number_format((float) $p->due_amount, 2) }}</td>
                            <td class="text-center">
                                <span class="badge badge-light-{{ $p->status === 'paid' ? 'success' : ($p->status === 'partial' ? 'info' : 'warning') }} text-uppercase">{{ $p->status }}</span>
                            </td>
                            <td class="text-right">
                                @if($p->status === 'paid' && (float) $p->due_amount <= 0)
                                    <a href="{{ route('admin.hr.payroll.payslip', $p->id) }}" target="_blank" class="btn btn-xs btn-outline-primary">Payslip</a>
                                @else
                                    <span class="text-muted small">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted">No payroll records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5 col-12 mb-2">
        <div class="card h-100">
            <div class="card-header border-bottom py-1">
                <h4 class="card-title mb-0">Recent Leave History</h4>
            </div>
            <div class="card-body table-responsive pt-1">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Dates</th>
                            <th class="text-center">Days</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employee->leaves as $lv)
                        <tr>
                            <td><strong>{{ $lv->leaveType?->name ?? '-' }}</strong></td>
                            <td class="small">{{ $lv->start_date?->format('d M') }} &ndash; {{ $lv->end_date?->format('d M Y') }}</td>
                            <td class="text-center">{{ $lv->total_days }}</td>
                            <td class="text-center">
                                <span class="badge badge-light-{{ $lv->status === 'approved' ? 'success' : ($lv->status === 'rejected' ? 'danger' : 'warning') }} text-uppercase">{{ $lv->status }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted">No leave records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
