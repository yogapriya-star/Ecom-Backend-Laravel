<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'coupon_id',
        'order_number',
        'total_amount',
        'discount_amount',
        'final_amount',
        'status',
        'payment_method',
        'payment_status',
        'shipping_address_id',
        'billing_address_id',
        'shipping_address_snapshot',
        'billing_address_snapshot',
        'ordered_at',
        'paid_at',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'billing_address_snapshot'  => 'array',
        'ordered_at'                => 'datetime',
        'paid_at'                   => 'datetime',
        'dispatched_at'             => 'datetime',
        'delivered_at'              => 'datetime',
        'cancelled_at'              => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function coupon() { return $this->belongsTo(Coupon::class); }
    public function shippingAddress() { return $this->belongsTo(Address::class, 'shipping_address_id'); }
    public function billingAddress() { return $this->belongsTo(Address::class, 'billing_address_id'); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function statusLogs() { return $this->hasMany(OrderStatusLog::class); }

    public static function generateOrderNumber()
    {
        return 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
    }
}

