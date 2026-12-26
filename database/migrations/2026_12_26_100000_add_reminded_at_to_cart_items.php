<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $t) {
            // Lúc gửi email nhắc giỏ bỏ quên; null = chưa nhắc.
            $t->timestamp('reminded_at')->nullable();
            $t->index(['reminded_at', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $t) {
            $t->dropIndex(['reminded_at', 'updated_at']);
            $t->dropColumn('reminded_at');
        });
    }
};
