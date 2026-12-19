<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('method', 20);
            $t->string('request_id', 64)->unique();
            $t->string('transaction_code', 64)->nullable();
            $t->unsignedBigInteger('expected_amount');
            $t->unsignedBigInteger('received_amount')->nullable();
            $t->string('status', 20)->index();
            $t->timestamp('provider_expires_at')->nullable();
            $t->timestamp('invalidated_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('pay_url')->nullable();
            $t->text('qr_payload')->nullable();
            $t->json('raw')->nullable();
            $t->timestamps();
            $t->unique(['method', 'transaction_code']);
        });

        Schema::create('payment_method_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_method', 20);
            $t->string('to_method', 20);
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('payment_reconciliations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 40);
            $t->string('status', 20)->default('pending')->index();
            $t->string('result', 40)->nullable();
            $t->unsignedBigInteger('verified_amount')->nullable();
            $t->string('reference_code', 64)->nullable();
            $t->string('note', 1000)->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('status', 20)->default('pending')->index();
            $t->string('reason', 500);
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->string('note', 1000)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_reconciliations');
        Schema::dropIfExists('payment_method_histories');
        Schema::dropIfExists('payments');
    }
};
