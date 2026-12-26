<?php

namespace App\Domain\Order;

use App\Domain\Account\Address;
use App\Domain\Cart\CartService;
use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\InventoryService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Đặt hàng (UC-06, BPM-07): một transaction đọc lại giá, tính phí, giữ kho, chụp dòng và địa chỉ.
 * Cùng Idempotency-Key trả lại đơn cũ (chống bấm hai lần).
 */
class PlaceOrder
{
    public function __construct(
        private Checkout $checkout,
        private InventoryService $inventory,
        private CartService $cart,
        private OrderWorkflow $workflow,
        private OrderNotifier $notifier,
    ) {}

    /** @param array{address_id:int, payment_method:string, variant_ids?:array<int,int>, items?:list<array{variant_id:int,quantity:int}>, note?:?string, expected_total:int} $input */
    public function handle(User $user, array $input, string $key): Order
    {
        if ($existing = $this->find($user, $key)) {
            return $existing;
        }

        /** @var Address|null $address */
        $address = $user->addresses()->find($input['address_id']);
        if (! $address) {
            throw ValidationException::withMessages(['address_id' => 'Địa chỉ giao hàng không hợp lệ.']);
        }
        $method = PaymentMethod::from($input['payment_method']);

        try {
            return DB::transaction(fn () => $this->create($user, $address, $method, $input, $key));
        } catch (UniqueConstraintViolationException $e) {
            return $this->find($user, $key) ?? throw $e;
        }
    }

    private function find(User $user, string $key): ?Order
    {
        return Order::query()->where('user_id', $user->id)->where('idempotency_key', $key)->first();
    }

    /** @param array<string,mixed> $input */
    private function create(User $user, Address $address, PaymentMethod $method, array $input, string $key): Order
    {
        $this->assertOpenOrderLimit($user);

        // Mua ngay và đơn do trợ lý AI soạn mang sẵn danh sách "items" (không đụng giỏ); đơn thường lấy từ giỏ.
        $fromItems = isset($input['items']);
        $lines = $fromItems ? $this->checkout->linesFor($input['items']) : $this->checkout->lines($user, $input['variant_ids']);
        $subtotal = $this->checkout->subtotal($lines);
        $quote = $this->checkout->quote($address->province_code, $subtotal);
        if (! in_array($method->value, $this->checkout->methods($quote), true)) {
            throw ValidationException::withMessages(['payment_method' => $method === PaymentMethod::Cod
                ? 'Khu vực của bạn chưa hỗ trợ thanh toán khi nhận hàng.'
                : 'Phương thức thanh toán này hiện chưa được cửa hàng mở.']);
        }
        $total = $subtotal + $quote->fee;
        if ($total !== (int) $input['expected_total']) {
            throw new PriceChanged($subtotal, $quote->fee, $total);
        }

        $online = $method->isOnline();
        $status = $online ? OrderStatus::PendingPayment : OrderStatus::PendingConfirmation;
        $order = Order::query()->create([
            'order_code' => OrderCode::generate(),
            'user_id' => $user->id,
            'status' => $status,
            'payment_method' => $method,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => $subtotal,
            'shipping_fee' => $quote->fee,
            'total_amount' => $total,
            'shipping_zone_id' => $quote->zoneId,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->phone,
            'shipping_address' => $address->fullText(),
            'province_code' => $address->province_code,
            'note' => $input['note'] ?? null,
            'idempotency_key' => $key,
            'payment_started_at' => $online ? now() : null,
            'payment_expires_at' => $online ? now()->addMinutes((int) config('shop.payment_ttl_minutes', 30)) : null,
        ]);

        foreach ($lines as $l) {
            $v = $l['variant'];
            $order->items()->create([
                'variant_id' => $v->id, 'sku' => $v->sku, 'product_name' => $v->product->name, 'variant_label' => $v->label(),
                'unit_price' => $v->price, 'quantity' => $l['quantity'], 'line_total' => $v->price * $l['quantity'],
            ]);
        }

        $stock = [];
        foreach ($lines as $l) {
            $stock[$l['variant']->id] = ($stock[$l['variant']->id] ?? 0) + $l['quantity'];
        }
        try {
            $this->inventory->reserve($stock, $order);
        } catch (InsufficientStock $e) {
            $name = collect($lines)->first(fn ($l) => $l['variant']->id === $e->variantId)['variant']->product->name;
            throw ValidationException::withMessages([
                'quantity' => $e->available > 0 ? "{$name}: chỉ còn {$e->available} sản phẩm" : "{$name} vừa hết hàng",
            ]);
        }

        $this->workflow->record($order, null, $status, $user, 'Khách đặt hàng');
        if (! $fromItems || ! empty($input['clear_cart'])) {
            $this->cart->removeVariants($user, array_keys($stock));
        }
        $this->notifier->placed($order);

        return $order;
    }

    /**
     * Mỗi đơn chưa xử lý đều giữ hàng trong kho. Chặn một tài khoản đặt liên tiếp để khóa hết hàng của người khác.
     * Khóa dòng khách để nhiều yêu cầu cùng lúc không cùng lọt qua giới hạn.
     */
    private function assertOpenOrderLimit(User $user): void
    {
        $max = (int) config('shop.max_open_orders');
        User::query()->whereKey($user->id)->lockForUpdate()->first();
        $open = Order::query()->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('status', OrderStatus::PendingConfirmation)
                ->orWhere(fn ($w) => $w->where('status', OrderStatus::PendingPayment)->where('payment_expires_at', '>', now())))
            ->count();
        if ($open >= $max) {
            throw ValidationException::withMessages([
                'order' => "Bạn đang có {$open} đơn chờ thanh toán hoặc chờ xác nhận. Vui lòng hoàn tất hoặc hủy bớt trước khi đặt thêm.",
            ]);
        }
    }
}
