<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\Deletion\SoftDeleteService;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'product_review';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('product_review', [
            'product_review.edit' => ['updateStatus', 'reply'],
        ]);
    }

    public function index()
    {
        $reviews = ProductReview::with('product')->latest()->get();
        return view('admin.product_review.index', compact('reviews'));
    }

    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:product_reviews,id',
            'status' => 'required|in:0,1',
        ]);

        $review = ProductReview::findOrFail($validated['id']);
        $review->status = (int) $validated['status'];
        $review->save();

        return response()->json(['message' => 'Status updated successfully.']);
    }

    public function reply(Request $request, $id)
    {
        $request->validate(['reply' => 'nullable|string']);
        $review = ProductReview::findOrFail($id);
        $review->reply = $request->reply;
        $review->save();

        return redirect()->back()->with('success', 'Reply updated successfully.');
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }
}
