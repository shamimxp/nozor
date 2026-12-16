<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:category.list')->only('index');
        $this->middleware('can:category.create')->only(['create', 'store']);
        $this->middleware('can:category.edit')->only(['edit', 'update']);
        $this->middleware('can:category.delete')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $canEdit = auth('branch')->user()->can('category.edit');
            return DataTables::of(Category::query()->latest('id'))
                ->addIndexColumn()
                ->editColumn('name', fn ($c) => '<strong>' . e($c->name) . '</strong>')
                ->editColumn('slug', fn ($c) => '<code>' . e($c->slug) . '</code>')
                ->addColumn('status_badge', fn ($c) => $c->status ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-danger">Inactive</span>')
                ->addColumn('action', fn ($c) => $canEdit ? '<a href="' . route('branch.category.edit', $c->id) . '" class="btn btn-sm btn-outline-primary">Edit</a>' : '—')
                ->rawColumns(['name', 'slug', 'status_badge', 'action'])
                ->make(true);
        }
        return view('branch.category.index');
    }

    public function create()
    {
        return view('branch.category.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:categories,name',
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (Category::withTrashed()->where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A category with this name/slug already exists.'])->withInput();
        }

        Category::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Category created successfully.', 'Success');
        return redirect()->route('branch.category.index');
    }

    public function edit(string $id)
    {
        $category = Category::findOrFail($id);
        return view('branch.category.edit', compact('category'));
    }

    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:categories,name,' . $category->id,
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (Category::withTrashed()->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            return back()->withErrors(['name' => 'A category with this name/slug already exists.'])->withInput();
        }

        $category->update([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Category updated successfully.', 'Success');
        return redirect()->route('branch.category.index');
    }

    public function destroy(string $id)
    {
        abort(403, 'Deleting categories is not allowed from Branch panel.');
    }
}
