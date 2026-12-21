<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Account\Address;
use App\Domain\Ai\Actions\ActionPresenter;
use App\Domain\Ai\Actions\AiActionRequest;
use App\Domain\Ai\Guardrails\HitlPolicy;
use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Order\Checkout;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Shipping\UnsupportedShippingArea;
use App\Support\Money;
use App\Support\Provinces;

/**
 * Soạn ĐỀ XUẤT đặt hàng (không tạo đơn). Tính lại giá, phí ship, phương thức được phép, gắn cờ HITL,
 * lưu vào ai_action_requests. Đơn chỉ được tạo khi khách bấm xác nhận (hoặc quản trị duyệt nếu có cờ).
 */
class ProposeOrder implements Tool
{
    public function __construct(private readonly Checkout $checkout) {}

    public function name(): string
    {
        return 'propose_order';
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
        return 'Soạn đề xuất đặt hàng để khách xác nhận (KHÔNG tự tạo đơn). Dùng khi khách nói rõ muốn đặt/mua. Truyền items (variant_id lấy từ search_products/get_product_detail) hoặc from_cart=true để đặt toàn bộ giỏ. payment_method: vietqr = chuyển khoản QR SePay, cod = trả khi nhận hàng; nếu khách chưa chọn thì hỏi trước.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'variant_id' => ['type' => 'integer'], 'quantity' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 99],
            ], 'required' => ['variant_id', 'quantity']]],
            'from_cart' => ['type' => 'boolean', 'description' => 'true = đặt toàn bộ sản phẩm đang có trong giỏ'],
            'payment_method' => ['type' => 'string', 'enum' => ['vietqr', 'cod']],
            'address_id' => ['type' => 'integer', 'description' => 'Bỏ trống để dùng địa chỉ mặc định'],
            'note' => ['type' => 'string', 'description' => 'Ghi chú của khách cho đơn (yêu cầu đặc biệt)'],
        ], 'required' => ['payment_method']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $u = $ctx->user;
        if (! $u->hasVerifiedEmail()) {
            return ToolResult::denied('Tài khoản chưa xác minh email nên chưa đặt hàng được. Khách mở email kích hoạt hoặc gửi lại email xác minh ở trang tài khoản.', 'needs_verification');
        }
        $method = PaymentMethod::tryFrom((string) ($args['payment_method'] ?? ''));
        if (! $method || ! $method->selectable()) {
            return ToolResult::denied('Hỏi khách chọn thanh toán: chuyển khoản QR (vietqr) hay khi nhận hàng (cod).', 'invalid');
        }

        $address = isset($args['address_id']) ? $u->addresses()->find((int) $args['address_id']) : null;
        $address ??= $u->addresses()->orderByDesc('is_default')->orderBy('id')->first();
        if (! $address) {
            return new ToolResult('needs_address', ['status' => 'needs_address', 'message' => 'Khách chưa có địa chỉ giao hàng.'],
                'Bạn chưa có địa chỉ giao hàng. Bạn thêm địa chỉ trong Sổ địa chỉ rồi nhờ mình đặt lại nhé.',
                [['type' => 'link', 'label' => 'Thêm địa chỉ giao hàng', 'url' => '/tai-khoan/dia-chi']]);
        }
        /** @var Address $address */
        $fromCart = (bool) ($args['from_cart'] ?? false) || empty($args['items']);
        $lines = $fromCart ? $this->checkout->lines($u, null) : $this->checkout->linesFor((array) $args['items']);
        foreach ($lines as $l) {
            $avail = $l['variant']->available();
            if ($avail < $l['quantity']) {
                $name = $l['variant']->product->name;

                return ToolResult::denied($avail > 0 ? "{$name} ({$l['variant']->label()}) chỉ còn {$avail} sản phẩm." : "{$name} ({$l['variant']->label()}) đã hết hàng.", 'out_of_stock');
            }
        }

        $subtotal = $this->checkout->subtotal($lines);
        try {
            $quote = $this->checkout->quote($address->province_code, $subtotal);
        } catch (UnsupportedShippingArea) {
            return ToolResult::denied('Cửa hàng chưa giao tới địa chỉ mặc định của khách. Khách chọn địa chỉ khác trong Sổ địa chỉ.', 'unsupported_area');
        }
        if (! in_array($method->value, $this->checkout->methods($quote), true)) {
            return ToolResult::denied($method === PaymentMethod::Cod ? 'Khu vực của khách chưa nhận thanh toán khi nhận hàng, đề nghị chuyển khoản QR.' : 'Cửa hàng chưa mở chuyển khoản QR, đề nghị thanh toán khi nhận hàng.', 'method_unavailable');
        }

        $total = $subtotal + $quote->fee;
        $note = isset($args['note']) ? mb_substr(trim((string) $args['note']), 0, 500) : null;
        $reasons = HitlPolicy::reasons($total, array_map(fn ($l) => $l['quantity'], $lines), $method, $note);

        // Mỗi khách chỉ giữ một đề xuất đặt hàng đang chờ xác nhận.
        AiActionRequest::query()->where('user_id', $u->id)->where('type', 'place_order')
            ->where('status', AiActionRequest::AWAITING_CONFIRMATION)->update(['status' => AiActionRequest::DISMISSED]);

        $previewLines = array_map(fn ($l) => [
            'variant_id' => $l['variant']->id, 'sku' => $l['variant']->sku, 'name' => $l['variant']->product->name, 'label' => $l['variant']->label(),
            'quantity' => $l['quantity'], 'price' => $l['variant']->price, 'line_total' => $l['variant']->price * $l['quantity'],
        ], $lines);
        $action = AiActionRequest::query()->create([
            'user_id' => $u->id, 'chat_session_id' => $ctx->session?->id, 'type' => 'place_order', 'status' => AiActionRequest::AWAITING_CONFIRMATION,
            'payload' => [
                'items' => array_map(fn ($l) => ['variant_id' => $l['variant']->id, 'quantity' => $l['quantity']], $lines),
                'from_cart' => $fromCart, 'address_id' => $address->id, 'payment_method' => $method->value, 'note' => $note,
            ],
            'preview' => [
                'lines' => $previewLines, 'subtotal' => $subtotal, 'shipping_fee' => $quote->fee, 'total' => $total,
                'payment_method' => $method->value, 'payment_method_label' => $method->label(),
                'recipient' => $address->recipient_name, 'province' => Provinces::name($address->province_code), 'note' => $note,
            ],
            'guardrail_reasons' => $reasons,
            'expires_at' => now()->addMinutes((int) config('ai.proposal_ttl_minutes', 30)),
        ]);

        $summary = 'Mình đã soạn đơn: '.implode('; ', array_map(fn ($l) => "{$l['quantity']} × {$l['name']} ({$l['label']})", $previewLines))
            .'. Tiền hàng '.Money::vnd($subtotal).', phí giao '.($quote->fee ? Money::vnd($quote->fee) : 'miễn phí').', tổng '.Money::vnd($total).'. '
            .($reasons ? 'Đơn này cần cửa hàng duyệt sau khi bạn xác nhận. ' : '')
            .'Bạn kiểm tra rồi bấm "Xác nhận đặt hàng" trên thẻ nhé.';

        return ToolResult::ok([
            'action_id' => $action->id, 'status' => 'awaiting_customer_confirmation', 'lines' => $previewLines,
            'subtotal' => $subtotal, 'shipping_fee' => $quote->fee, 'total' => $total, 'payment_method' => $method->label(),
            'ship_to_province' => Provinces::name($address->province_code),
            'needs_store_review' => $reasons !== [], 'review_reasons' => HitlPolicy::labels($reasons),
            'instruction' => 'Đơn CHƯA được tạo. Nói khách kiểm tra thẻ và bấm "Xác nhận đặt hàng".',
        ], $summary, [ActionPresenter::card($action)]);
    }
}
