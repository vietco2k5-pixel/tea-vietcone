<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\TeaType;
use App\Domain\TeaGuide\TeaKnowledge;
use App\Support\VietnameseText;
use Illuminate\Database\Seeder;

/**
 * Kiến thức pha và bảo quản lấy đúng nội dung hướng dẫn đã có trong catalog (sản phẩm đầu tiên của mỗi loại chè),
 * không thêm kiến thức không có nguồn. Admin sửa, thêm, tắt trong trang quản trị.
 */
class TeaKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $products = json_decode(file_get_contents(database_path('data/catalog.json')), true)['products'];
        $done = [];
        foreach ($products as $p) {
            $type = $p['tea_type'];
            if (isset($done[$type])) {
                continue;
            }
            $done[$type] = true;
            $label = TeaType::from($type)->label();
            foreach (['brewing' => ['Cách pha '.mb_strtolower($label), $p['brewing_guide'] ?? null, 'pha ham nuoc'],
                'storage' => ['Bảo quản '.mb_strtolower($label), $p['storage_guide'] ?? null, 'bao quan cat giu']] as $topic => [$title, $content, $words]) {
                if (! $content) {
                    continue;
                }
                TeaKnowledge::query()->firstOrCreate(['topic' => $topic, 'tea_type' => $type], [
                    'title' => $title, 'content' => $content, 'keywords' => trim(VietnameseText::ascii($label).' '.$words), 'is_active' => true,
                ]);
            }
        }
    }
}
