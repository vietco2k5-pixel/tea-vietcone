<?php

namespace Tests\Feature\Inventory;

use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-14; BPM-03; quy tắc INV (không bán vượt, không trừ hai lần, không cộng hàng hoàn hai lần) */
#[Group('FR-14')]
class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inv = app(InventoryService::class);
    }

    private function variantWith(int $onHand): ProductVariant
    {
        $v = ProductVariant::factory()->create();
        if ($onHand > 0) {
            $this->inv->receive($v, $onHand, 'Tồn đầu kỳ', null);
        }

        return $v->fresh();
    }

    /** Đối tượng tham chiếu giả cho giữ hàng (đợt 2 dùng đơn hàng). */
    private function ref(int $id = 1): User
    {
        return User::factory()->make(['id' => $id]);
    }

    public function test_receive_increases_on_hand_and_writes_movement(): void
    {
        $v = $this->variantWith(10);
        $this->assertSame(10, $v->stock->on_hand);
        $m = StockMovement::where('variant_id', $v->id)->sole();
        $this->assertSame('receive', $m->type);
        $this->assertSame(10, $m->quantity);
        $this->assertSame(10, $m->on_hand_after);
    }

    public function test_reserve_fails_atomically_when_any_line_is_short(): void
    {
        $a = $this->variantWith(10);
        $b = $this->variantWith(1);

        try {
            $this->inv->reserve([$a->id => 3, $b->id => 2], $this->ref());
            $this->fail('Phải ném InsufficientStock');
        } catch (InsufficientStock $e) {
            $this->assertSame($b->id, $e->variantId);
            $this->assertSame(1, $e->available);
        }

        $this->assertSame(0, $a->stock()->first()->reserved);
        $this->assertSame(0, $b->stock()->first()->reserved);
    }

    public function test_reserve_then_available_drops(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());

        $this->assertSame(2, $this->inv->available($v->fresh()));
    }

    public function test_reserve_twice_for_same_reference_is_idempotent(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());
        $this->inv->reserve([$v->id => 3], $this->ref());

        $this->assertSame(3, $v->stock()->first()->reserved);
    }

    public function test_release_twice_is_idempotent(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());
        $this->inv->release($this->ref());
        $this->inv->release($this->ref());

        $s = $v->stock()->first();
        $this->assertSame(0, $s->reserved);
        $this->assertSame(5, $s->on_hand);
    }

    public function test_commit_twice_is_idempotent(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());
        $this->inv->commit($this->ref());
        $this->inv->commit($this->ref());

        $s = $v->stock()->first();
        $this->assertSame(2, $s->on_hand);
        $this->assertSame(0, $s->reserved);
    }

    public function test_release_after_commit_does_nothing(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());
        $this->inv->commit($this->ref());
        $this->inv->release($this->ref());

        $this->assertSame(2, $v->stock()->first()->on_hand);
        $this->assertSame(0, $v->stock()->first()->reserved);
    }

    public function test_restock_twice_adds_only_once(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 3], $this->ref());
        $this->inv->commit($this->ref());
        $this->inv->restock($this->ref(), [$v->id => 3]);
        $this->inv->restock($this->ref(), [$v->id => 3]);

        $this->assertSame(5, $v->stock()->first()->on_hand);
    }

    public function test_adjust_below_reserved_is_rejected(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 4], $this->ref());

        $this->expectException(ValidationException::class);
        $this->inv->adjust($v, 3, 'Kiểm kê', User::factory()->create());
    }

    public function test_issue_more_than_available_is_rejected(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 4], $this->ref());

        $this->expectException(InsufficientStock::class);
        $this->inv->issue($v, 2, 'Hư hỏng', null);
    }

    public function test_concurrent_like_sequential_adjustments_never_go_negative(): void
    {
        $v = $this->variantWith(20);
        mt_srand(42);
        $ref = 100;

        for ($i = 0; $i < 50; $i++) {
            $qty = mt_rand(1, 6);
            try {
                match (mt_rand(0, 3)) {
                    0 => $this->inv->issue($v, $qty, 'Xuất thử', null),
                    1 => $this->inv->reserve([$v->id => $qty], $this->ref($ref++)),
                    2 => $this->inv->release($this->ref(mt_rand(100, max(100, $ref - 1)))),
                    3 => $this->inv->receive($v, $qty, 'Nhập thử', null),
                };
            } catch (InsufficientStock) {
                // Thiếu hàng là kết quả hợp lệ; quan trọng là không âm.
            }
            $s = $v->stock()->first();
            $this->assertGreaterThanOrEqual(0, $s->on_hand);
            $this->assertLessThanOrEqual($s->on_hand, $s->reserved);
        }

        $s = $v->stock()->first();
        $this->assertSame($s->on_hand, (int) StockMovement::where('variant_id', $v->id)
            ->whereIn('type', ['receive', 'issue', 'adjust', 'commit', 'return'])->sum('quantity'));
    }

    public function test_every_change_writes_movement_with_after_values(): void
    {
        $v = $this->variantWith(5);
        $this->inv->reserve([$v->id => 2], $this->ref());

        $m = StockMovement::where('variant_id', $v->id)->where('type', 'reserve')->sole();
        $this->assertSame(2, $m->quantity);
        $this->assertSame(5, $m->on_hand_after);
        $this->assertSame(2, $m->reserved_after);
        $this->assertSame('User', $m->reference_type);
    }
}
