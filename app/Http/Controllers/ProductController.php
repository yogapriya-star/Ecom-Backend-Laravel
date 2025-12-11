<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use App\Http\Requests\Auth\StoreProductRequest;
use App\Http\Requests\Auth\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Get all products
    */
    public function index()
    {
        $products = Product::with(['category.parent', 'images'])->paginate(20);
        return ProductResource::collection($products);
    }

    /**
     * Get product by id
    */
    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }

        return new ProductResource($product);
    }

    /**
     * Create Product
    */
    public function store(StoreProductRequest $request)
    {
        try {

            $validated = $request->validated();

            // generate slug
            $validated['slug'] = Str::slug($validated['name']);

            /** Create Product */
            $product = Product::create($validated);

            /** Upload Primary Image */
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('products', 'public');

                ProductImage::create([
                    'product_id' => $product->id,
                    'path'       => $path,
                    'alt_text'   => $product->name,
                    'position'   => 1,
                    'is_primary' => 1
                ]);
            }

            /** Upload Gallery Images */
            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $index => $file) {
                    $galleryPath = $file->store('products/gallery', 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'path'       => $galleryPath,
                        'alt_text'   => $product->name,
                        'position'   => $index + 2,
                        'is_primary' => 0
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Product created successfully',
                'data'    => $product->load('images')
            ], 201);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error occurred while saving product',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update product
    */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $product->update($data);

        return new ProductResource($product);
    }

    /**
     * Delete product
    */
    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }
        $product->delete();
        return response()->json(['message' => 'Product deleted successfully']);
    }

    /** 
     * Update the product status
     */
    public function updateStatus($id, Request $request)
    {
        $product = Product::findOrFail($id);
        $product->status = $request->status;
        $product->save();

        return response()->json(['success' => true, 'message' => 'Status updated']);
    }

}
