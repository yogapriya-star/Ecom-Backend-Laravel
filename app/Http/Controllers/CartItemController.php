<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\GuestAddToCartRequest;
use App\Http\Requests\Guest\GuestUpdateCartRequest;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use Illuminate\Http\Request;

class CartItemController extends Controller
{
    /**
     * Get CartItem for both guest + user
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        $cartKey = $request->cart_key;

        $items = CartItem::with(['product', 'variant'])
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId && $cartKey, fn($q) => $q->where('cart_key', $cartKey))
            ->get();

        return response()->json([
            'status' => true,
            'data'   => CartItemResource::collection($items),
        ]);
    }

    /**
     * Add product to CartItem (Guest + Auth)
     */
    public function store(GuestAddToCartRequest $request)
    {
        $userId = auth()->id();
        $data = $request->validated();

        // Guest cart_key
        $cartKey = $userId ? null : ($request->cart_key ?? bin2hex(random_bytes(16)));

        // Find existing item
        $existing = CartItem::where('product_id', $data['product_id'])
            ->where('product_variant_id', $data['product_variant_id'] ?? null)
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('cart_key', $cartKey))
            ->first();

        if ($existing) {
            $existing->update([
                'quantity' => $existing->quantity + $data['quantity'],
            ]);

            return response()->json([
                'status'   => true,
                'message'  => 'Cart updated.',
                'cart_key' => $cartKey,
                'data'     => new CartItemResource($existing),
            ]);
        }

        // Create new item
        $item = CartItem::create([
            'user_id'            => $userId,
            'cart_key'           => $cartKey,
            'product_id'         => $data['product_id'],
            'product_variant_id' => $data['product_variant_id'] ?? null,
            'quantity'           => $data['quantity'],
        ]);

        return response()->json([
            'status'   => true,
            'message'  => 'Added to cart.',
            'cart_key' => $cartKey,
            'data'     => new CartItemResource($item),
        ]);
    }

     /**
     * Update product from CartItem (Guest + Auth)
     */
    public function update(GuestUpdateCartRequest $request, $id)
    {
        $userId = auth()->id();
        $cartKey = $request->cart_key;

        $item = CartItem::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('cart_key', $cartKey))
            ->find($id);

        if (!$item) {
            return response()->json([
                'status'  => false,
                'message' => 'Cart item not found for this user/guest.',
            ], 404);
        }

        $item->update([
            'quantity' => $request->quantity,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Cart updated.',
            'data'    => new CartItemResource($item),
        ]);
    }

    /**
     * Remove from CartItem
     */
    public function destroy(Request $request, $id)
    {
        $userId = auth()->id();
        $cartKey = $request->cart_key;

        $item = CartItem::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('cart_key', $cartKey))
            ->find($id);

        if (!$item) {
            return response()->json([
                'status'  => false,
                'message' => 'Cart item not found for this user/guest.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Item removed.',
        ]);
    }

     /**
     * Clear CartItem (user + guest)
     */
    public function clearCart(Request $request, $key = null)
    {
        $userId = auth()->id();
        $cartKey = $key ?? $request->cart_key;
        $query = CartItem::query();

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartKey) {
            $query->where('cart_key', $cartKey);
        } else {
            return response()->json([
                'status'  => false,
                'message' => 'Cart key required for guest.',
            ], 400);
        }

        $query->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Cart cleared.',
        ]);
    }
}
