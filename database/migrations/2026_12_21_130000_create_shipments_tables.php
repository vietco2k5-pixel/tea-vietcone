<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('carrier', 20);
            $t->string('tracking_code', 50)->unique();
            $t->string('status_code', 10)->nullable();
            $t->string('status_name', 150)->nullable();
            $t->unsignedInteger('fee')->nullable();
            $t->json('raw')->nullable();
            $t->timestamps();
        });

        Schema::create('shipment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('status_code', 10);
            $t->string('status_name', 150)->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamp('occurred_at');
            $t->char('payload_hash', 64)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
    }
};
