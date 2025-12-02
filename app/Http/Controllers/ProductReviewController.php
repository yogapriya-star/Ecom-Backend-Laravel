<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreProductReviewRequest;
use App\Http\Requests\Auth\UpdateProductReviewRequest;
use App\Models\ProductReview;

class ProductReviewController extends Controller
{
    public function index()
    {
        return response()->json(ProductReview::with('user', 'product')->get());
    }

    public function show($id)
    {
        return response()->json(ProductReview::with('user', 'product')->findOrFail($id));
    }

    public function store(StoreProductReviewRequest $request)
    {
        $review = ProductReview::create($request->validated());
        return response()->json($review, 201);
    }

    public function update(UpdateProductReviewRequest $request, $id)
    {
        $review = ProductReview::findOrFail($id);
        $review->update($request->validated());
        return response()->json($review);
    }

    public function destroy($id)
    {
        $review = ProductReview::findOrFail($id);
        $review->delete();
        return response()->json(['message' => 'Review deleted successfully.']);
    }
}
