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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();                        // COUPON2025
            $table->string('type')->default('percentage');           // percentage | amount | free_shipping
            $table->decimal('value', 10, 2)->default(0);             // e.g., 10% or 100₹
            $table->decimal('max_discount', 10, 2)->nullable();      // optional cap
            $table->decimal('min_order_value', 10, 2)->nullable();   // only apply if above\
            $table->integer('usage_limit')->nullable();              // total global uses (null = unlimited)
            $table->integer('usage_limit_per_user')->nullable();     // per user limit
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
