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
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();

            // nullable user_id to support guest carts
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cart_key', 64)->nullable(); // unique key for guest carts

            // product references
            $table->foreignId('product_id')->constrained()->cascadeOnUpdate();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();

            $table->integer('quantity')->unsigned()->default(1);
            $table->decimal('unit_price', 12, 2)->default(0); // snapshot price
            $table->json('meta')->nullable(); // snapshot of product title/sku/attributes
            $table->timestamps();

            // unique constraints
            $table->unique(['user_id', 'product_variant_id'], 'cart_user_variant_unique');
            $table->unique(['cart_key', 'product_variant_id'], 'cart_key_variant_unique');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
