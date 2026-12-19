<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sổ biến động kho: mỗi thay đổi on_hand/reserved ghi đúng một dòng (FR-14, NFR truy vết).
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('quantity');
            $table->unsignedInteger('on_hand_after');
            $table->unsignedInteger('reserved_after');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['variant_id', 'id']);
            // Chống ghi trùng cùng một nghiệp vụ cho cùng một chứng từ.
            $table->unique(['type', 'reference_type', 'reference_id', 'variant_id'], 'stock_movements_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
