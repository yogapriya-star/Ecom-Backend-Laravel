<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreOrderItemRequest;
use App\Http\Requests\Auth\UpdateOrderItemRequest;
use App\Http\Resources\OrderItemResource;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderItemController extends Controller
{
    /**
     * List all order items
     */
    public function index()
    {
        $items = OrderItem::with(['order', 'product', 'variant'])->get();
        return OrderItemResource::collection($items);
    }

    /**
     * Show specific order item
     */
    public function show($id)
    {
        $item = OrderItem::with(['order', 'product', 'variant'])->findOrFail($id);
        return new OrderItemResource($item);
    }

    /**
     * Store new order item under an existing order
     */
    public function store(StoreOrderItemRequest $request)
    {
        $data = $request->validated();

        $order = Order::findOrFail($data['order_id']);

        DB::beginTransaction();
        try {
            $item = $order->items()->create([
                'product_id'         => $data['product_id'],
                'product_variant_id' => $data['product_variant_id'] ?? null,
                'quantity'           => $data['quantity'],
                'unit_price'         => $data['unit_price'],
                'discount'           => $data['discount'] ?? 0,
                'total'              => $data['total'] ?? ($data['unit_price'] * $data['quantity']),
                'meta'               => $data['meta'] ?? null,
            ]);

            DB::commit();
            return new OrderItemResource($item->load(['order', 'product', 'variant']));

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Order item creation failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an existing order item
     */
    public function update(UpdateOrderItemRequest $request, $id)
    {
        $item = OrderItem::findOrFail($id);
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $item->update([
                'product_id'         => $data['product_id'] ?? $item->product_id,
                'product_variant_id' => $data['product_variant_id'] ?? $item->product_variant_id,
                'quantity'           => $data['quantity'] ?? $item->quantity,
                'unit_price'         => $data['unit_price'] ?? $item->unit_price,
                'discount'           => $data['discount'] ?? $item->discount,
                'total'              => $data['total'] ?? ($item->unit_price * $item->quantity - $item->discount),
                'meta'               => $data['meta'] ?? $item->meta,
            ]);

            DB::commit();
            return new OrderItemResource($item->load(['order', 'product', 'variant']));

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Order item update failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an order item
     */
    public function destroy($id)
    {
        $item = OrderItem::findOrFail($id);
        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Order item deleted successfully',
        ]);
    }
}
