<?php

namespace Database\Seeders;

use App\Domain\Catalog\CatalogLoader;
use Illuminate\Database\Seeder;

/** Nạp catalog từ database/data/catalog.json. Chạy lại không tạo trùng. */
class CatalogSeeder extends Seeder
{
    public function run(CatalogLoader $loader): void
    {
        $loader->load();
    }
}
