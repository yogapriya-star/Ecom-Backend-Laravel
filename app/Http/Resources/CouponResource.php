<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'           => $this->id,
            'code'         => $this->code,
            'type'         => $this->type,
            'value'        => $this->value,
            'max_discount' => $this->max_discount,
            'min_purchase' => $this->min_purchase,
            'starts_at'    => $this->starts_at,
            'expires_at'   => $this->expires_at,
        ];
    }
}
