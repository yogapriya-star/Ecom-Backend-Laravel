<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreOrderRequest;
use App\Http\Requests\Auth\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Address;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\CouponUser;
use App\Models\OrderStatusLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * List all orders for authenticated user
     */
    public function index()
    {
        $userId = auth()->id();

        $orders = Order::with(['items.product', 'items.variant', 'user', 'coupon'])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return OrderResource::collection($orders);
    }

    /**
     * Store a new order
     */
  /**
 * Store a new order
 */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();
        $user = $request->user();

        // Validate addresses
        $shippingAddress = Address::where('id', $validated['shipping_address_id'])
                            ->where('created_by', $user->id)
                            ->first();
        $billingAddress = Address::where('id', $validated['billing_address_id'])
                            ->where('created_by', $user->id)
                            ->first();

        if (!$shippingAddress || !$billingAddress) {
            return response()->json(['status'=>false,'message'=>'Invalid shipping or billing address'],422);
        }

        DB::beginTransaction();
        try {
            // Calculate total with product-level discount
            $total = 0;
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                $unitPrice = $product ? $product->getPrice($item['product_variant_id'] ?? null) : 0;
                $total += $unitPrice * $item['quantity'];
            }

            // Initialize coupon discount
            $appliedCoupon = null;
            $discount = 0;
            $finalAmount = $total;

            // Apply coupon if provided
            if (!empty($validated['coupon_id'])) {
                $appliedCoupon = Coupon::find($validated['coupon_id']);
                if (!$appliedCoupon) {
                    return response()->json(['status'=>false,'message'=>'Invalid coupon id'],422);
                }

                $canUse = $appliedCoupon->canBeUsedBy($user->id);
                if (!($canUse['status'] ?? false)) {
                    return response()->json(['status'=>false,'message'=>($canUse['message'] ?? 'Coupon cannot be used')],422);
                }

                $discount = $appliedCoupon->applyDiscount($total);
                $finalAmount = max($total - $discount, 0);
            }

            // Create the order
            $order = Order::create([
                'user_id' => $user->id,
                'coupon_id' => $appliedCoupon?->id,
                'shipping_address_id' => $shippingAddress->id,
                'billing_address_id'  => $billingAddress->id,
                'shipping_address_snapshot' => $shippingAddress->toArray(),
                'billing_address_snapshot'  => $billingAddress->toArray(),
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'pending',
                'total_amount'   => $total,
                'discount_amount'=> $discount,
                'final_amount'   => $finalAmount,
                'order_number'   => Order::generateOrderNumber(),
                'status'         => 'pending',
                'ordered_at'     => now(),
            ]);

            // Create order items
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                
                $unitPrice = $product ? $product->getPrice($item['product_variant_id'] ?? null) : 0;

                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'discount'   => $product->discount_percent ?? 0, // store product-level discount
                    'total'      => $unitPrice * $item['quantity'],
                    'meta'       => $product ? $product->only('name','sku') : [],
                ]);
            }

            // Update coupon usage
            if ($appliedCoupon) {
                $couponUser = CouponUser::firstOrCreate(
                    ['coupon_id'=>$appliedCoupon->id,'user_id'=>$user->id,'order_id'=>$order->id],
                    ['times_used'=>1]
                );
                if (!$couponUser->wasRecentlyCreated) {
                    $couponUser->times_used += 1;
                    $couponUser->save();
                }
            }

            // Log initial status
            $this->logStatusChange($order, null, $order->status, 'Order created', $user->id);

            // Clear cart
            if (function_exists('clearUserCart')) clearUserCart($user->id);

            DB::commit();
            return new OrderResource($order->load(['items.product','items.variant','user','coupon','statusLogs']));

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'=>false,
                'message'=>'Order creation failed',
                'error'=>$e->getMessage()
            ],500);
        }
    }



    /**
     * Update an existing order
     */
    public function update(UpdateOrderRequest $request, $id)
    {
        $data = $request->validated();
        $order = Order::with(['items', 'coupon'])->findOrFail($id);
        $userId = $order->user_id;

        if (isset($data['discount_amount'])) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot manually apply discount. Use coupon only.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $order->status;

            // ─── Update Addresses ─────────────────────────────
            if (!empty($data['shipping_address_id'])) {
                $shipping = Address::where('id', $data['shipping_address_id'])
                    ->where('created_by', $userId)
                    ->firstOrFail();
                $order->shipping_address_snapshot = $shipping->toArray();
                $order->shipping_address_id = $shipping->id;
            }

            if (!empty($data['billing_address_id'])) {
                $billing = Address::where('id', $data['billing_address_id'])
                    ->where('created_by', $userId)
                    ->firstOrFail();
                $order->billing_address_snapshot = $billing->toArray();
                $order->billing_address_id = $billing->id;
            }

            $order->status = $data['status'] ?? $order->status;
            $order->payment_status = $data['payment_status'] ?? $order->payment_status;

            // ─── Update Items ───────────────────────────────
            $total = 0;
            if (!empty($data['items'])) {
                $incomingIds = collect($data['items'])->pluck('id')->filter()->toArray();
                $order->items()->whereNotIn('id', $incomingIds)->delete();

                foreach ($data['items'] as $itemData) {
                    $product = Product::find($itemData['product_id']);
                    $unitPrice = $product ? $product->getPrice($itemData['product_variant_id'] ?? null) : 0;

                    $itemPayload = [
                        'product_id' => $itemData['product_id'],
                        'product_variant_id' => $itemData['product_variant_id'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $unitPrice,
                        'discount' => $product->discount_percent ?? 0,
                        'total' => $unitPrice * $itemData['quantity'],
                        'meta' => $product ? $product->only('name', 'sku') : [],
                    ];

                    $total += $itemPayload['total'];

                    if (!empty($itemData['id'])) {
                        $orderItem = $order->items()->where('id', $itemData['id'])->first();
                        if (!$orderItem) {
                            return response()->json([
                                'status' => false,
                                'message' => "Order item ID {$itemData['id']} does not belong to this order."
                            ], 422);
                        }
                        $orderItem->update($itemPayload);
                    } else {
                        $order->items()->create($itemPayload);
                    }
                }
            } else {
                $total = $order->items->sum('total');
            }

            // ─── Coupon Logic ────────────────────────────────
            $discount = 0;
            if (array_key_exists('coupon_id', $data)) {
                $newCoupon = $data['coupon_id'];

                // Remove old coupon
                CouponUser::where('user_id', $userId)
                    ->where('order_id', $order->id)
                    ->delete();
                $order->coupon_id = null;

                // Apply new coupon
                if ($newCoupon) {
                    $coupon = Coupon::find($newCoupon);
                    if (!$coupon) {
                        return response()->json(['status' => false, 'message' => 'Invalid coupon'], 422);
                    }

                    $canUse = $coupon->canBeUsedBy($userId);
                    if (!($canUse['status'] ?? false)) {
                        return response()->json(['status' => false, 'message' => $canUse['message']], 422);
                    }

                    $discount = $coupon->applyDiscount($total);

                    CouponUser::create([
                        'coupon_id' => $newCoupon,
                        'user_id' => $userId,
                        'order_id' => $order->id,
                        'times_used' => 1,
                    ]);

                    $order->coupon_id = $newCoupon;
                }
            } elseif ($order->coupon_id) {
                // Keep old coupon if not sending coupon_id
                $discount = $order->coupon->applyDiscount($total) ?? 0;
            }

            // ─── Final Amount ────────────────────────────────
            $order->total_amount = $total;
            $order->discount_amount = $discount;
            $order->final_amount = max($total - $discount, 0);
            $order->save();

             // Log status change
            $this->logStatusChange($order, $oldStatus, $order->status, $order->notes, auth()->id());

            DB::commit();
            return new OrderResource($order->load(['items.product','items.variant','coupon','user','statusLogs']));
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Order update failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    /**
     * Show order details
     */
    public function show($id)
    {
        $userId = auth()->id();
        $order = Order::with(['items.product','items.variant','user','coupon'])
            ->where('id',$id)
            ->where('user_id',$userId)
            ->first();
        if (!$order) {
            return response()->json(['status'=>false,'message'=>'Order not found or does not belong to you'],404);
        }
        return new OrderResource($order);
    }

    /**
     * Delete order
     */
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        DB::beginTransaction();
        try {
            CouponUser::where('order_id',$order->id)->delete();
            $order->delete();
            DB::commit();
            return response()->json(['status'=>true,'message'=>'Order deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status'=>false,'message'=>'Order delete failed','error'=>$e->getMessage()],500);
        }
    }

    private function logStatusChange($order, $from, $to, $note = null, $changedBy = null)
    {
        if ($from === $to) return; // skip if status did not change

        \App\Models\OrderStatusLog::create([
            'order_id' => $order->id,
            'changed_by' => $changedBy, // admin/user id or null (system)
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

}
