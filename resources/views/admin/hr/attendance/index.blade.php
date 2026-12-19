@extends('layouts.admin')
@section('title', 'Daily Attendance')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    <a href="{{ route('admin.hr.attendance.sheet') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="grid" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Monthly Attendance Sheet</span>
    </a>
</div>
@endsection

@section('content')
@if(!empty($holiday))
<div class="alert alert-primary mb-2" role="alert">
    <div class="alert-body d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
        <div>
            <strong>Public / Company Holiday: {{ $holiday->title }}</strong>
            @if($holiday->description) &mdash; {{ $holiday->description }} @endif
        </div>
        <span class="badge badge-primary">No Salary Deduction</span>
    </div>
</div>
@endif
<!-- Date & Branch Selector -->
<div class="card mb-2">
    <div class="card-body py-1">
        <form method="GET" action="{{ route('admin.hr.attendance.index') }}" class="row align-items-end">
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Attendance Date</label>
                <input type="date" name="date" class="form-control" value="{{ $date }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select name="branch_id" class="form-control select2" onchange="this.form.submit()">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (int) $branchId === (int) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-12 form-group mb-1 d-flex justify-content-md-end flex-wrap" style="gap: 6px;">
                <button type="button" class="btn btn-sm btn-outline-success" id="markAllPresent">Mark All Present</button>
                <button type="button" class="btn btn-sm btn-outline-danger" id="markAllAbsent">Mark All Absent</button>
            </div>
        </form>
    </div>
</div>

<!-- 4 Status Summary KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Present</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-success" style="font-weight: 700;">{{ $counts['present'] }}</h3>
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
                        <span class="fieldora-stat-label d-block">Late</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-warning" style="font-weight: 700;">{{ $counts['late'] }}</h3>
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
                        <span class="fieldora-stat-label d-block">Absent</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-danger" style="font-weight: 700;">{{ $counts['absent'] }}</h3>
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
                        <span class="fieldora-stat-label d-block">On Leave</span>
                        <h3 class="fieldora-stat-value mt-25 mb-25 text-info" style="font-weight: 700;">{{ $counts['leave'] }}</h3>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(0, 207, 232, 0.12); color: #00cfe8;"><i data-feather="calendar"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Marking Form -->
<div class="card">
    <div class="card-header border-bottom py-1 d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0">Attendance Register — {{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}</h4>
        <span class="badge badge-light-primary">{{ $employees->count() }} Active Employee(s)</span>
    </div>
    <div class="card-body pt-2">
        @if($employees->isEmpty())
            <div class="alert alert-info mb-0">
                <div class="alert-body">No active employees found for this branch. <a href="{{ route('admin.hr.employees.create') }}" class="font-weight-bold">Add an Employee</a> first.</div>
            </div>
        @else
        <form action="{{ route('admin.hr.attendance.store-bulk') }}" method="POST">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $date }}">
            <input type="hidden" name="branch_id" value="{{ $branchId }}">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>Employee</th>
                            <th style="min-width: 270px;">Status</th>
                            <th style="width: 130px;">Check In</th>
                            <th style="width: 130px;">Check Out</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($employees as $idx => $emp)
                        @php
                            $att = $attendanceMap->get($emp->id);
                            $isApprovedLeave = $att && $att->status === 'leave' && !empty($att->leave_id);
                            $currentStatus = $att?->status ?? 'present';
                        @endphp
                        <tr class="{{ $isApprovedLeave ? 'table-light' : '' }}">
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                @if(!$isApprovedLeave)
                                    <input type="hidden" name="records[{{ $idx }}][employee_id]" value="{{ $emp->id }}">
                                @endif
                                <strong>{{ $emp->name }}</strong>
                                <span class="badge badge-light-primary ml-25">{{ $emp->employee_code }}</span>
                                <div class="small text-muted">{{ $emp->designation ?: 'Staff' }}</div>
                            </td>
                            <td>
                                @if($isApprovedLeave)
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <span class="badge badge-light-info font-weight-bolder py-50 px-1" style="font-size: 0.85rem;">
                                            <i data-feather="calendar" style="width:13px;height:13px;" class="mr-25"></i>
                                            On Approved Leave ({{ $att->leave?->leaveType?->name ?? 'Leave' }})
                                        </span>
                                    </div>
                                @else
                                    <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                                        <label class="btn btn-sm btn-outline-success {{ $currentStatus === 'present' ? 'active' : '' }}">
                                            <input type="radio" class="att-status-radio" name="records[{{ $idx }}][status]" value="present" {{ $currentStatus === 'present' ? 'checked' : '' }}> Present
                                        </label>
                                        <label class="btn btn-sm btn-outline-warning {{ $currentStatus === 'late' ? 'active' : '' }}">
                                            <input type="radio" class="att-status-radio" name="records[{{ $idx }}][status]" value="late" {{ $currentStatus === 'late' ? 'checked' : '' }}> Late
                                        </label>
                                        <label class="btn btn-sm btn-outline-danger {{ $currentStatus === 'absent' ? 'active' : '' }}">
                                            <input type="radio" class="att-status-radio" name="records[{{ $idx }}][status]" value="absent" {{ $currentStatus === 'absent' ? 'checked' : '' }}> Absent
                                        </label>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($isApprovedLeave)
                                    <span class="text-muted small">&mdash;</span>
                                @else
                                    <input type="time" name="records[{{ $idx }}][check_in]" class="form-control form-control-sm" value="{{ $att?->check_in ? substr($att->check_in, 0, 5) : '' }}">
                                @endif
                            </td>
                            <td>
                                @if($isApprovedLeave)
                                    <span class="text-muted small">&mdash;</span>
                                @else
                                    <input type="time" name="records[{{ $idx }}][check_out]" class="form-control form-control-sm" value="{{ $att?->check_out ? substr($att->check_out, 0, 5) : '' }}">
                                @endif
                            </td>
                            <td>
                                @if($isApprovedLeave)
                                    <span class="small text-muted">{{ $att->note ?: 'Managed via Leave Management' }}</span>
                                @else
                                    <input type="text" name="records[{{ $idx }}][note]" class="form-control form-control-sm" value="{{ $att?->note }}" placeholder="Optional note">
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-primary d-inline-flex align-items-center" style="gap: 6px;">
                    <i data-feather="save" style="width: 15px; height: 15px;"></i>
                    <span>Save Attendance</span>
                </button>
            </div>
        </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    $('#markAllPresent').on('click', function() {
        $('.att-status-radio[value="present"]').each(function() {
            $(this).prop('checked', true).closest('label').addClass('active').siblings('label').removeClass('active');
        });
    });
    $('#markAllAbsent').on('click', function() {
        $('.att-status-radio[value="absent"]').each(function() {
            $(this).prop('checked', true).closest('label').addClass('active').siblings('label').removeClass('active');
        });
    });
});
</script>
@endpush
