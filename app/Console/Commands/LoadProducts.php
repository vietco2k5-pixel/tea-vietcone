<?php

namespace App\Console\Commands;

use App\Domain\Catalog\CatalogLoader;
use Illuminate\Console\Command;

class LoadProducts extends Command
{
    protected $signature = 'shop:load-products';

    protected $description = 'Nạp sản phẩm từ database/data/catalog.json. Bỏ qua mã đã có, không ghi đè sản phẩm đã sửa.';

    public function handle(CatalogLoader $loader): int
    {
        $r = $loader->load();
        $this->info('Thêm mới: '.count($r['created']).'. Làm mới sản phẩm mẫu cũ: '.count($r['restored']).'. Bỏ qua: '.count($r['skipped']).'.');
        if ($r['skipped']) {
            $this->line('Mã đã có, giữ nguyên: '.implode(', ', $r['skipped']));
        }

        return self::SUCCESS;
    }
}
