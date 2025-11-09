<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $user = $request->user();
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        $product = Product::findOrFail($request->product_id);
        $quantity = $request->input('quantity', 1);

        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item) {
            // If product already exists in cart, increase quantity
            $item->update(['quantity' => $item->quantity + $quantity]);
        } else {
            // Otherwise, create new cart item
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $product->price,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart successfully.',
            'cart' => $cart->load('items.product')
        ]);
    }
}
