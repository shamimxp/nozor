<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\HrHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class HrHolidayController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('hr');
    }

    public function index(Request $request)
    {
        $canEdit = auth('admin')->user()->can('hr.edit');
        $canDelete = auth('admin')->user()->can('hr.delete');

        if ($request->ajax()) {
            $query = HrHoliday::with('branch')->orderByDesc('start_date');

            if ($request->filled('year')) {
                $query->whereYear('start_date', (int) $request->year);
            }
            if ($request->filled('branch_id')) {
                $bid = (int) $request->branch_id;
                $query->where(function ($q) use ($bid) {
                    $q->whereNull('branch_id')->orWhere('branch_id', $bid);
                });
            }

            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            $summary = [
                'total_holidays' => (clone $query)->reorder()->count(),
                'total_days'     => (int) (clone $query)->reorder()->sum('total_days'),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('title', fn ($r) => '<strong class="text-dark">' . e($r->title) . '</strong>')
                ->addColumn('scope_badge', function ($r) {
                    if (!$r->branch_id) {
                        return '<span class="badge badge-light-primary">All Branches (Public)</span>';
                    }

                    return '<span class="badge badge-light-info">' . e($r->branch?->name ?? ('Branch #' . $r->branch_id)) . '</span>';
                })
                ->addColumn('date_range', function ($r) {
                    if ($r->start_date && $r->end_date && $r->start_date->equalTo($r->end_date)) {
                        return '<span class="text-nowrap font-weight-bold">' . $r->start_date->format('d M, Y (D)') . '</span>';
                    }

                    return '<span class="text-nowrap font-weight-bold">'
                        . ($r->start_date?->format('d M, Y') ?? '-')
                        . ' &ndash; '
                        . ($r->end_date?->format('d M, Y') ?? '-')
                        . '</span>';
                })
                ->editColumn('total_days', fn ($r) => '<span class="badge badge-light-success font-weight-bold">' . (int) $r->total_days . ' day(s)</span>')
                ->editColumn('description', fn ($r) => e($r->description ?: '-'))
                ->addColumn('action', function ($r) use ($canEdit, $canDelete) {
                    $html = '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;">';
                    if ($canEdit) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center editHolidayBtn" style="gap:4px;"'
                            . ' data-id="' . $r->id . '"'
                            . ' data-title="' . e($r->title) . '"'
                            . ' data-branch-id="' . ($r->branch_id ?? '') . '"'
                            . ' data-start="' . ($r->start_date?->format('Y-m-d') ?? '') . '"'
                            . ' data-end="' . ($r->end_date?->format('Y-m-d') ?? '') . '"'
                            . ' data-description="' . e($r->description ?? '') . '">'
                            . '<i data-feather="edit-2"></i><span>Edit</span></button>';
                    }
                    if ($canDelete) {
                        $html .= '<button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center deleteHolidayBtn" data-id="' . $r->id . '" data-title="' . e($r->title) . '"><i data-feather="trash-2"></i></button>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['title', 'scope_badge', 'date_range', 'total_days', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        $year = (int) $request->input('year', date('Y'));

        return view('admin.hr.holidays.index', compact('branches', 'year'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id'   => 'nullable|integer|exists:branches,id',
            'title'       => 'required|string|max:255',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $holiday = HrHoliday::create([
            'branch_id'   => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'title'       => trim($validated['title']),
            'start_date'  => $start->toDateString(),
            'end_date'    => $end->toDateString(),
            'total_days'  => $start->diffInDays($end) + 1,
            'description' => $validated['description'] ?? null,
            'created_by'  => auth('admin')->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Holiday added successfully.',
            'data'    => $holiday,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $holiday = HrHoliday::findOrFail($id);

        $validated = $request->validate([
            'branch_id'   => 'nullable|integer|exists:branches,id',
            'title'       => 'required|string|max:255',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'description' => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $holiday->update([
            'branch_id'   => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'title'       => trim($validated['title']),
            'start_date'  => $start->toDateString(),
            'end_date'    => $end->toDateString(),
            'total_days'  => $start->diffInDays($end) + 1,
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Holiday updated successfully.',
        ]);
    }

    public function destroy(string $id)
    {
        $holiday = HrHoliday::findOrFail($id);
        $holiday->delete();

        return response()->json([
            'success' => true,
            'message' => 'Holiday deleted successfully.',
        ]);
    }
}
