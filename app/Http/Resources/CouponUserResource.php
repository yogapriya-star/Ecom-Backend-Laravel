<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CouponUserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user' => $this->user,
            'coupon' => $this->coupon,
            'order_id' => $this->order_id,
            'used_at' => $this->used_at,
        ];
    }
}
