<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class SubSubCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:sub_sub_category.list')->only('index');
        $this->middleware('can:sub_sub_category.create')->only(['create', 'store']);
        $this->middleware('can:sub_sub_category.edit')->only(['edit', 'update']);
        $this->middleware('can:sub_sub_category.delete')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $canEdit = auth('branch')->user()->can('sub_sub_category.edit');
            $query = SubSubCategory::with('subCategory.category')->latest('id');
            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $s = trim((string) $request->input('search.value', ''));
                    if ($s !== '') {
                        $q->where('name', 'LIKE', "%{$s}%")
                          ->orWhereHas('subCategory', fn ($sq) => $sq->where('name', 'LIKE', "%{$s}%"));
                    }
                })
                ->addColumn('sub_category_name', fn ($ssc) => e($ssc->subCategory?->name ?? '-'))
                ->editColumn('name', fn ($ssc) => '<strong>' . e($ssc->name) . '</strong>')
                ->addColumn('status_badge', fn ($ssc) => $ssc->status ? '<span class="badge badge-light-success">Active</span>' : '<span class="badge badge-light-danger">Inactive</span>')
                ->addColumn('action', fn ($ssc) => $canEdit ? '<a href="' . route('branch.sub-sub-category.edit', $ssc->id) . '" class="btn btn-sm btn-outline-primary">Edit</a>' : '—')
                ->rawColumns(['name', 'status_badge', 'action'])
                ->make(true);
        }
        return view('branch.sub_sub_category.index');
    }

    public function create()
    {
        $subCategories = SubCategory::with('category')->where('status', 1)->orderBy('name')->get();
        return view('branch.sub_sub_category.create', compact('subCategories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sub_category_id' => 'required|integer|exists:sub_categories,id',
            'name' => 'required|string|max:120|unique:sub_sub_categories,name',
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (SubSubCategory::withTrashed()->where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A sub-sub-category with this name/slug already exists.'])->withInput();
        }

        SubSubCategory::create([
            'sub_category_id' => $validated['sub_category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Sub-Sub-Category created successfully.', 'Success');
        return redirect()->route('branch.sub-sub-category.index');
    }

    public function edit(string $id)
    {
        $subSubCategory = SubSubCategory::findOrFail($id);
        $subCategories = SubCategory::with('category')->where('status', 1)->orderBy('name')->get();
        return view('branch.sub_sub_category.edit', compact('subSubCategory', 'subCategories'));
    }

    public function update(Request $request, string $id)
    {
        $subSubCategory = SubSubCategory::findOrFail($id);
        $validated = $request->validate([
            'sub_category_id' => 'required|integer|exists:sub_categories,id',
            'name' => 'required|string|max:120|unique:sub_sub_categories,name,' . $subSubCategory->id,
            'status' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (SubSubCategory::withTrashed()->where('slug', $slug)->where('id', '!=', $subSubCategory->id)->exists()) {
            return back()->withErrors(['name' => 'A sub-sub-category with this name/slug already exists.'])->withInput();
        }

        $subSubCategory->update([
            'sub_category_id' => $validated['sub_category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'status' => $request->boolean('status', true) ? 1 : 0,
        ]);

        Toastr::success('Sub-Sub-Category updated successfully.', 'Success');
        return redirect()->route('branch.sub-sub-category.index');
    }

    public function destroy(string $id)
    {
        abort(403, 'Deleting sub-sub-categories is not allowed from Branch panel.');
    }
}
