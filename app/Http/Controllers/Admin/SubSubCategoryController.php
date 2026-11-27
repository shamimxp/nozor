<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class SubSubCategoryController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'sub_sub_category';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('sub_sub_category', [
            'sub_sub_category.edit' => ['getStatus'],
            'sub_sub_category.list' => ['getSubCategoriesByCategory'],
        ]);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $subSubCategories = SubSubCategory::with(['category', 'subCategory'])->latest()->get();

            return DataTables::of($subSubCategories)
                ->addIndexColumn()
                ->addColumn('category', function ($row) {
                    return $row->category->name ?? 'N/A';
                })
                ->addColumn('sub_category', function ($row) {
                    return $row->subCategory->name ?? 'N/A';
                })
                ->addColumn('image', function ($row) {
                    $url = $row->image ? asset(config('imagepath.sub_sub_category') . $row->image) : asset('images/no-image.png');
                    return '<img src="' . $url . '" width="50" class="img-thumbnail" alt="">';
                })
                ->addColumn('status', function ($row) {
                    $status = $row->status == 1 ? 'checked' : '';
                    return perm_html('sub_sub_category.edit', '<div class="custom-control custom-switch custom-switch-primary">
                                <input type="checkbox" class="custom-control-input changeStatus" data-id="' . $row->id . '" id="status_' . $row->id . '" ' . $status . '>
                                <label class="custom-control-label" for="status_' . $row->id . '">
                                    <span class="switch-icon-left"><i data-feather="check"></i></span>
                                    <span class="switch-icon-right"><i data-feather="x"></i></span>
                                </label>
                            </div>');
                })
                ->addColumn('action', function ($row) {
                    $btn = perm_html('sub_sub_category.edit', '<a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-primary btn-sm editSubSubCategory"><i data-feather="edit"></i></a>');
                    $btn .= perm_html('sub_sub_category.delete', ' <a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-danger btn-sm deleteSubSubCategory"><i data-feather="trash"></i></a>');
                    return $btn;
                })
                ->rawColumns(['image', 'status', 'action'])
                ->make(true);
        }

        $categories = Category::where('status', 1)->get();
        return view('admin.sub_sub_category.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer|exists:categories,id,deleted_at,NULL',
            'sub_category_id' => [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('sub_categories', 'id')
                    ->where('category_id', $request->category_id)
                    ->whereNull('deleted_at'),
            ],
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $subSubCategory = new SubSubCategory();
        $subSubCategory->category_id = $request->category_id;
        $subSubCategory->sub_category_id = $request->sub_category_id;
        $subSubCategory->name = $request->name;
        $subSubCategory->slug = $this->uniqueSlug($request->name);
        $subSubCategory->status = 1;

        if ($request->hasFile('image')) {
            $filename = $subSubCategory->uploadOne($request->image, 300, 300, config('imagepath.sub_sub_category'));
            $subSubCategory->image = $filename;
        }

        $subSubCategory->save();

        return response()->json(['success' => 'Sub Sub Category saved successfully.']);
    }

    public function edit($id)
    {
        $subSubCategory = SubSubCategory::findOrFail($id);
        if ($subSubCategory->image) {
            $subSubCategory->image_url = asset(config('imagepath.sub_sub_category') . $subSubCategory->image);
        } else {
            $subSubCategory->image_url = asset('images/no-image.png');
        }

        return response()->json($subSubCategory);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'category_id' => 'required|integer|exists:categories,id,deleted_at,NULL',
            'sub_category_id' => [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('sub_categories', 'id')
                    ->where('category_id', $request->category_id)
                    ->whereNull('deleted_at'),
            ],
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $subSubCategory = SubSubCategory::findOrFail($id);
        $subSubCategory->category_id = $request->category_id;
        $subSubCategory->sub_category_id = $request->sub_category_id;
        $subSubCategory->name = $request->name;
        $subSubCategory->slug = $this->uniqueSlug($request->name, $id);

        if ($request->hasFile('image')) {
            if ($subSubCategory->image) {
                $subSubCategory->deleteOne(config('imagepath.sub_sub_category'), $subSubCategory->image);
            }
            $filename = $subSubCategory->uploadOne($request->image, 300, 300, config('imagepath.sub_sub_category'));
            $subSubCategory->image = $filename;
        }

        $subSubCategory->save();

        return response()->json(['success' => 'Sub Sub Category updated successfully.']);
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }

    public function getStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:sub_sub_categories,id',
            'status' => 'required|in:0,1',
        ]);
        $subSubCategory = SubSubCategory::findOrFail($request->id);
        $subSubCategory->status = (int) $request->status;
        $subSubCategory->save();

        return response()->json(['success' => 'Status changed successfully.']);
    }

    public function getSubCategoriesByCategory($category_id)
    {
        $subCategories = SubCategory::where('category_id', $category_id)
            ->where('status', 1)
            ->get(['id', 'name']);

        return response()->json($subCategories);
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'sub-sub-cat';
        $slug = $base;
        $i = 1;

        while (SubSubCategory::withTrashed()->where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
