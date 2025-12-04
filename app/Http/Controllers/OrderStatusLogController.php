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
