<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tea_knowledge', function (Blueprint $t) {
            $t->id();
            $t->string('topic', 20)->index();
            $t->string('tea_type', 20)->nullable()->index();
            $t->string('title', 150);
            $t->text('content');
            $t->string('keywords', 255)->default('');
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tea_knowledge');
    }
};
