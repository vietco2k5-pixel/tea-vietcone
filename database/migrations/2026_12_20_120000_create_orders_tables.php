<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_code', 20)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('status', 30)->index();
            $t->string('payment_method', 20);
            $t->string('payment_status', 30)->index();
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('shipping_fee');
            $t->unsignedBigInteger('total_amount');
            $t->foreignId('shipping_zone_id')->nullable()->constrained('shipping_zones')->nullOnDelete();
            $t->string('recipient_name', 100);
            $t->string('recipient_phone', 20);
            $t->string('shipping_address', 500);
            $t->string('province_code', 10);
            $t->string('note', 500)->nullable();
            $t->string('idempotency_key', 100)->nullable();
            $t->timestamp('payment_started_at')->nullable();
            $t->timestamp('payment_expires_at')->nullable()->index();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('delivery_completed_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 500)->nullable();
            $t->string('tracking_code', 50)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'idempotency_key']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('sku', 50);
            $t->string('product_name');
            $t->string('variant_label', 100);
            $t->unsignedBigInteger('unit_price');
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('line_total');
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
