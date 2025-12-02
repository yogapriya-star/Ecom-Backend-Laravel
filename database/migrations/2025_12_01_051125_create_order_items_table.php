<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // product refs (ensure products/product_variants migrations exist)
            $table->foreignId('product_id')->constrained()->cascadeOnUpdate();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();

            $table->integer('quantity')->unsigned()->default(1);
            $table->decimal('unit_price', 12, 2)->default(0); // price at the time of order
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0); // (unit_price * qty) - discount
            $table->json('meta')->nullable(); // store snapshot data (title, sku, attributes) if desired
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
