<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Actions\ActionPresenter;
use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Support\Money;

/** Đơn hàng của chính khách đang đăng nhập (chống IDOR: chỉ lọc theo user_id của phiên). */
class MyOrders implements Tool
{
    public function name(): string
    {
        return 'my_orders';
    }

    public function scope(): string
    {
        return 'read_db';
    }

    public function requiresLogin(): bool
    {
        return true;
    }

    public function description(): string
    {
        return 'Xem đơn hàng của khách: trạng thái, thanh toán, tổng tiền, mã vận đơn. Có mã đơn thì xem đúng đơn đó, không thì xem các đơn gần nhất.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'order_code' => ['type' => 'string', 'description' => 'Mã đơn nếu khách nêu'],
            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5],
        ]];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $q = Order::query()->where('user_id', $ctx->user->id)->with(['items', 'shipment'])->latest('id');
        $code = strtoupper(trim((string) ($args['order_code'] ?? '')));
        if ($code !== '') {
            $q->where('order_code', $code);
        }
        $orders = $q->limit(max(1, min(5, (int) ($args['limit'] ?? 3))))->get();
        if ($orders->isEmpty()) {
            return ToolResult::ok(['orders' => []], $code !== '' ? "Mình không thấy đơn {$code} trong tài khoản của bạn." : 'Bạn chưa có đơn hàng nào.');
        }

        $data = [];
        $cards = [];
        $lines = [];
        foreach ($orders as $o) {
            /** @var Order $o */
            $data[] = [
                'order_code' => $o->order_code, 'status' => $o->status->label(), 'payment_method' => $o->payment_method->label(),
                'payment_status' => $o->payment_status->label(), 'total' => $o->total_amount, 'total_text' => Money::vnd($o->total_amount),
                'placed_at' => $o->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
                'items' => $o->items->map(fn ($i) => "{$i->quantity} × {$i->product_name} ({$i->variant_label})")->all(),
                'tracking_code' => $o->shipment?->tracking_code,
                'can_request_cancel' => in_array($o->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification, OrderStatus::PendingConfirmation], true) && ! $o->hasPendingCancellation(),
            ];
            $cards[] = ['type' => 'order'] + ActionPresenter::order($o) + ['placed_at' => $o->created_at?->toIso8601String(), 'items_count' => $o->items->sum('quantity')];
            $lines[] = "• Đơn {$o->order_code}: {$o->status->label()}, {$o->payment_status->label()}, ".Money::vnd($o->total_amount);
        }

        return ToolResult::ok(['orders' => $data], implode("\n", $lines), $cards);
    }
}
