<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Actions\ActionPresenter;
use App\Domain\Ai\Actions\AiActionRequest;
use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Order\CancelReason;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;

/** Soạn đề xuất gửi yêu cầu hủy đơn của chính khách; khách bấm xác nhận thì gửi yêu cầu, quản trị duyệt như thường lệ. */
class ProposeCancelOrder implements Tool
{
    public function name(): string
    {
        return 'propose_cancel_order';
    }

    public function scope(): string
    {
        return 'propose_write';
    }

    public function requiresLogin(): bool
    {
        return true;
    }

    public function description(): string
    {
        return 'Soạn đề xuất yêu cầu hủy một đơn của khách (khách bấm xác nhận mới gửi, cửa hàng duyệt). Chỉ đơn chờ thanh toán/chờ xác nhận mới hủy được. Hỏi lý do nếu khách chưa nói.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'order_code' => ['type' => 'string'],
            'reason_code' => ['type' => 'string', 'enum' => array_keys(CancelReason::ALL), 'description' => implode('; ', array_map(fn ($k, $v) => "{$k}={$v}", array_keys(CancelReason::ALL), CancelReason::ALL))],
            'reason_note' => ['type' => 'string', 'description' => 'Bắt buộc khi reason_code = khac'],
        ], 'required' => ['order_code', 'reason_code']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $code = strtoupper(trim((string) ($args['order_code'] ?? '')));
        $order = Order::query()->where('user_id', $ctx->user->id)->where('order_code', $code)->first();
        if (! $order) {
            return ToolResult::denied("Không thấy đơn {$code} trong tài khoản của khách.", 'not_found');
        }
        $reason = (string) ($args['reason_code'] ?? '');
        if (! isset(CancelReason::ALL[$reason])) {
            return ToolResult::denied('Hỏi khách lý do hủy.', 'invalid');
        }
        $note = trim((string) ($args['reason_note'] ?? ''));
        if ($reason === CancelReason::OTHER && mb_strlen($note) < 5) {
            return ToolResult::denied('Lý do "Khác" cần khách ghi rõ (ít nhất 5 ký tự).', 'invalid');
        }
        if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification, OrderStatus::PendingConfirmation], true)) {
            return ToolResult::ok(['cancellable' => false, 'status' => $order->status->label()], "Đơn {$code} đang ở trạng thái \"{$order->status->label()}\" nên không gửi yêu cầu hủy được. Bạn liên hệ cửa hàng nhé.");
        }
        if ($order->hasPendingCancellation()) {
            return ToolResult::ok(['cancellable' => false], "Đơn {$code} đã có yêu cầu hủy đang chờ cửa hàng xử lý.");
        }
        if ($order->payment_status === PaymentStatus::Paid) {
            // Cần số tài khoản nhận hoàn tiền: để khách nhập ở trang đơn, không đưa qua chat.
            return new ToolResult('use_order_page', ['cancellable' => true, 'needs_refund_account' => true],
                "Đơn {$code} đã thanh toán nên cần thông tin tài khoản nhận hoàn tiền. Bạn mở trang đơn để gửi yêu cầu hủy nhé.",
                [['type' => 'link', 'label' => "Mở đơn {$code}", 'url' => "/tai-khoan/don-hang/{$code}"]]);
        }

        AiActionRequest::query()->where('user_id', $ctx->user->id)->where('type', 'cancel_order')
            ->where('status', AiActionRequest::AWAITING_CONFIRMATION)->update(['status' => AiActionRequest::DISMISSED]);
        $action = AiActionRequest::query()->create([
            'user_id' => $ctx->user->id, 'chat_session_id' => $ctx->session?->id, 'type' => 'cancel_order',
            'status' => AiActionRequest::AWAITING_CONFIRMATION, 'order_id' => $order->id,
            'payload' => ['order_id' => $order->id, 'reason_code' => $reason, 'reason_note' => $note ?: null],
            'preview' => ['order_code' => $code, 'reason' => CancelReason::text($reason, $note), 'total' => $order->total_amount, 'order_status' => $order->status->label()],
            'guardrail_reasons' => [],
            'expires_at' => now()->addMinutes((int) config('ai.proposal_ttl_minutes', 30)),
        ]);

        return ToolResult::ok(
            ['action_id' => $action->id, 'status' => 'awaiting_customer_confirmation', 'order_code' => $code, 'instruction' => 'Yêu cầu CHƯA được gửi. Nói khách bấm "Gửi yêu cầu hủy" trên thẻ; cửa hàng sẽ duyệt.'],
            "Bạn bấm \"Gửi yêu cầu hủy\" trên thẻ để gửi yêu cầu hủy đơn {$code}. Cửa hàng sẽ duyệt yêu cầu này.",
            [ActionPresenter::card($action)],
        );
    }
}
