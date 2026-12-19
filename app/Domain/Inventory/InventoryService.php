<?php

namespace App\Domain\Inventory;

use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mọi thay đổi tồn kho đi qua lớp này: chạy trong transaction, khóa dòng stock_levels
 * theo thứ tự variant_id tăng dần và ghi một dòng stock_movements.
 * Các thao tác theo chứng từ (reserve/release/commit/restock) là idempotent.
 */
class InventoryService
{
    public function available(ProductVariant $v): int
    {
        $s = StockLevel::where('variant_id', $v->id)->first();

        return $s ? $s->available() : 0;
    }

    public function receive(ProductVariant $v, int $qty, ?string $note, ?User $actor): StockMovement
    {
        $this->assertPositive($qty);

        return DB::transaction(function () use ($v, $qty, $note, $actor) {
            $s = $this->lock([$v->id])[$v->id];
            $s->on_hand += $qty;
            $s->save();

            return $this->log($s, 'receive', $qty, null, $note ?? 'Nhập kho', $actor);
        });
    }

    public function issue(ProductVariant $v, int $qty, string $note, ?User $actor): StockMovement
    {
        $this->assertPositive($qty);

        return DB::transaction(function () use ($v, $qty, $note, $actor) {
            $s = $this->lock([$v->id])[$v->id];
            if ($s->available() < $qty) {
                throw new InsufficientStock($v->id, $s->available(), $qty);
            }
            $s->on_hand -= $qty;
            $s->save();

            return $this->log($s, 'issue', -$qty, null, $note, $actor);
        });
    }

    public function adjust(ProductVariant $v, int $newOnHand, string $reason, User $actor, ?int $expectedOnHand = null): StockMovement
    {
        return DB::transaction(function () use ($v, $newOnHand, $reason, $actor, $expectedOnHand) {
            $s = $this->lock([$v->id])[$v->id];
            // Khóa lạc quan: người điều chỉnh dựa trên số tồn đã xem; số đã đổi thì yêu cầu tải lại.
            if ($expectedOnHand !== null && $expectedOnHand !== $s->on_hand) {
                throw ValidationException::withMessages([
                    'on_hand' => "Tồn kho vừa được người khác thay đổi (hiện là {$s->on_hand}). Vui lòng tải lại rồi điều chỉnh.",
                ]);
            }
            if ($newOnHand < $s->reserved) {
                throw ValidationException::withMessages([
                    'on_hand' => "Tồn thực tế không được nhỏ hơn số đang giữ cho đơn hàng ({$s->reserved}).",
                ]);
            }
            $delta = $newOnHand - $s->on_hand;
            $s->on_hand = $newOnHand;
            $s->save();

            return $this->log($s, 'adjust', $delta, null, $reason, $actor);
        });
    }

    /**
     * Giữ hàng cho một chứng từ (đơn hàng). Thiếu bất kỳ dòng nào thì không giữ dòng nào.
     *
     * @param  array<int, int>  $lines  variant_id => số lượng
     */
    public function reserve(array $lines, Model $reference): void
    {
        DB::transaction(function () use ($lines, $reference) {
            $levels = $this->lock(array_keys($lines));
            $done = $this->movedVariantIds('reserve', $reference);

            foreach ($lines as $variantId => $qty) {
                $this->assertPositive($qty);
                if (in_array($variantId, $done, true)) {
                    continue;
                }
                if ($levels[$variantId]->available() < $qty) {
                    throw new InsufficientStock($variantId, $levels[$variantId]->available(), $qty);
                }
            }
            foreach ($lines as $variantId => $qty) {
                if (in_array($variantId, $done, true)) {
                    continue;
                }
                $s = $levels[$variantId];
                $s->reserved += $qty;
                $s->save();
                $this->log($s, 'reserve', $qty, $reference, 'Giữ hàng');
            }
        });
    }

    /** Trả lại hàng đang giữ (hủy đơn, hết hạn thanh toán). */
    public function release(Model $reference): void
    {
        $this->settle($reference, 'release', function (StockLevel $s, int $qty) {
            $s->reserved -= $qty;

            return $qty;
        }, 'Giải phóng hàng giữ');
    }

    /** Xuất kho thực tế khi bàn giao vận chuyển: trừ cả on_hand và reserved. */
    public function commit(Model $reference): void
    {
        $this->settle($reference, 'commit', function (StockLevel $s, int $qty) {
            $s->reserved -= $qty;
            $s->on_hand -= $qty;

            return -$qty;
        }, 'Xuất kho giao hàng');
    }

    /**
     * Nhập lại hàng hoàn (giao thất bại, trả hàng). Mỗi biến thể chỉ cộng một lần cho mỗi chứng từ.
     *
     * @param  array<int, int>  $lines
     */
    public function restock(Model $reference, array $lines, ?string $note = null): void
    {
        DB::transaction(function () use ($reference, $lines, $note) {
            $levels = $this->lock(array_keys($lines));
            $done = $this->movedVariantIds('return', $reference);
            foreach ($lines as $variantId => $qty) {
                if (in_array($variantId, $done, true) || $qty <= 0) {
                    continue;
                }
                $s = $levels[$variantId];
                $s->on_hand += $qty;
                $s->save();
                $this->log($s, 'return', $qty, $reference, $note ?? 'Nhập lại hàng hoàn');
            }
        });
    }

    private function settle(Model $reference, string $type, callable $apply, string $note): void
    {
        DB::transaction(function () use ($reference, $type, $apply, $note) {
            $reserved = StockMovement::where('type', 'reserve')
                ->where('reference_type', $this->refType($reference))->where('reference_id', $reference->getKey())
                ->pluck('quantity', 'variant_id');
            if ($reserved->isEmpty()) {
                return;
            }
            $levels = $this->lock($reserved->keys()->all());
            $settled = StockMovement::whereIn('type', ['release', 'commit'])
                ->where('reference_type', $this->refType($reference))->where('reference_id', $reference->getKey())
                ->pluck('variant_id')->all();

            foreach ($reserved as $variantId => $qty) {
                if (in_array($variantId, $settled)) {
                    continue;
                }
                $s = $levels[$variantId];
                $delta = $apply($s, (int) $qty);
                $s->save();
                $this->log($s, $type, $type === 'release' ? (int) $qty : $delta, $reference, $note);
            }
        });
    }

    /**
     * Khóa (và tạo nếu chưa có) các dòng tồn theo thứ tự variant_id tăng dần để tránh deadlock.
     *
     * @param  list<int>  $variantIds
     * @return array<int, StockLevel>
     */
    private function lock(array $variantIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $variantIds)));
        sort($ids);
        $existing = StockLevel::whereIn('variant_id', $ids)->pluck('variant_id')->all();
        $missing = array_diff($ids, $existing);
        if ($missing) {
            StockLevel::insertOrIgnore(array_map(fn ($id) => [
                'variant_id' => $id, 'on_hand' => 0, 'reserved' => 0, 'low_stock_threshold' => 10, 'updated_at' => now(),
            ], array_values($missing)));
        }

        return StockLevel::whereIn('variant_id', $ids)->orderBy('variant_id')->lockForUpdate()->get()->keyBy('variant_id')->all();
    }

    /** @return list<int> */
    private function movedVariantIds(string $type, Model $reference): array
    {
        return StockMovement::where('type', $type)->where('reference_type', $this->refType($reference))
            ->where('reference_id', $reference->getKey())->pluck('variant_id')->map(fn ($id) => (int) $id)->all();
    }

    private function log(StockLevel $s, string $type, int $qty, ?Model $reference, ?string $note, ?User $actor = null): StockMovement
    {
        return StockMovement::create([
            'variant_id' => $s->variant_id,
            'type' => $type,
            'quantity' => $qty,
            'on_hand_after' => $s->on_hand,
            'reserved_after' => $s->reserved,
            'reference_type' => $reference ? $this->refType($reference) : null,
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'actor_id' => $actor?->id ?? auth()->id(),
        ]);
    }

    private function refType(Model $reference): string
    {
        return class_basename($reference);
    }

    private function assertPositive(int $qty): void
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng phải lớn hơn 0.']);
        }
    }
}
