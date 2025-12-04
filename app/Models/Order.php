<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'coupon_id',
        'shipping_address_id',
        'billing_address_id',

        'shipping_address_snapshot',
        'billing_address_snapshot',

        'order_number',
        'payment_method',
        'payment_status',
        'total_amount',
        'discount_amount',
        'final_amount',
        'status',
        'ordered_at',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'billing_address_snapshot'  => 'array',
        'ordered_at'                => 'datetime',
    ];

    protected static function booted()
    {
        static::deleting(function ($order) {
            // Delete all order items when the order is deleted
            $order->items()->delete();
        });
    }

    /** Generate Order Number */
    public static function generateOrderNumber(): string
    {
        return 'ORD-' . strtoupper(uniqid());
    }

    /** Relationships */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingAddress()
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    public function billingAddress()
    {
        return $this->belongsTo(Address::class, 'billing_address_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

}
