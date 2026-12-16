<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class SubCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:sub_category.list')->only('index');
        $this->middleware('can:sub_category.create')->only(['create', 'store']);
        $this->middleware('can:sub_category.edit')->only(['edit', 'update']);
        $this->middleware('can:sub_category.delete')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $canEdit = auth('branch')->user()->can('sub_category.edit');
            $query = SubCategory::with('category')->latest('id');
            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $s = trim((string) $request->input('search.value', ''));
                    if ($s !== '') {
                        $q->where('name', 'LIKE', "%{$s}%")
                          ->orWhereHas('category', fn ($cq) => $cq->where('name', 'LIKE', "%{$s}%"));
                    }
                })
                ->addColumn('category_name', fn ($sc) => e($sc->category?->name ?? '-'))
                ->editColumn('name', fn ($sc) => '<strong>' . e($sc->name) . '</strong>')
                ->addColumn('status_badge', fn ($sc) => $sc->status ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-danger">Inactive</span>')
                ->addColumn('action', fn ($sc) => $canEdit ? '<a href="' . route('branch.sub-category.edit', $sc->id) . '" class="btn btn-sm btn-outline-primary">Edit</a>' : '—')
                ->rawColumns(['name', 'status_badge', 'action'])
                ->make(true);
        }
        return view('branch.sub_category.index');
    }

    public function create()
    {
        $categories = Category::where('status', 1)->orderBy('name')->get();
        return view('branch.sub_category.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:120|unique:sub_categories,name',
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (SubCategory::withTrashed()->where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A sub-category with this name/slug already exists.'])->withInput();
        }

        SubCategory::create([
            'category_id' => $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Sub-Category created successfully.', 'Success');
        return redirect()->route('branch.sub-category.index');
    }

    public function edit(string $id)
    {
        $subCategory = SubCategory::findOrFail($id);
        $categories = Category::where('status', 1)->orderBy('name')->get();
        return view('branch.sub_category.edit', compact('subCategory', 'categories'));
    }

    public function update(Request $request, string $id)
    {
        $subCategory = SubCategory::findOrFail($id);
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:120|unique:sub_categories,name,' . $subCategory->id,
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (SubCategory::withTrashed()->where('slug', $slug)->where('id', '!=', $subCategory->id)->exists()) {
            return back()->withErrors(['name' => 'A sub-category with this name/slug already exists.'])->withInput();
        }

        $subCategory->update([
            'category_id' => $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Sub-Category updated successfully.', 'Success');
        return redirect()->route('branch.sub-category.index');
    }

    public function destroy(string $id)
    {
        abort(403, 'Deleting sub-categories is not allowed from Branch panel.');
    }
}
