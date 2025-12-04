<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku',
        'price_mrp', 'price_sp', 'discount_percent',
        'description', 'short_description',
        'meta_title', 'meta_description',
        'is_featured', 'status'
    ];

    // Relations
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function filterOptions() 
    {
        return $this->belongsToMany(FilterOption::class, 'product_filter_values');
    }

      /**
     * Get the price of the product including variant additional price
     *
     * @param int|null $variantId
     * @return float
     */
    public function getPrice($variantId = null): float
    {
        // Base selling price
        $price = (float) $this->price_sp;

        // Apply product discount (%)
        if (!empty($this->discount_percent) && $this->discount_percent > 0) {
            $price -= ($price * ($this->discount_percent / 100));
        }

        // Add variant additional price if selected
        if ($variantId) {
            $variant = $this->variants()->find($variantId);
            if ($variant) {
                $price += (float) ($variant->additional_price ?? 0);
            }
        }

        return $price;
    }


}

