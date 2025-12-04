<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreCouponRequest;
use App\Http\Requests\Auth\UpdateCouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Models\CouponUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CouponController extends Controller
{
    /**
     * List all coupons
     */
    public function index()
    {
        return CouponResource::collection(Coupon::latest()->paginate(10));
    }

    /**
     * Store coupon
     */
    public function store(StoreCouponRequest $request)
    {
        $coupon = Coupon::create($request->validated());
        return new CouponResource($coupon);
    }

    /**
     * Show coupon
     */
    public function show($id)
    {
        $coupon = Coupon::findOrFail($id);
        return new CouponResource($coupon);
    }

    /**
     * Update coupon
     */
    public function update(UpdateCouponRequest $request, $id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update($request->validated());
        return new CouponResource($coupon);
    }

    /**
     * Delete coupon
     */
    public function destroy($id)
    {
        $coupon = Coupon::find($id);

        if (!$coupon) {
            return response()->json([
                'status' => false,
                'message' => 'Coupon not found',
            ], 404);
        }
        $coupon->delete();
        return response()->json(['message' => 'Coupon deleted successfully']);
    }

    /**
     * Apply coupon during checkout
     */
    public function apply(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'cart_total' => 'required|numeric|min:0',
        ]);

        $user = $request->user();

        $coupon = Coupon::where('code', $request->code)->first();

        if (!$coupon) {
            return response()->json(['message' => 'Invalid coupon code'], 404);
        }

        if (!$coupon->is_active) {
            return response()->json(['message' => 'Coupon is not active'], 400);
        }

        if ($request->cart_total < $coupon->min_order_value) {
            return response()->json(['message' => 'Cart total is less than minimum required for this coupon'], 400);
        }

        $couponUser = CouponUser::firstOrCreate(
            ['user_id' => $user->id, 'coupon_id' => $coupon->id],
            ['times_used' => 0]
        );

        if ($couponUser->times_used >= $coupon->usage_limit_per_user) {
            return response()->json(['message' => 'Coupon usage limit reached'], 400);
        }

        // Calculate discount (preview only, do not increment times_used)
        $discount = $coupon->applyDiscount($request->cart_total);

        return response()->json([
            'message' => 'Coupon is valid',
            'discount' => round($discount, 2),
            'remaining_usage' => $coupon->usage_limit_per_user - $couponUser->times_used,
        ]);
    }



    /**
     * Remove coupon (during checkout)
     */
    public function removeCoupon(Request $request)
    {
        // Always use the logged-in user
        $user = $request->user();

        $couponCode = $request->input('code');

        // Find the coupon
        $coupon = Coupon::where('code', $couponCode)->first();
        if (!$coupon) {
            return response()->json(['message' => 'Coupon not found'], 404);
        }

        // Find the pivot entry for this user + coupon
        $couponUser = CouponUser::where('user_id', $user->id)
            ->where('coupon_id', $coupon->id)
            ->first();

        if (!$couponUser) {
            return response()->json(['message' => 'Coupon not applied yet'], 400);
        }

        // FULL DELETE (before order is placed)
        $couponUser->delete();

        return response()->json([
            'message' => 'Coupon removed successfully'
        ]);
    }

}
