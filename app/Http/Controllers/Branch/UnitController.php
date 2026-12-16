<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Unit;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UnitController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:unit.list')->only('index');
        $this->middleware('can:unit.create')->only(['create', 'store']);
        $this->middleware('can:unit.edit')->only(['edit', 'update']);
        $this->middleware('can:unit.delete')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $canEdit = auth('branch')->user()->can('unit.edit');
            return DataTables::of(Unit::query()->latest('id'))
                ->addIndexColumn()
                ->editColumn('name', fn ($u) => '<strong>' . e($u->name) . '</strong>')
                ->addColumn('status_badge', fn ($u) => $u->status ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-danger">Inactive</span>')
                ->addColumn('action', fn ($u) => $canEdit ? '<a href="' . route('branch.unit.edit', $u->id) . '" class="btn btn-sm btn-outline-primary">Edit</a>' : '—')
                ->rawColumns(['name', 'status_badge', 'action'])
                ->make(true);
        }
        return view('branch.unit.index');
    }

    public function create()
    {
        return view('branch.unit.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:units,name',
            'status' => 'nullable|boolean',
        ]);

        Unit::create([
            'name' => trim($validated['name']),
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Unit created successfully.', 'Success');
        return redirect()->route('branch.unit.index');
    }

    public function edit(string $id)
    {
        $unit = Unit::findOrFail($id);
        return view('branch.unit.edit', compact('unit'));
    }

    public function update(Request $request, string $id)
    {
        $unit = Unit::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:units,name,' . $unit->id,
            'status' => 'nullable|boolean',
        ]);

        $unit->update([
            'name' => trim($validated['name']),
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Unit updated successfully.', 'Success');
        return redirect()->route('branch.unit.index');
    }

    public function destroy(string $id)
    {
        abort(403, 'Deleting units is not allowed from Branch panel.');
    }
}
