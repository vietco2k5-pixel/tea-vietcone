<?php

namespace App\Domain\Order;

use App\Domain\Cart\CartItem;
use App\Domain\Cart\CartService;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Payment\Gateways\MomoGateway;
use App\Domain\Payment\Gateways\VietQr;
use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\ShippingQuote;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/** Tính dòng hàng, tiền hàng, phí và phương thức thanh toán cho bước đặt hàng (BPM-07, BPM-20). */
class Checkout
{
    public function __construct(private CartService $cart, private ShippingCalculator $shipping, private VietQr $vietQr, private MomoGateway $momo) {}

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
        if (! $this->momo->configured()) {
            $hidden[] = PaymentMethod::Momo->value; // production thiếu khóa MoMo Business
        }
        if (! $this->vietQr->configured()) {
            $hidden[] = PaymentMethod::VietQr->value; // chưa cấu hình ngân hàng thì không hiện VietQR
        }

        return array_values(array_diff(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::cases()), $hidden));
    }

    /**
     * @param  array<int,int>|null  $variantIds
     * @return array<string,mixed>
     */
    public function preview(User $user, ?array $variantIds, ?string $provinceCode): array
    {
        $lines = $this->lines($user, $variantIds);
        $subtotal = $this->subtotal($lines);
        $quote = $provinceCode ? $this->quote($provinceCode, $subtotal) : null;

        return [
            'lines' => array_map(fn ($l) => [
                'variant_id' => $l['variant']->id,
                'product_name' => $l['variant']->product->name,
                'label' => $l['variant']->label(),
                'price' => $l['variant']->price,
                'quantity' => $l['quantity'],
                'line_total' => $l['variant']->price * $l['quantity'],
            ], $lines),
            'subtotal' => $subtotal,
            'shipping' => $quote?->toArray(),
            'total' => $subtotal + ($quote?->fee ?? 0),
            'payment_methods' => $this->methods($quote),
        ];
    }
}
