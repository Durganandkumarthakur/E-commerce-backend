<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function index()
    {
        $products = cache()->remember('products_all', 60, fn() => Product::all());
        return response()->json($products, 200);
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        return response()->json($product, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                => 'required|string|max:255',
            'description'         => 'nullable|string',
            'original_price'      => 'required|numeric|min:0',
            'discounted_price'    => 'required|numeric|min:0|lt:original_price',
            'discount_percentage' => 'nullable|integer|min:0|max:100',
            'image_url'           => 'nullable|string',
            'category'            => 'nullable|string|max:255',
            'stock_quantity'      => 'integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $product = Product::create($validator->validated());
        cache()->forget('products_all');
        return response()->json($product, 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'                => 'sometimes|required|string|max:255',
            'description'         => 'nullable|string',
            'original_price'      => 'sometimes|required|numeric|min:0',
            'discounted_price'    => 'sometimes|required|numeric|min:0|lt:original_price',
            'discount_percentage' => 'nullable|integer|min:0|max:100',
            'image_url'           => 'nullable|string',
            'category'            => 'nullable|string|max:255',
            'stock_quantity'      => 'integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $product->update($validator->validated());
        cache()->forget('products_all');
        return response()->json($product, 200);
    }

    public function destroy(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $product->delete();
        cache()->forget('products_all');
        return response()->json(['message' => 'Product deleted successfully.'], 200);
    }

    public function updateStock(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'stock_quantity' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $product->update(['stock_quantity' => $validator->validated()['stock_quantity']]);

        return response()->json($product, 200);
    }
}
