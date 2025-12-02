<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreOrderStatusLogRequest;
use App\Http\Resources\OrderStatusLogResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Http\Request;

class OrderStatusLogController extends Controller
{
    /**
     * List all status logs for a specific order
     */
    public function index($orderId)
    {
        $order = Order::findOrFail($orderId);
        $logs = $order->statusLogs()->latest()->get();

        return OrderStatusLogResource::collection($logs)->additional([
            'status' => true
        ]);
    }

    /**
     * Store a new status log
     */
    public function store(StoreOrderStatusLogRequest $request, $orderId)
    {
        $order = Order::findOrFail($orderId);

        $log = $order->statusLogs()->create([
            'changed_by' => auth()->id(),
            'from_status'=> $order->status,
            'to_status'  => $request->to_status,
            'note'       => $request->note,
        ]);

        // Update the order's current status
        $order->update(['status' => $request->to_status]);

        return new OrderStatusLogResource($log);
    }

    /**
     * Show a specific log
     */
    public function show($orderId, $logId)
    {
        $log = OrderStatusLog::where('order_id', $orderId)->findOrFail($logId);
        return new OrderStatusLogResource($log);
    }

    /**
     * Delete a log
     */
    public function destroy($orderId, $logId)
    {
        $log = OrderStatusLog::where('order_id', $orderId)->findOrFail($logId);
        $log->delete();

        return response()->json([
            'status' => true,
            'message' => 'Order status log deleted successfully.'
        ]);
    }
}
