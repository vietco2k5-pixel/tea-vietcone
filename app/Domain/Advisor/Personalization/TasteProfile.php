<?php

namespace App\Domain\Advisor\Personalization;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Hồ sơ khẩu vị từ 90 ngày gần nhất: mỗi dòng hàng của đơn đã hoàn thành nặng 3, mỗi lượt xem nặng 1. */
class TasteProfile
{
    public const DAYS = 90;

    public const PURCHASE_WEIGHT = 3.0;

    public const VIEW_WEIGHT = 1.0;

    /** @return array{tea_types: array<string, float>, taste: ?string} */
    public static function for(User $u): array
    {
        $since = now()->subDays(self::DAYS);
        $purchases = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('product_variants as pv', 'pv.id', '=', 'oi.variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('o.user_id', $u->id)->where('o.status', 'completed')->where('o.completed_at', '>=', $since)
            ->get(['p.tea_type', 'p.taste']);
        $views = DB::table('product_views as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->where('v.user_id', $u->id)->where('v.viewed_at', '>=', $since)
            ->get(['p.tea_type', 'p.taste']);

        $types = [];
        $tastes = [];
        foreach ([[$purchases, self::PURCHASE_WEIGHT], [$views, self::VIEW_WEIGHT]] as [$rows, $w]) {
            foreach ($rows as $r) {
                $types[$r->tea_type] = ($types[$r->tea_type] ?? 0) + $w;
                if ($r->taste && $r->taste !== 'chua_xac_dinh') {
                    $tastes[$r->taste] = ($tastes[$r->taste] ?? 0) + $w;
                }
            }
        }
        arsort($types);
        arsort($tastes);

        return ['tea_types' => $types, 'taste' => array_key_first($tastes)];
    }
}
