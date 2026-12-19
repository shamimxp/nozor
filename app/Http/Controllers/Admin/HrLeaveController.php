<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrAttendance;
use App\Models\HrEmployee;
use App\Models\HrLeave;
use App\Models\HrLeaveType;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class HrLeaveController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr', [
            'hr.list'    => ['employeeBalance'],
            'hr.approve' => ['approve', 'reject'],
            'hr.create'  => ['store', 'storeType'],
            'hr.edit'    => ['updateType'],
            'hr.delete'  => ['destroy', 'destroyType'],
        ]);
    }

    public function index(Request $request)
    {
        $canApprove = auth('admin')->user()->can('hr.approve');
        $canDelete = auth('admin')->user()->can('hr.delete');

        if ($request->ajax()) {
            $query = HrLeave::with(['employee.branch', 'leaveType', 'approver'])->latest('id');

            if ($request->filled('branch_id')) {
                $query->where('branch_id', (int) $request->branch_id);
            }
            if ($request->filled('employee_id')) {
                $query->where('employee_id', (int) $request->employee_id);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('month') && $request->filled('year')) {
                $start = Carbon::createFromDate((int) $request->year, (int) $request->month, 1)->startOfMonth();
                $end = (clone $start)->endOfMonth();
                $query->where(function ($q) use ($start, $end) {
                    $q->whereBetween('start_date', [$start, $end])
                        ->orWhereBetween('end_date', [$start, $end]);
                });
            }

            $summary = [
                'pending'  => (clone $query)->reorder()->where('status', 'pending')->count(),
                'approved' => (clone $query)->reorder()->where('status', 'approved')->count(),
                'rejected' => (clone $query)->reorder()->where('status', 'rejected')->count(),
            ];

            // Pre-compute approved used days per (employee_id, leave_type_id, year) in 1 batch query
            $usedMap = HrLeave::where('status', 'approved')
                ->selectRaw('employee_id, leave_type_id, YEAR(start_date) as yr, SUM(total_days) as used_days')
                ->groupBy('employee_id', 'leave_type_id', DB::raw('YEAR(start_date)'))
                ->get()
                ->keyBy(fn ($row) => $row->employee_id . '|' . $row->leave_type_id . '|' . $row->yr);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('employee_info', function ($r) {
                    $name = $r->employee?->name ?? 'Deleted';
                    $code = $r->employee?->employee_code ?? '';
                    $branch = $r->employee?->branch?->name ?? 'Main Branch';

                    return '<strong>' . e($name) . '</strong>'
                        . ($code ? ' <span class="badge badge-light-primary">' . e($code) . '</span>' : '')
                        . '<div class="small text-muted">' . e($branch) . '</div>';
                })
                ->addColumn('leave_type_badge', function ($r) use ($usedMap) {
                    $paidTag = $r->leaveType?->is_paid
                        ? '<span class="badge badge-light-success ml-25">Paid</span>'
                        : '<span class="badge badge-light-danger ml-25">Unpaid</span>';

                    $quota = $r->leaveType?->annual_quota;
                    $yr = $r->start_date ? (int) $r->start_date->year : (int) date('Y');
                    $used = (int) ($usedMap->get($r->employee_id . '|' . $r->leave_type_id . '|' . $yr)?->used_days ?? 0);

                    if ($quota !== null) {
                        $rem = max(0, (int) $quota - $used);
                        $remCls = $rem > 0 ? 'text-primary' : 'text-danger';
                        $balHtml = '<div class="small mt-25"><span class="' . $remCls . ' font-weight-bold">Rem: ' . $rem . '/' . (int) $quota . '</span> <span class="text-muted">(Used: ' . $used . ')</span></div>';
                    } else {
                        $balHtml = '<div class="small text-muted mt-25">Unlimited (Used: ' . $used . ')</div>';
                    }

                    return '<strong>' . e($r->leaveType?->name ?? '-') . '</strong>' . $paidTag . $balHtml;
                })
                ->addColumn('date_range', function ($r) {
                    return '<span class="text-nowrap">'
                        . ($r->start_date?->format('d M Y') ?? '-')
                        . ' &ndash; '
                        . ($r->end_date?->format('d M Y') ?? '-')
                        . '</span>';
                })
                ->editColumn('total_days', fn ($r) => '<span class="badge badge-light-info font-weight-bold">' . (int) $r->total_days . ' day(s)</span>')
                ->editColumn('reason', function ($r) {
                    $html = e(\Illuminate\Support\Str::limit((string) ($r->reason ?: '-'), 70));
                    if ($r->admin_note) {
                        $html .= '<div class="small text-muted mt-25"><em>Note: ' . e($r->admin_note) . '</em></div>';
                    }
                    if ($r->attachment) {
                        $url = asset('storage/' . ltrim($r->attachment, '/'));
                        $html .= '<div class="mt-25"><a href="' . e($url) . '" target="_blank" class="badge badge-light-secondary">Attachment</a></div>';
                    }

                    return $html;
                })
                ->addColumn('status_badge', function ($r) {
                    $map = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
                    $cls = $map[$r->status] ?? 'secondary';
                    $html = '<span class="badge badge-light-' . $cls . ' text-uppercase font-weight-bold">' . e($r->status) . '</span>';
                    if ($r->approver && $r->approved_at) {
                        $html .= '<div class="small text-muted mt-25">' . e($r->approver->name) . '</div>';
                    }

                    return $html;
                })
                ->addColumn('action', function ($r) use ($canApprove, $canDelete) {
                    $html = '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">';
                    if ($canApprove && $r->status === 'pending') {
                        $html .= '<button type="button" class="btn btn-sm btn-success d-inline-flex align-items-center text-nowrap approveLeaveBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                            . ' data-leave-type="' . e($r->leaveType?->name ?? '') . '"'
                            . ' data-start="' . ($r->start_date?->format('Y-m-d') ?? '') . '"'
                            . ' data-end="' . ($r->end_date?->format('Y-m-d') ?? '') . '"'
                            . ' data-days="' . (int) $r->total_days . '">'
                            . '<i data-feather="check"></i><span>Approve</span></button>';
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center text-nowrap rejectLeaveBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-employee="' . e($r->employee?->name ?? '') . '"'
                            . ' data-leave-type="' . e($r->leaveType?->name ?? '') . '"'
                            . ' data-days="' . (int) $r->total_days . '">'
                            . '<i data-feather="x"></i><span>Reject</span></button>';
                    }
                    if ($canDelete) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center deleteLeaveBtn" data-id="' . $r->id . '" title="Delete"><i data-feather="trash-2"></i></button>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['employee_info', 'leave_type_badge', 'date_range', 'total_days', 'reason', 'status_badge', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $employees = HrEmployee::where('status', 'active')->orderBy('name')->get();
        $leaveTypes = HrLeaveType::where('status', 'active')->orderBy('name')->get();

        $pendingCount = HrLeave::where('status', 'pending')->count();
        $approvedCount = HrLeave::where('status', 'approved')->count();
        $rejectedCount = HrLeave::where('status', 'rejected')->count();

        return view('admin.hr.leaves.index', compact(
            'branches',
            'employees',
            'leaveTypes',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    /**
     * Return JSON leave balances for an employee for a given year (used by Leave Request modal).
     */
    public function employeeBalance(Request $request, string $employeeId)
    {
        $employee = HrEmployee::findOrFail($employeeId);
        $year = max(2020, min(2100, (int) $request->input('year', date('Y'))));

        return response()->json([
            'employee' => $employee->name,
            'year'     => $year,
            'balances' => $employee->getLeaveBalances($year),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id'   => 'required|integer|exists:hr_employees,id',
            'leave_type_id' => 'required|integer|exists:hr_leave_types,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'nullable|string|max:1000',
            'attachment'    => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        $employee = HrEmployee::findOrFail($validated['employee_id']);
        $leaveType = HrLeaveType::findOrFail($validated['leave_type_id']);
        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        $totalDays = $start->diffInDays($end) + 1;

        if ($leaveType->annual_quota !== null) {
            $used = (int) HrLeave::where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('start_date', $start->year)
                ->where('status', 'approved')
                ->sum('total_days');
            $remaining = max(0, (int) $leaveType->annual_quota - $used);

            if ($totalDays > $remaining) {
                $msg = "Insufficient {$leaveType->name} balance for {$start->year}. Available: {$remaining} day(s), Requested: {$totalDays} day(s).";
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->withErrors(['leave_type_id' => $msg])->withInput();
            }
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('hr/leaves', 'public');
        }

        $leave = HrLeave::create([
            'branch_id'     => (int) $employee->branch_id,
            'employee_id'   => $employee->id,
            'leave_type_id' => (int) $validated['leave_type_id'],
            'start_date'    => $start->toDateString(),
            'end_date'      => $end->toDateString(),
            'total_days'    => $totalDays,
            'reason'        => $validated['reason'] ?? null,
            'attachment'    => $attachmentPath,
            'status'        => 'pending',
            'created_by'    => auth('admin')->id(),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Leave request submitted (Pending Approval).',
                'data'    => $leave,
            ]);
        }

        return redirect()->route('admin.hr.leaves.index')->with('success', 'Leave request submitted.');
    }

    public function approve(Request $request, string $id)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $adminId = auth('admin')->id();
        $approvedDaysResult = 0;

        try {
            DB::transaction(function () use ($id, $request, $adminId, &$approvedDaysResult) {
                $leave = HrLeave::with('leaveType')->lockForUpdate()->findOrFail($id);
                if ($leave->status === 'approved') {
                    $approvedDaysResult = (int) $leave->total_days;

                    return;
                }

                $origDays = (int) $leave->total_days;
                $startDate = $request->filled('start_date')
                    ? Carbon::parse($request->input('start_date'))
                    : Carbon::parse($leave->start_date);
                $endDate = $request->filled('end_date')
                    ? Carbon::parse($request->input('end_date'))
                    : Carbon::parse($leave->end_date);

                $approvedDays = $startDate->diffInDays($endDate) + 1;
                if ($approvedDays > $origDays) {
                    throw new \RuntimeException("Approved days ({$approvedDays}) cannot exceed requested days ({$origDays}).");
                }

                if ($leave->leaveType && $leave->leaveType->annual_quota !== null) {
                    $yr = (int) $startDate->year;
                    $used = (int) HrLeave::where('employee_id', $leave->employee_id)
                        ->where('leave_type_id', $leave->leave_type_id)
                        ->whereYear('start_date', $yr)
                        ->where('status', 'approved')
                        ->sum('total_days');
                    $remaining = max(0, (int) $leave->leaveType->annual_quota - $used);
                    if ($approvedDays > $remaining) {
                        throw new \RuntimeException("Insufficient {$leave->leaveType->name} balance ({$remaining} day(s) remaining, {$approvedDays} day(s) approving).");
                    }
                }

                $note = trim((string) $request->input('admin_note', ''));
                if ($approvedDays < $origDays) {
                    $prefix = "Approved {$approvedDays} of {$origDays} requested day(s)";
                    $note = $note !== '' ? ($prefix . ' — ' . $note) : $prefix;
                }

                $leave->update([
                    'start_date'  => $startDate->toDateString(),
                    'end_date'    => $endDate->toDateString(),
                    'total_days'  => $approvedDays,
                    'status'      => 'approved',
                    'approved_by' => $adminId,
                    'approved_at' => now(),
                    'admin_note'  => $note !== '' ? $note : null,
                ]);

                $approvedDaysResult = $approvedDays;

                // Clear any prior auto-synced leave marks for this leave, then sync approved range
                HrAttendance::where('leave_id', $leave->id)->delete();

                $period = CarbonPeriod::create($startDate, $endDate);
                foreach ($period as $date) {
                    $existing = HrAttendance::where('employee_id', $leave->employee_id)
                        ->whereDate('attendance_date', $date->toDateString())
                        ->first();

                    if ($existing && in_array($existing->status, ['present', 'late'], true)) {
                        continue;
                    }

                    HrAttendance::updateOrCreate(
                        [
                            'employee_id'     => $leave->employee_id,
                            'attendance_date' => $date->toDateString(),
                        ],
                        [
                            'branch_id' => (int) $leave->branch_id,
                            'status'    => 'leave',
                            'leave_id'  => $leave->id,
                            'note'      => 'Approved Leave: ' . ($leave->leaveType?->name ?? 'Leave'),
                            'marked_by' => $adminId,
                        ]
                    );
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Leave approved for {$approvedDaysResult} day(s) and synced to Attendance Sheet.",
        ]);
    }

    public function reject(Request $request, string $id)
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($id, $request) {
            $leave = HrLeave::lockForUpdate()->findOrFail($id);
            $leave->update([
                'status'      => 'rejected',
                'approved_by' => auth('admin')->id(),
                'approved_at' => now(),
                'admin_note'  => $request->input('admin_note'),
            ]);

            HrAttendance::where('leave_id', $leave->id)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Leave request rejected.',
        ]);
    }

    public function destroy(string $id)
    {
        DB::transaction(function () use ($id) {
            $leave = HrLeave::findOrFail($id);
            HrAttendance::where('leave_id', $leave->id)->delete();
            $leave->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Leave record deleted.',
        ]);
    }

    public function storeType(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:120',
            'annual_quota' => 'nullable|integer|min:0|max:365',
            'is_paid'      => 'required|boolean',
        ]);

        $type = HrLeaveType::create([
            'branch_id'    => null,
            'name'         => trim($validated['name']),
            'annual_quota' => $validated['annual_quota'] ?? null,
            'is_paid'      => (bool) $validated['is_paid'],
            'status'       => 'active',
            'created_by'   => auth('admin')->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Leave type added.',
            'data'    => $type,
        ]);
    }

    public function updateType(Request $request, string $id)
    {
        $type = HrLeaveType::findOrFail($id);

        $validated = $request->validate([
            'name'         => 'required|string|max:120',
            'annual_quota' => 'nullable|integer|min:0|max:365',
            'is_paid'      => 'required|boolean',
        ]);

        $type->update([
            'name'         => trim($validated['name']),
            'annual_quota' => $validated['annual_quota'] !== '' ? $validated['annual_quota'] : null,
            'is_paid'      => (bool) $validated['is_paid'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Leave type updated successfully.',
            'data'    => $type,
        ]);
    }

    public function destroyType(string $id)
    {
        $type = HrLeaveType::findOrFail($id);
        if ($type->leaves()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete leave type that is already used in leave requests.',
            ], 422);
        }
        $type->delete();

        return response()->json([
            'success' => true,
            'message' => 'Leave type deleted.',
        ]);
    }
}
