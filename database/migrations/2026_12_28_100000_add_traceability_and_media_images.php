<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Truy xuất nguồn gốc theo từng sản phẩm; các mục và trường ở resources/data/traceability.json.
        if (! Schema::hasColumn('products', 'traceability')) {
            Schema::table('products', fn (Blueprint $t) => $t->text('traceability')->nullable()->after('storage_guide'));
        }

        // Kho ảnh tải lên. disk "database": nội dung nằm ở cột data, vì ổ đĩa của container trên Vercel là tạm thời.
        if (! Schema::hasTable('media_images')) {
            Schema::create('media_images', function (Blueprint $t) {
                $t->id();
                $t->string('disk', 20);
                $t->string('path', 191)->unique();
                $t->string('name', 191);
                $t->string('mime', 40);
                $t->unsignedInteger('size');
                $t->rawColumn('data', 'mediumblob')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_images');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('traceability'));
    }
};
