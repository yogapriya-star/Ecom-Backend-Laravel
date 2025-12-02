<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Http\Request;
use App\Http\Requests\Guest\GuestAddToWishlistRequest;
use App\Http\Resources\WishlistResource;

class WishlistController extends Controller
{
    /**
     * Get wishlist for both guest + user
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        $wishlistKey = $request->wishlist_key;

        $items = Wishlist::with(['product', 'variant'])
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId && $wishlistKey, fn($q) => $q->where('wishlist_key', $wishlistKey))
            ->get();

        return response()->json([
            'status' => true,
            'data'   => WishlistResource::collection($items),
        ]);
    }

    /**
     * Add product to wishlist (Guest + Auth)
     */
    public function store(GuestAddToWishlistRequest $request)
    {
        $userId = auth()->id();
        $data = $request->validated();

        // Generate key for guest if missing
        $wishlistKey = $userId ? null : ($request->wishlist_key ?? bin2hex(random_bytes(16)));

        // Check duplicates
        $existing = Wishlist::where('product_id', $data['product_id'])
            ->where('product_variant_id', $data['product_variant_id'] ?? null)
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('wishlist_key', $wishlistKey))
            ->first();

        if ($existing) {
            return response()->json([
                'status'      => true,
                'message'     => 'Already in wishlist.',
                'wishlist_key'=> $wishlistKey,
                'data'        => new WishlistResource($existing),
            ]);
        }

        // Create new wishlist item
        $item = Wishlist::create([
            'user_id'            => $userId,
            'wishlist_key'       => $wishlistKey,
            'product_id'         => $data['product_id'],
            'product_variant_id' => $data['product_variant_id'] ?? null,
        ]);

        return response()->json([
            'status'      => true,
            'message'     => 'Added to wishlist.',
            'wishlist_key'=> $wishlistKey,
            'data'        => new WishlistResource($item),
        ]);
    }

    /**
     * Remove from wishlist
     */
    public function destroy(Request $request, $id)
    {
        $userId = auth()->id();
        $wishlistKey = $request->wishlist_key;

        $item = Wishlist::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('wishlist_key', $wishlistKey))
            ->find($id);

        if (!$item) {
            return response()->json([
                'status'  => false,
                'message' => 'Wishlist item not found for this user/guest.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Item removed from wishlist.',
        ]);
    }

    /**
     * Clear wishlist (user + guest)
     */
   public function clear(Request $request, $key = null)
    {
        $userId = auth()->id();

        // Get guest wishlist key
        $wishlistKey = $key ?? $request->wishlist_key;

        if (!$userId && !$wishlistKey) {
            return response()->json([
                'status'  => false,
                'message' => 'Wishlist key required for guest.',
            ], 400);
        }

        // Query builder
        $query = Wishlist::query();

        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            $query->where('wishlist_key', $wishlistKey);
        }

        $deleted = $query->delete(); // <--- returns number of deleted rows

        if ($deleted == 0) {
            return response()->json([
                'status'  => false,
                'message' => 'No wishlist items found to clear.',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Wishlist cleared.',
        ]);
        
    }
}
