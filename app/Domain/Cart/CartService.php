<?php

namespace App\Domain\Cart;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Giỏ hàng phía server (FR-05). Thêm vào giỏ không giữ tồn (INV-02);
 * số lượng không vượt tồn khả dụng (INV-04). Giá luôn lấy giá hiện hành.
 */
class CartService
{
    public const MAX_PER_LINE = 99;

    /** Biến thể đang bán của sản phẩm đang hiển thị, nếu không thì 404. */
    public function purchasableVariant(int $variantId): ProductVariant
    {
        $v = ProductVariant::query()->with('stock')->where('status', 'active')
            ->whereHas('product', fn ($p) => $p->visible())
            ->find($variantId);

        if (! $v) {
            throw (new ModelNotFoundException)->setModel(ProductVariant::class, [$variantId]);
        }

        return $v;
    }

    public function setQuantity(User $user, int $variantId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->removeVariants($user, [$variantId]);

            return;
        }
        $v = $this->purchasableVariant($variantId);
        $available = $v->available();
        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => $available > 0 ? "Chỉ còn {$available} sản phẩm" : 'Sản phẩm đã hết hàng',
            ]);
        }
        $this->put($user, $v, $quantity);
    }

    /** Khách vừa đụng vào món này: tính lại từ đầu thời hạn nhắc và tự xóa, kể cả khi số lượng không đổi. */
    private function put(User $user, ProductVariant $v, int $quantity): void
    {
        $item = CartItem::query()->firstOrNew(['user_id' => $user->id, 'variant_id' => $v->id]);
        $item->forceFill(['quantity' => $quantity, 'reminded_at' => null, 'updated_at' => now()])->save();
    }

    /** @param array<int,int> $variantIds */
    public function removeVariants(User $user, array $variantIds): void
    {
        CartItem::query()->where('user_id', $user->id)->whereIn('variant_id', $variantIds)->delete();
    }

    /**
     * Gộp giỏ khách vãng lai: cộng dồn, cắt theo tồn khả dụng, bỏ qua biến thể không bán.
     *
     * @param  array<int,array{variant_id:int,quantity:int}>  $items
     */
    public function merge(User $user, array $items): void
    {
        foreach ($items as $item) {
            try {
                $v = $this->purchasableVariant((int) $item['variant_id']);
            } catch (ModelNotFoundException) {
                continue;
            }
            $current = (int) CartItem::query()->where('user_id', $user->id)->where('variant_id', $v->id)->value('quantity');
            $qty = min($current + (int) $item['quantity'], $v->available(), self::MAX_PER_LINE);
            if ($qty > 0) {
                $this->put($user, $v, $qty);
            }
        }
    }

    /** @return array{lines: list<array<string,mixed>>, subtotal:int, warnings: list<string>} */
    public function summary(User $user): array
    {
        $items = CartItem::query()->where('user_id', $user->id)->orderBy('id')
            ->with(['variant.stock', 'variant.product.primaryImage'])->get();

        return $this->describe($items->map(fn (CartItem $i) => [$i->variant, $i->quantity])->all());
    }

    /**
     * Tóm tắt giỏ khách vãng lai (giỏ lưu trên trình duyệt), bỏ biến thể không tồn tại.
     *
     * @param  array<int,array{variant_id:int,quantity:int}>  $items
     * @return array{lines: list<array<string,mixed>>, subtotal:int, warnings: list<string>}
     */
    public function preview(array $items): array
    {
        $variants = ProductVariant::query()->with(['stock', 'product.primaryImage'])
            ->whereIn('id', array_column($items, 'variant_id'))->get()->keyBy('id');
        $pairs = [];
        foreach ($items as $item) {
            if ($v = $variants->get((int) $item['variant_id'])) {
                $pairs[] = [$v, (int) $item['quantity']];
            }
        }

        return $this->describe($pairs);
    }

    /**
     * @param  list<array{0:ProductVariant,1:int}>  $pairs
     * @return array{lines: list<array<string,mixed>>, subtotal:int, warnings: list<string>}
     */
    private function describe(array $pairs): array
    {
        $visibleIds = Product::query()->visible()
            ->whereIn('id', array_map(fn ($pair) => $pair[0]->product_id, $pairs))->pluck('id')->flip();
        $lines = [];
        $warnings = [];
        $subtotal = 0;
        foreach ($pairs as [$v, $quantity]) {
            /** @var Product $p */
            $p = $v->product;
            $onSale = $v->status === 'active' && $visibleIds->has($p->id);
            $available = $onSale ? $v->available() : 0;
            $purchasable = $onSale && $available >= $quantity;
            if (! $onSale) {
                $warnings[] = "{$p->name} ({$v->label()}) đã ngừng bán.";
            } elseif ($available === 0) {
                $warnings[] = "{$p->name} ({$v->label()}) đã hết hàng.";
            } elseif (! $purchasable) {
                $warnings[] = "{$p->name} ({$v->label()}) chỉ còn {$available} sản phẩm.";
            }
            if ($purchasable) {
                $subtotal += $v->price * $quantity;
            }
            $lines[] = [
                'variant_id' => $v->id,
                'product' => ['slug' => $p->slug, 'name' => $p->name, 'image' => $p->primaryImage?->url()],
                'label' => $v->label(),
                'sku' => $v->sku,
                'price' => $v->price,
                'weight_g' => $v->weight_g,
                'quantity' => $quantity,
                'available' => $available,
                'max_quantity' => min($available, self::MAX_PER_LINE),
                'purchasable' => $purchasable,
            ];
        }

        return ['lines' => $lines, 'subtotal' => $subtotal, 'warnings' => $warnings];
    }
}
