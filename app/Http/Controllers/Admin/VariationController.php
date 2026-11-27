<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\Variation;
use App\Models\VariationValue;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class VariationController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'variation';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('variation', [
            'variation.edit' => ['getStatus'],
        ]);
    }


    public function index(Request $request)
    {
        if ($request->ajax()) {
            $variations = Variation::with('variationValues')->latest()->get();
            return DataTables::of($variations)
                ->addColumn('values', function ($row) {
                    return e($row->variationValues->pluck('value')->implode(', '));
                })
                ->addColumn('action', function ($row) {
                    $btn = perm_html('variation.edit', '<a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-primary btn-sm editVariation"><i data-feather="edit"></i></a>');
                    $btn .= perm_html('variation.delete', ' <a href="javascript:void(0)" data-id="' . $row->id . '" class="btn btn-danger btn-sm deleteVariation"><i data-feather="trash"></i></a>');
                    return $btn;
                })
                ->rawColumns(['values', 'action'])
                ->make(true);
        }
        return view('admin.variation.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:variations,name',
            'values' => 'required|array',
            'values.*' => 'required|string',
        ]);

        $variation = Variation::create([
            'name' => $request->name,
        ]);

        foreach ($request->values as $value) {
            VariationValue::create([
                'variation_id' => $variation->id,
                'value' => $value
            ]);
        }

        return response()->json(['success' => 'Variation saved successfully.']);
    }

    public function edit($id)
    {
        $variation = Variation::with('variationValues')->findOrFail($id);
        return response()->json($variation);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|unique:variations,name,' . $id,
            'values' => 'required|array|min:1',
            'values.*' => 'required|string',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {
            $variation = Variation::with('variationValues')->findOrFail($id);
            $variation->update([
                'name' => $request->name,
            ]);

            $incoming = array_values(array_unique(array_map('trim', $request->values)));
            $existingByValue = $variation->variationValues->keyBy(fn($v) => trim($v->value));

            // Keep existing VariationValue IDs intact so product_variation FKs never break
            foreach ($existingByValue as $valStr => $valModel) {
                if (!in_array($valStr, $incoming, true)) {
                    $inUse = \App\Models\ProductVariation::where('variation_value_id', $valModel->id)->exists();
                    if (!$inUse) {
                        $valModel->delete();
                    }
                }
            }

            foreach ($incoming as $value) {
                if ($value !== '' && !$existingByValue->has($value)) {
                    VariationValue::create([
                        'variation_id' => $variation->id,
                        'value' => $value,
                    ]);
                }
            }
        });

        return response()->json(['success' => 'Variation updated successfully.']);
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }
}
