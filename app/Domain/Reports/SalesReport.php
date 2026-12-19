<?php

namespace App\Domain\Reports;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Thống kê theo khoảng ngày (FR thống kê, BPM-23). Doanh thu chỉ tính đơn hoàn thành theo ngày hoàn thành. */
class SalesReport
{
    /** @return array<string, mixed> */
    public function build(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();
        $completed = Order::query()->where('status', OrderStatus::Completed->value)->whereBetween('completed_at', [$start, $end]);

        $daily = (clone $completed)->get(['completed_at', 'total_amount'])
            ->groupBy(fn (Order $o) => $o->completed_at->format('Y-m-d'))->map(fn ($g) => (int) $g->sum('total_amount'));
        $byDay = [];
        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            $key = $d->format('Y-m-d');
            $byDay[] = ['date' => $key, 'revenue' => $daily[$key] ?? 0];
        }

        $byCategory = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'oi.variant_id')
            ->leftJoin('products as p', 'p.id', '=', 'pv.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('o.status', OrderStatus::Completed->value)->whereBetween('o.completed_at', [$start, $end])
            ->selectRaw("COALESCE(c.name, 'Khác') as category, SUM(oi.line_total) as revenue, SUM(oi.quantity) as quantity")
            ->groupBy('category')->orderByDesc('revenue')->get()
            ->map(fn ($r) => ['category' => $r->category, 'revenue' => (int) $r->revenue, 'quantity' => (int) $r->quantity])->all();

        $created = Order::query()->whereBetween('created_at', [$start, $end]);
        $byMethod = (clone $created)->selectRaw('payment_method, COUNT(*) as n, SUM(total_amount) as amount')->groupBy('payment_method')->get()
            ->map(fn ($r) => [
                'method' => $r->payment_method instanceof PaymentMethod ? $r->payment_method->value : (string) $r->payment_method,
                'label' => ($r->payment_method instanceof PaymentMethod ? $r->payment_method : PaymentMethod::from($r->payment_method))->label(),
                'orders' => (int) $r->n, 'amount' => (int) $r->amount,
            ])->sortByDesc('orders')->values()->all();
        $total = (clone $created)->count();
        $cancelled = (clone $created)->where('status', OrderStatus::Cancelled->value)->count();

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'total_revenue' => array_sum(array_column($byDay, 'revenue')),
            'completed_orders' => (clone $completed)->count(),
            'revenue_by_day' => $byDay,
            'revenue_by_category' => $byCategory,
            'orders_by_method' => $byMethod,
            'cancel_rate' => ['orders' => $total, 'cancelled' => $cancelled, 'rate' => $total ? round($cancelled / $total, 4) : 0],
            'advisor' => $this->advisor($start, $end),
        ];
    }

    /** Chỉ gồm hội thoại của khách đăng nhập (khách vãng lai không lưu). @return array<string, int|float> */
    private function advisor(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $replies = DB::table('chat_messages')->where('role', 'assistant')->whereBetween('created_at', [$start, $end]);
        $n = (clone $replies)->count();
        $llm = (clone $replies)->where('mode', 'llm')->count();

        return [
            'sessions' => DB::table('chat_sessions')->whereBetween('created_at', [$start, $end])->count(),
            'messages' => $n,
            'llm_share' => $n ? round($llm / $n, 4) : 0,
            'rules_share' => $n ? round(($n - $llm) / $n, 4) : 0,
            'avg_latency_ms' => (int) round((float) (clone $replies)->avg('latency_ms')),
            'guarded_count' => (clone $replies)->where('guarded', true)->count(),
        ];
    }
}
