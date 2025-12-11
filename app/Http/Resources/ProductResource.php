<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        // Get primary image
    $primaryImage = $this->images->where('is_primary', true)->first();
     // Get gallery images (all non-primary images)
        $galleryImages = $this->images->where('is_primary', false)->map(function ($image) {
            return [
                'id' => $image->id,
                'product_id' => $image->product_id,
                'path' => $image->path,
                'url' => $image->url,
                'alt_text' => $image->alt_text,
            ];
        });
        return [
            'id' => $this->id,
            
            // parent category (if exists)
            'category' => $this->category?->parent?->name,

            // subcategory (current category name)
            'subcategory' => $this->category?->name,

            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'price_mrp' => $this->price_mrp,
            'price_sp' => $this->price_sp,
            'discount_type' => $this->discount_type,
            'tax_percentage'=> $this->tax_percentage,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'is_featured' => $this->is_featured,
            'stock'=> $this->stock,
            'stock_alert'=>$this->stock_alert,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

               // 🔥 Only primary image
        'image' => $primaryImage
            ? [
                'id' => $primaryImage->id,
                'product_id' => $primaryImage->product_id,
                'path' => $primaryImage->path,
                'url' => $primaryImage->url,
                'alt_text' => $primaryImage->alt_text,
            ]
            : null,
            // Gallery images
            'gallery' => $galleryImages->values(), // reset keys
        ];
    }
}
