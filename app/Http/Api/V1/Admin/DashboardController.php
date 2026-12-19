<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Product;
use App\Domain\Contact\ContactMessage;
use App\Domain\Order\CancellationRequest;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Payment\Reconciliation;
use App\Domain\Payment\Refund;
use App\Domain\Returns\ReturnRequest;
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
            ...$this->orders(),
        ]]);
    }

    /** Số liệu đơn hàng: doanh thu chỉ tính đơn completed (theo ngày hoàn thành, giờ Việt Nam). @return array<string,mixed> */
    private function orders(): array
    {
        $completed = fn () => Order::query()->where('status', OrderStatus::Completed->value);
        $from14 = now()->startOfDay()->subDays(13);
        $daily = $completed()->where('completed_at', '>=', $from14)->get(['completed_at', 'total_amount'])
            ->groupBy(fn (Order $o) => $o->completed_at->format('Y-m-d'))->map(fn ($g) => (int) $g->sum('total_amount'));

        return [
            'revenue_30d' => (int) $completed()->where('completed_at', '>=', now()->subDays(30))->sum('total_amount'),
            'orders_30d' => Order::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'orders_by_status' => Order::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n),
            'revenue_14d' => collect(range(0, 13))->map(function (int $i) use ($from14, $daily) {
                $d = $from14->copy()->addDays($i)->format('Y-m-d');

                return ['date' => $d, 'revenue' => $daily[$d] ?? 0];
            })->all(),
            'top_products' => OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', OrderStatus::Completed->value)
                ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
                ->groupBy('order_items.product_name')->orderByDesc('quantity')->limit(5)->get()
                ->map(fn ($r) => ['product_name' => $r->product_name, 'quantity' => (int) $r->quantity, 'revenue' => (int) $r->revenue])->all(),
            'pending_actions' => [
                'confirm' => Order::query()->where('status', OrderStatus::PendingConfirmation->value)->count(),
                'cancel_requests' => CancellationRequest::query()->where('status', 'pending')->count(),
                'reconciliations' => Reconciliation::query()->where('status', 'pending')->count(),
                'refunds' => Refund::query()->whereIn('status', ['pending', 'processing'])->count(),
                'returns' => ReturnRequest::query()->whereIn('status', ['pending', 'approved'])->count(),
            ],
        ];
    }
}
