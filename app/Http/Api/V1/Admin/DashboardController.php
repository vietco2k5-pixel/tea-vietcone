<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Product;
use App\Domain\Contact\ContactMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Tổng quan quản trị. Đợt 1: catalog, tồn kho, khách hàng; đợt 2 bổ sung đơn hàng và doanh thu. */
class DashboardController
{
    public function __invoke(): JsonResponse
    {
        $lowStock = DB::table('product_variants as pv')
            ->leftJoin('stock_levels as sl', 'sl.variant_id', '=', 'pv.id')
            ->where('pv.status', 'active')
            ->whereRaw('COALESCE(sl.on_hand - sl.reserved, 0) <= COALESCE(sl.low_stock_threshold, 10)')
            ->count();

        return response()->json(['data' => [
            'products_active' => Product::where('status', ProductStatus::Active->value)->count(),
            'variants_low_stock' => $lowStock,
            'customers_total' => User::where('role', 'customer')->count(),
            'customers_new_7d' => User::where('role', 'customer')->where('created_at', '>=', now()->subDays(7))->count(),
            'contact_messages_new' => ContactMessage::where('status', 'new')->count(),
        ]]);
    }
}
