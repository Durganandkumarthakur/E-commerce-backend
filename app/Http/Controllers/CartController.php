<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    // Get all cart items for authenticated user
    public function index(Request $request)
    {
        $cartItems = Cart::with('product')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json($cartItems, 200);
    }

    // Add product to cart
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'integer|min:1',
        ]);

        $product = Product::find($request->product_id);

        if ($product->stock_quantity < ($request->quantity ?? 1)) {
            return response()->json(['message' => 'Insufficient stock.'], 422);
        }

        // If product already in cart, increment quantity
        $cartItem = Cart::where('user_id', $request->user()->id)
                        ->where('product_id', $request->product_id)
                        ->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + ($request->quantity ?? 1);

            if ($product->stock_quantity < $newQty) {
                return response()->json(['message' => 'Insufficient stock.'], 422);
            }

            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cartItem = Cart::create([
                'user_id'    => $request->user()->id,
                'product_id' => $request->product_id,
                'quantity'   => $request->quantity ?? 1,
            ]);
        }

        return response()->json($cartItem->load('product'), 201);
    }

    // Update cart item quantity
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cartItem = Cart::where('id', $id)
                        ->where('user_id', $request->user()->id)
                        ->first();

        if (!$cartItem) {
            return response()->json(['message' => 'Cart item not found.'], 404);
        }

        if ($cartItem->product->stock_quantity < $request->quantity) {
            return response()->json(['message' => 'Insufficient stock.'], 422);
        }

        $cartItem->update(['quantity' => $request->quantity]);

        return response()->json($cartItem->load('product'), 200);
    }

    // Remove single cart item
    public function destroy(Request $request, $id)
    {
        $cartItem = Cart::where('id', $id)
                        ->where('user_id', $request->user()->id)
                        ->first();

        if (!$cartItem) {
            return response()->json(['message' => 'Cart item not found.'], 404);
        }

        $cartItem->delete();

        return response()->json(['message' => 'Item removed from cart.'], 200);
    }

    // Clear entire cart for authenticated user
    public function clear(Request $request)
    {
        Cart::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Cart cleared.'], 200);
    }
}
