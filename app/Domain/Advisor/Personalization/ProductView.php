<?php

namespace App\Domain\Advisor\Personalization;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Lượt xem sản phẩm của khách đăng nhập, dùng cho cá nhân hóa. */
class ProductView extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'product_id', 'viewed_at'];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }

    /** Ghi tối đa một lượt mỗi người mỗi sản phẩm mỗi giờ. */
    public static function record(User $u, int $productId): void
    {
        $recent = static::query()->where('user_id', $u->id)->where('product_id', $productId)
            ->where('viewed_at', '>', now()->subHour())->exists();
        if (! $recent) {
            static::query()->create(['user_id' => $u->id, 'product_id' => $productId, 'viewed_at' => now()]);
        }
    }
}
