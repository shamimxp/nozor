<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrAttendance;
use App\Models\HrEmployee;
use App\Models\HrHoliday;
use Barryvdh\DomPDF\Facade\Pdf;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrAttendanceController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr', [
            'hr.list'   => ['monthlySheet', 'monthlySheetPdf'],
            'hr.create' => ['storeBulk'],
        ]);
    }

    /**
     * Daily Attendance Marking Page (All Active Employees for a Date).
     */
    public function index(Request $request)
    {
        $date = $request->input('date', date('Y-m-d'));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : Branch::MAIN_BRANCH_ID;

        $empQuery = HrEmployee::with('branch')->where('status', 'active')->orderBy('employee_code');
        if ($branchId > 0) {
            $empQuery->where('branch_id', $branchId);
        }
        $employees = $empQuery->get();

        $attendanceMap = HrAttendance::with('leave.leaveType')
            ->whereDate('attendance_date', $date)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->keyBy('employee_id');

        $counts = [
            'present' => $attendanceMap->where('status', 'present')->count(),
            'late'    => $attendanceMap->where('status', 'late')->count(),
            'absent'  => $attendanceMap->where('status', 'absent')->count(),
            'leave'   => $attendanceMap->where('status', 'leave')->count(),
        ];

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $holiday = HrHoliday::findForDate($date, $branchId);

        return view('admin.hr.attendance.index', compact(
            'date',
            'branchId',
            'branches',
            'employees',
            'attendanceMap',
            'counts',
            'holiday'
        ));
    }

    /**
     * Save Daily Bulk Attendance for Selected Date.
     */
    public function storeBulk(Request $request)
    {
        $validated = $request->validate([
            'attendance_date'         => 'required|date',
            'records'                 => 'nullable|array',
            'records.*.employee_id'   => 'required|integer|exists:hr_employees,id',
            'records.*.status'        => 'required|in:present,absent,late',
            'records.*.check_in'      => 'nullable|string|max:10',
            'records.*.check_out'     => 'nullable|string|max:10',
            'records.*.note'          => 'nullable|string|max:500',
        ]);

        $records = $validated['records'] ?? [];
        if (empty($records)) {
            Toastr::info('No editable attendance rows to save for this date.', 'Info');

            return redirect()->route('admin.hr.attendance.index', [
                'date'      => Carbon::parse($validated['attendance_date'])->toDateString(),
                'branch_id' => $request->input('branch_id', Branch::MAIN_BRANCH_ID),
            ]);
        }

        $date = Carbon::parse($validated['attendance_date'])->toDateString();
        $adminId = auth('admin')->id();
        $empIds = collect($records)->pluck('employee_id')->unique()->all();
        $empBranchMap = HrEmployee::whereIn('id', $empIds)->pluck('branch_id', 'id');

        DB::transaction(function () use ($records, $date, $adminId, $empBranchMap) {
            foreach ($records as $rec) {
                $empId = (int) $rec['employee_id'];

                // Protect approved Leave records from being overwritten by bulk attendance
                $existingApprovedLeave = HrAttendance::where('employee_id', $empId)
                    ->whereDate('attendance_date', $date)
                    ->where('status', 'leave')
                    ->whereNotNull('leave_id')
                    ->exists();
                if ($existingApprovedLeave) {
                    continue;
                }

                HrAttendance::updateOrCreate(
                    [
                        'employee_id'     => $empId,
                        'attendance_date' => $date,
                    ],
                    [
                        'branch_id' => (int) ($empBranchMap[$empId] ?? Branch::MAIN_BRANCH_ID),
                        'status'    => $rec['status'],
                        'check_in'  => !empty($rec['check_in']) ? $rec['check_in'] : null,
                        'check_out' => !empty($rec['check_out']) ? $rec['check_out'] : null,
                        'note'      => $rec['note'] ?? null,
                        'marked_by' => $adminId,
                    ]
                );
            }
        });

        Toastr::success('Attendance saved for ' . Carbon::parse($date)->format('d M, Y') . '.', 'Success');

        return redirect()->route('admin.hr.attendance.index', [
            'date'      => $date,
            'branch_id' => $request->input('branch_id', Branch::MAIN_BRANCH_ID),
        ]);
    }

    /**
     * Build full-month attendance matrix data (shared by web sheet & PDF).
     */
    private function buildMonthlySheetData(Request $request): array
    {
        $year = max(2020, min(2100, (int) $request->input('year', date('Y'))));
        $month = max(1, min(12, (int) $request->input('month', date('n'))));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : 0;
        $employeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : 0;

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $holidayMap = HrHoliday::getHolidayDateMap($year, $month, $branchId > 0 ? $branchId : null);

        $days = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dt = Carbon::createFromDate($year, $month, $d);
            $days[] = [
                'day'           => $d,
                'date'          => $dt->toDateString(),
                'short_day'     => $dt->format('D'),
                'is_weekend'    => $dt->isFriday(),
                'is_holiday'    => isset($holidayMap[$d]),
                'holiday_title' => $holidayMap[$d] ?? null,
            ];
        }

        $empQuery = HrEmployee::with('branch')->orderBy('employee_code');
        if ($branchId > 0) {
            $empQuery->where('branch_id', $branchId);
        }
        if ($employeeId > 0) {
            $empQuery->where('id', $employeeId);
        } else {
            $empQuery->where('status', 'active');
        }
        $employees = $empQuery->get();

        $attendances = HrAttendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get();

        $matrix = [];
        foreach ($attendances as $att) {
            $dayNum = (int) $att->attendance_date->day;
            $matrix[$att->employee_id][$dayNum] = $att;
        }

        $rows = [];
        $totals = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0];

        foreach ($employees as $emp) {
            $empDays = $matrix[$emp->id] ?? [];
            $p = 0;
            $l = 0;
            $a = 0;
            $lv = 0;
            foreach ($empDays as $att) {
                if ($att->status === 'present') {
                    $p++;
                } elseif ($att->status === 'late') {
                    $l++;
                } elseif ($att->status === 'absent') {
                    $a++;
                } elseif ($att->status === 'leave') {
                    $lv++;
                }
            }
            $marked = $p + $l + $a + $lv;
            $rate = $marked > 0 ? round((($p + $l) / $marked) * 100, 1) : 0;

            $totals['present'] += $p;
            $totals['late'] += $l;
            $totals['absent'] += $a;
            $totals['leave'] += $lv;

            $rows[] = [
                'employee' => $emp,
                'days'     => $empDays,
                'present'  => $p,
                'late'     => $l,
                'absent'   => $a,
                'leave'    => $lv,
                'rate'     => $rate,
            ];
        }

        return [
            'year'         => $year,
            'month'        => $month,
            'monthName'    => $startOfMonth->format('F Y'),
            'daysInMonth'  => $daysInMonth,
            'days'         => $days,
            'holidayCount' => count($holidayMap),
            'branchId'     => $branchId,
            'employeeId'   => $employeeId,
            'rows'         => $rows,
            'totals'       => $totals,
            'singleDetail' => ($employeeId > 0 && count($rows) === 1) ? $rows[0] : null,
        ];
    }

    /**
     * Professional Full-Month Attendance Sheet View (Filterable by Month, Year, Employee, Branch).
     */
    public function monthlySheet(Request $request)
    {
        $data = $this->buildMonthlySheetData($request);
        $data['branches'] = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $data['allEmployees'] = HrEmployee::orderBy('name')->get(['id', 'name', 'employee_code', 'branch_id']);

        return view('admin.hr.attendance.sheet', $data);
    }

    /**
     * Download Full-Month Attendance Sheet as A4 Landscape PDF.
     */
    public function monthlySheetPdf(Request $request)
    {
        $data = $this->buildMonthlySheetData($request);
        $data['scopeLabel'] = $data['branchId'] > 0
            ? (Branch::where('id', $data['branchId'])->value('name') ?? 'Main Branch')
            : 'All Branches';

        $pdf = Pdf::loadView('admin.hr.attendance.sheet_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('attendance-sheet-' . $data['year'] . '-' . sprintf('%02d', $data['month']) . '.pdf');
    }
}
