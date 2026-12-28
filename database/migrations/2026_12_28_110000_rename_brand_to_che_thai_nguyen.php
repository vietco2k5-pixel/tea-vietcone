<?php

use App\Domain\Catalog\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Đổi tên cửa hàng "Chè Việt Tân Cương" thành "Chè Thái Nguyên" trong nội dung đã lưu: danh mục, sản phẩm, kiến thức chè.
 * Không đụng tới địa chỉ khách hàng, đơn hàng cũ và phần truy xuất nguồn gốc (Tân Cương ở đó là địa danh thật). Đường dẫn sản phẩm giữ nguyên.
 */
return new class extends Migration
{
    public function up(): void
    {
        Product::query()->where('origin', 'Tân Cương, Thái Nguyên')->update(['origin' => 'Thái Nguyên, Việt Nam']);
        foreach (Product::query()->orderBy('id')->get() as $p) {
            foreach (['name', 'short_description', 'description', 'brewing_guide', 'storage_guide'] as $c) {
                $p->$c = $this->rename($p->$c);
            }
            $p->save(); // qua model để cập nhật cả name_search
        }
        $this->table('categories', ['name', 'description']);
        $this->table('tea_knowledge', ['title', 'content', 'keywords']);
        // Trợ lý AI dựng lại kho kiến thức ở câu hỏi kế tiếp.
        DB::table('settings')->where('key', 'ai.kb_synced_at')->delete();
    }

    public function down(): void
    {
        // Không khôi phục được tên cũ từ tên mới.
    }

    /** @param list<string> $columns */
    private function table(string $table, array $columns): void
    {
        foreach (DB::table($table)->get(['id', ...$columns]) as $row) {
            $new = array_filter(array_map(fn ($c) => $this->rename($row->$c), array_combine($columns, $columns)), fn ($v, $c) => $v !== $row->$c, ARRAY_FILTER_USE_BOTH);
            if ($new) {
                DB::table($table)->where('id', $row->id)->update($new);
            }
        }
    }

    private function rename(?string $s): ?string
    {
        if ($s === null) {
            return null;
        }
        $s = str_replace(['Chè Việt Tân Cương', 'Chè Tân Cương Thái Nguyên'], 'Chè Thái Nguyên', $s);
        $s = preg_replace('/(?<!Phường )(?<!Xã )(?<!phường )(?<!xã )Tân Cương(, Thái Nguyên)?/u', 'Thái Nguyên', $s);

        return preg_replace('/Chè Việt(?! Nam)/u', 'Chè Thái Nguyên', (string) $s);
    }
};
