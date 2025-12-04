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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // User placing order (nullable for guests)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Optional coupon
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();

            $table->string('order_number')->unique();

            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('final_amount', 12, 2)->default(0);
            $table->decimal('shipping_charge', 10, 2)->default(0);

            $table->enum('status', ['pending','processing','shipped','in_transit','delivered','cancelled','returned'])->default('pending');
            $table->enum('payment_status', ['pending','paid','failed','refunded'])->default('pending');
            $table->enum('payment_method', ['cod','upi','card','netbanking','wallet'])->nullable();

            // Foreign keys to addresses table
            $table->foreignId('shipping_address_id')->constrained('addresses')->cascadeOnDelete();
            $table->foreignId('billing_address_id')->constrained('addresses')->cascadeOnDelete();

            // Snapshots for historical record
            $table->json('shipping_address_snapshot')->nullable();
            $table->json('billing_address_snapshot')->nullable();

            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
