<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreOrderRequest;
use App\Http\Requests\Auth\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Address;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * List all orders (for admin/user)
     */
    public function index()
    {
        $orders = Order::with(['items.product', 'items.variant', 'user'])
            ->latestOrders()
            ->get();

        return OrderResource::collection($orders);
    }

    /**
     * Store a new order
     */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        // Fetch addresses
        $shippingAddress = Address::find($validated['shipping_address_id']);
        $billingAddress = Address::find($validated['billing_address_id']);

        if (!$shippingAddress || !$billingAddress) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid shipping or billing address',
            ], 422);
        }

        $order = Order::create([
            'user_id' => $validated['user_id'] ?? auth()->id(),
            'coupon_id' => $validated['coupon_id'] ?? null,
            'shipping_address_id' => $shippingAddress->id,
            'billing_address_id' => $billingAddress->id,
            'shipping_address_snapshot' => $shippingAddress->toArray(),
            'billing_address_snapshot' => $billingAddress->toArray(),
            'payment_method' => $validated['payment_method'],
            'payment_status' => 'pending',
            'total_amount' => $validated['total_amount'],
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'final_amount' => $validated['final_amount'],
            'order_number' => Order::generateOrderNumber(),
            'status' => 'pending',
            'ordered_at' => now(),
        ]);

        // Create order items
        foreach ($validated['items'] as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'product_variant_id' => $item['product_variant_id'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'discount' => $item['discount'] ?? 0,
                'total' => $item['total'],
                'meta' => Product::find($item['product_id'])->only('title', 'sku'),
            ]);
        }

        return new OrderResource($order);
    }


    /**
     * Show specific order
     */
    public function show($id)
    {
        $order = Order::with(['items.product','items.variant','user'])->findOrFail($id);
        return new OrderResource($order);
    }

    /**
     * Update an existing order (addresses, items, status, etc.)
     */
    public function update(UpdateOrderRequest $request, $id)
    {
        $order = Order::with('items')->findOrFail($id);
        $data = $request->validated();

        DB::beginTransaction();

        try {
            // Update shipping/billing address snapshot if provided
            if (isset($data['shipping_address_id'])) {
                $order->shipping_address = Address::findOrFail($data['shipping_address_id'])->toArray();
            }
            if (isset($data['billing_address_id'])) {
                $order->billing_address = Address::findOrFail($data['billing_address_id'])->toArray();
            }

            // Update order other fields
            $order->update($data);

            // Update order items if sent
            if (isset($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    $item = $order->items()->find($itemData['id'] ?? 0);
                    if ($item) {
                        $item->update($itemData);
                    } else {
                        // Optional: create new item
                        $order->items()->create([
                            'product_id'         => $itemData['product_id'],
                            'product_variant_id' => $itemData['product_variant_id'] ?? null,
                            'quantity'           => $itemData['quantity'],
                            'unit_price'         => $itemData['unit_price'],
                            'discount'           => $itemData['discount'] ?? 0,
                            'total'              => $itemData['total'] ?? ($itemData['unit_price'] * $itemData['quantity']),
                            'meta'               => $itemData['meta'] ?? null,
                        ]);
                    }
                }
            }

            DB::commit();
            return new OrderResource($order->load(['items.product','items.variant','user']));

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Order update failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an order
     */
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Order deleted successfully',
        ]);
    }
}
