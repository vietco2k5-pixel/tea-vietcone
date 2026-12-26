<?php

namespace App\Domain\Order;

use App\Domain\Cart\CartItem;
use App\Domain\Cart\CartService;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\ShippingQuote;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/** Tính dòng hàng, tiền hàng, phí và phương thức thanh toán cho bước đặt hàng (BPM-07, BPM-20). */
class Checkout
{
    public function __construct(private CartService $cart, private ShippingCalculator $shipping, private SepayGateway $sepay) {}

    /**
     * Dòng giỏ đã chọn, giá hiện hành. Ném 422 khi không còn dòng nào hoặc có sản phẩm ngừng bán.
     *
     * @param  array<int,int>|null  $variantIds
     * @return list<array{variant: ProductVariant, quantity: int}>
     */
    public function lines(User $user, ?array $variantIds): array
    {
        $q = CartItem::query()->where('user_id', $user->id)->orderBy('id');
        if ($variantIds !== null) {
            $q->whereIn('variant_id', $variantIds);
        }
        $lines = [];
        foreach ($q->get() as $item) {
            try {
                $v = $this->cart->purchasableVariant($item->variant_id);
            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages(['variant_ids' => 'Có sản phẩm trong giỏ đã ngừng bán. Vui lòng xóa khỏi giỏ rồi đặt lại.']);
            }
            $lines[] = ['variant' => $v->load('product'), 'quantity' => $item->quantity];
        }
        if (! $lines) {
            throw ValidationException::withMessages(['variant_ids' => 'Giỏ hàng không có sản phẩm nào để đặt.']);
        }

        return $lines;
    }

    /**
     * Dòng hàng từ danh sách chỉ định (mua ngay, đơn do trợ lý AI soạn), không đọc giỏ. Gộp biến thể trùng, giá hiện hành.
     *
     * @param  list<array{variant_id: int, quantity: int}>  $items
     * @return list<array{variant: ProductVariant, quantity: int}>
     */
    public function linesFor(array $items): array
    {
        $qty = [];
        foreach ($items as $i) {
            $id = (int) ($i['variant_id'] ?? 0);
            $q = (int) ($i['quantity'] ?? 0);
            if ($id > 0 && $q > 0) {
                $qty[$id] = ($qty[$id] ?? 0) + $q;
            }
        }
        if ($qty === []) {
            throw ValidationException::withMessages(['items' => 'Đơn không có sản phẩm nào.']);
        }
        $lines = [];
        foreach ($qty as $id => $q) {
            try {
                $v = $this->cart->purchasableVariant($id);
            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages(['items' => 'Có sản phẩm đã ngừng bán.']);
            }
            $lines[] = ['variant' => $v->load('product'), 'quantity' => min($q, CartService::MAX_PER_LINE)];
        }

        return $lines;
    }

    /**
     * Báo sớm khi xem lại đơn. Chốt chặn thật là InventoryService::reserve() có khóa dòng tồn lúc đặt.
     *
     * @param  list<array{variant: ProductVariant, quantity: int}>  $lines
     */
    private function assertInStock(array $lines): void
    {
        foreach ($lines as $l) {
            $available = $l['variant']->available();
            if ($l['quantity'] > $available) {
                $name = $l['variant']->product->name;
                throw ValidationException::withMessages([
                    'quantity' => $available > 0 ? "{$name}: chỉ còn {$available} sản phẩm" : "{$name} vừa hết hàng",
                ]);
            }
        }
    }

    /** @param list<array{variant: ProductVariant, quantity: int}> $lines */
    public function subtotal(array $lines): int
    {
        return array_sum(array_map(fn ($l) => $l['variant']->price * $l['quantity'], $lines));
    }

    public function quote(string $provinceCode, int $subtotal): ShippingQuote
    {
        return $this->shipping->quote($provinceCode, $subtotal);
    }

    /** @return list<string> */
    public function methods(?ShippingQuote $quote): array
    {
        $hidden = [];
        if ($quote && ! $quote->codEnabled) {
            $hidden[] = PaymentMethod::Cod->value;
        }
        if (! $this->sepay->configured()) {
            $hidden[] = PaymentMethod::VietQr->value; // chưa cấu hình tài khoản nhận tiền SePay thì không hiện chuyển khoản QR
        }

        return array_values(array_diff(PaymentMethod::selectableValues(), $hidden));
    }

    /**
     * @param  array<int,int>|null  $variantIds  chọn dòng trong giỏ
     * @param  list<array{variant_id: int, quantity: int}>|null  $items  mua ngay, không đọc giỏ
     * @return array<string,mixed>
     */
    public function preview(User $user, ?array $variantIds, ?string $provinceCode, ?array $items = null): array
    {
        $lines = $items === null ? $this->lines($user, $variantIds) : $this->linesFor($items);
        if ($items !== null) {
            $this->assertInStock($lines);
        }
        $subtotal = $this->subtotal($lines);
        $quote = $provinceCode ? $this->quote($provinceCode, $subtotal) : null;

        return [
            'lines' => array_map(fn ($l) => [
                'variant_id' => $l['variant']->id,
                'product_name' => $l['variant']->product->name,
                'label' => $l['variant']->label(),
                'price' => $l['variant']->price,
                'quantity' => $l['quantity'],
                'available' => $l['variant']->available(),
                'line_total' => $l['variant']->price * $l['quantity'],
            ], $lines),
            'subtotal' => $subtotal,
            'shipping' => $quote?->toArray(),
            'total' => $subtotal + ($quote?->fee ?? 0),
            'payment_methods' => $this->methods($quote),
        ];
    }
}
