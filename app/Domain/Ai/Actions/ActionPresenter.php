<?php

namespace App\Domain\Ai\Actions;

use App\Domain\Ai\Guardrails\HitlPolicy;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Payment\Payment;
use App\Domain\Payment\TransactionStatus;

/** Thẻ đề xuất hiển thị trong khung chat (và trang quản trị). Trạng thái đơn, thanh toán luôn đọc lại từ CSDL. */
class ActionPresenter
{
    /** @return array<string, mixed> */
    public static function card(AiActionRequest $a, bool $admin = false): array
    {
        $order = $a->order_id ? Order::query()->find($a->order_id) : null;
        $card = [
            'type' => 'action',
            'id' => $a->id,
            'kind' => $a->type,
            'kind_label' => AiActionRequest::TYPE_LABELS[$a->type] ?? $a->type,
            'status' => $a->status,
            'status_label' => AiActionRequest::STATUS_LABELS[$a->status] ?? $a->status,
            'expires_at' => $a->expires_at?->toIso8601String(),
            'preview' => $a->preview,
            'review_reasons' => HitlPolicy::labels($a->guardrail_reasons ?? []),
            'message' => $a->result['message'] ?? ($a->status === AiActionRequest::REJECTED ? ($a->decision_note ?: 'Cửa hàng chưa nhận được đơn này. Bạn liên hệ cửa hàng hoặc nhờ trợ lý soạn đơn khác nhé.') : null),
            'order' => $order ? self::order($order) : null,
            'created_at' => $a->created_at?->toIso8601String(),
        ];
        if ($admin) {
            $card['customer'] = ['id' => $a->user?->id, 'name' => $a->user?->name, 'email' => $a->user?->email, 'phone' => $a->user?->phone ?? null];
            $card['payload'] = $a->payload;
            $card['decided_by'] = $a->decider?->name;
            $card['decided_at'] = $a->decided_at?->toIso8601String();
            $card['decision_note'] = $a->decision_note;
        }

        return $card;
    }

    /** @return array<string, mixed> */
    public static function order(Order $o): array
    {
        $out = [
            'code' => $o->order_code,
            'status' => $o->status->value,
            'status_label' => $o->status->label(),
            'payment_method' => $o->payment_method->value,
            'payment_method_label' => $o->payment_method->label(),
            'payment_status' => $o->payment_status->value,
            'payment_status_label' => $o->payment_status->label(),
            'total' => $o->total_amount,
            'url' => "/tai-khoan/don-hang/{$o->order_code}",
            'qr' => null,
        ];
        if ($o->payment_method === PaymentMethod::VietQr && $o->status === OrderStatus::PendingPayment && ! $o->paymentExpired()) {
            $p = Payment::query()->where('order_id', $o->id)->whereNull('invalidated_at')
                ->where('status', TransactionStatus::Pending->value)->latest('id')->first();
            if ($p) {
                $out['qr'] = [
                    'image_url' => $p->qr_payload, 'amount' => $o->total_amount, 'content' => $o->order_code,
                    'expires_at' => $o->payment_expires_at?->toIso8601String(), 'pay_url' => "/thanh-toan/{$o->order_code}",
                ];
            }
        }

        return $out;
    }
}
