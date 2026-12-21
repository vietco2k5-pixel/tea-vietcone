<?php

namespace App\Domain\Ai\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Order\CancellationService;
use App\Domain\Order\CancelReason;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Domain\Order\PlaceOrder;
use App\Domain\Order\PriceChanged;
use App\Domain\Payment\PaymentNotAllowed;
use App\Domain\Payment\PaymentService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hai cổng duy nhất để đề xuất của AI thành dữ liệu thật:
 * 1. confirm(): khách bấm xác nhận trên thẻ. Đơn không dính cờ HITL thì tạo ngay; có cờ thì chuyển hàng đợi duyệt.
 * 2. adminDecide(): quản trị viên duyệt hoặc từ chối đơn trong hàng đợi.
 * Tạo đơn dùng PlaceOrder (giữ kho trong transaction, Idempotency-Key "ai-action-{id}" chống tạo trùng).
 */
class ActionGate
{
    public function __construct(
        private readonly PlaceOrder $placeOrder,
        private readonly PaymentService $payments,
        private readonly CancellationService $cancellations,
    ) {}

    /** Đề xuất của chính khách; của người khác coi như không tồn tại. */
    public function own(User $u, int $id): AiActionRequest
    {
        return $this->refresh(AiActionRequest::query()->where('user_id', $u->id)->findOrFail($id));
    }

    /** Đánh dấu hết hạn khi quá hạn mà khách chưa xác nhận (xử lý lười). */
    public function refresh(AiActionRequest $a): AiActionRequest
    {
        if ($a->status === AiActionRequest::AWAITING_CONFIRMATION && $a->expires_at && $a->expires_at->isPast()) {
            $a->update(['status' => AiActionRequest::EXPIRED]);
        }

        return $a;
    }

    public function confirm(AiActionRequest $a, User $u): AiActionRequest
    {
        $a = DB::transaction(function () use ($a, $u) {
            /** @var AiActionRequest $row */
            $row = AiActionRequest::query()->lockForUpdate()->where('user_id', $u->id)->findOrFail($a->id);
            $this->refresh($row);
            if ($row->status !== AiActionRequest::AWAITING_CONFIRMATION) {
                return $row;
            }
            if ($row->guardrail_reasons) {
                $row->update(['status' => AiActionRequest::AWAITING_ADMIN]);

                return $row;
            }
            $row->update(['status' => 'executing']);

            return $row;
        });

        return $a->status === 'executing' ? $this->execute($a, $u) : $a;
    }

    public function dismiss(AiActionRequest $a): AiActionRequest
    {
        if ($a->status === AiActionRequest::AWAITING_CONFIRMATION) {
            $a->update(['status' => AiActionRequest::DISMISSED]);
        }

        return $a;
    }

    public function adminDecide(AiActionRequest $a, User $admin, bool $approve, ?string $note = null): AiActionRequest
    {
        $a = DB::transaction(function () use ($a, $admin, $approve, $note) {
            /** @var AiActionRequest $row */
            $row = AiActionRequest::query()->lockForUpdate()->findOrFail($a->id);
            if ($row->status !== AiActionRequest::AWAITING_ADMIN) {
                throw ValidationException::withMessages(['status' => 'Đề xuất này không còn chờ duyệt.']);
            }
            $row->update([
                'status' => $approve ? 'executing' : AiActionRequest::REJECTED,
                'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note,
            ]);
            Audit::record($approve ? 'ai.action.approve' : 'ai.action.reject', $row, ['note' => $note]);

            return $row;
        });

        return $approve ? $this->execute($a, $a->user) : $a;
    }

    private function execute(AiActionRequest $a, User $u): AiActionRequest
    {
        try {
            $result = match ($a->type) {
                'place_order' => $this->placeOrder($a, $u),
                'cancel_order' => $this->cancelOrder($a, $u),
            };
            $a->update(['status' => AiActionRequest::EXECUTED] + $result);
        } catch (PriceChanged) {
            $a->update(['status' => AiActionRequest::FAILED, 'result' => ['message' => 'Giá hoặc phí giao hàng vừa thay đổi. Bạn nhờ trợ lý soạn lại đơn nhé.']]);
        } catch (ValidationException $e) {
            $a->update(['status' => AiActionRequest::FAILED, 'result' => ['message' => collect($e->errors())->flatten()->first() ?? 'Không tạo được đơn.']]);
        } catch (OrderActionRefused $e) {
            $a->update(['status' => AiActionRequest::FAILED, 'result' => ['message' => $e->getMessage()]]);
        } catch (\Throwable $e) {
            report($e);
            $a->update(['status' => AiActionRequest::FAILED, 'result' => ['message' => 'Hệ thống gặp lỗi khi thực hiện. Bạn thử lại hoặc đặt ở trang giỏ hàng nhé.']]);
        }

        return $a->refresh();
    }

    /** @return array<string, mixed> */
    private function placeOrder(AiActionRequest $a, User $u): array
    {
        $p = $a->payload;
        $order = $this->placeOrder->handle($u, [
            'address_id' => (int) $p['address_id'],
            'payment_method' => $p['payment_method'],
            'items' => $p['items'],
            'clear_cart' => (bool) ($p['from_cart'] ?? false),
            'note' => $p['note'] ?? null,
            'expected_total' => (int) $a->preview['total'],
        ], 'ai-action-'.$a->id);

        if ($order->payment_method === PaymentMethod::VietQr && $order->status === OrderStatus::PendingPayment) {
            try {
                $this->payments->startOnline($order, PaymentMethod::VietQr);
            } catch (PaymentNotAllowed) {
                // khách vẫn thanh toán được ở trang thanh toán của đơn
            }
        }

        return ['order_id' => $order->id, 'result' => ['order_code' => $order->order_code]];
    }

    /** @return array<string, mixed> */
    private function cancelOrder(AiActionRequest $a, User $u): array
    {
        $p = $a->payload;
        $order = Order::query()->where('user_id', $u->id)->findOrFail((int) $p['order_id']);
        $req = $this->cancellations->request($order, $u, CancelReason::text($p['reason_code'], $p['reason_note'] ?? null), $p['reason_code']);

        return ['order_id' => $order->id, 'result' => ['order_code' => $order->order_code, 'cancellation_request_id' => $req->id]];
    }
}
