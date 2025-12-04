<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'type',              // 'fixed' or 'percentage'
        'value',             // discount value
        'min_order_value',   // minimum cart total
        'max_discount',      // for percentage type
        'starts_at',
        'expires_at',
        'usage_limit',
        'usage_limit_per_user',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    // Relation to users via pivot table
    public function users()
    {
        return $this->belongsToMany(User::class, 'coupon_user')
            ->withPivot('order_id', 'times_used')
            ->withTimestamps();
    }

    /**
     * Check if this coupon can be used by a specific user.
     */
    public function canBeUsedBy($userId)
    {
        // Check if coupon is active
        if (!$this->is_active) {
            return ['status' => false, 'message' => 'Coupon is not active'];
        }

        // Check overall usage limit
        if ($this->usage_limit !== null) {
            $totalUsed = \DB::table('coupon_user')
                ->where('coupon_id', $this->id)
                ->sum('times_used');

            if ($totalUsed >= $this->usage_limit) {
                return ['status' => false, 'message' => 'Coupon usage limit reached'];
            }
        }

        // Check per-user usage limit
        if ($this->usage_limit_per_user !== null) {
            $userUsed = \DB::table('coupon_user')
                ->where('coupon_id', $this->id)
                ->where('user_id', $userId)
                ->sum('times_used');

            if ($userUsed >= $this->usage_limit_per_user) {
                return ['status' => false, 'message' => 'You have already used this coupon'];
            }
        }

        return ['status' => true];
    }

    /**
     * Calculate discount for a given subtotal.
     */
    public function applyDiscount($subtotal)
    {
        if ($subtotal < $this->min_order_value) {
            return 0;
        }

        if ($this->type === 'fixed') {
            return min($this->value, $subtotal);
        }

        if ($this->type === 'percentage') {
            $discount = ($subtotal * $this->value) / 100;
            return $this->max_discount ? min($discount, $this->max_discount) : $discount;
        }

        return 0;
    }
}

