<?php

namespace Tests\Feature\Returns;

use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** UC-10, BPM-22: trả hàng trong 3 ngày (PHAN_TICH), quá hạn chỉ khi lỗi của cửa hàng. */
#[Group('FR-34')]
class ReturnRequestTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->admin = User::factory()->admin()->create();
    }

    private function completedOrder(int $qty = 2): Order
    {
        $o = $this->placedOrder('cod', 5, $qty);
        foreach (['confirm', 'process', 'ship', 'deliver'] as $a) {
            $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/{$a}")->assertOk();
        }

        return $o->fresh();
    }

    private function ask(Order $o, string $reason, int $qty = 1)
    {
        return $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/return-request", [
            'reason' => $reason, 'items' => [['variant_id' => $o->items()->first()->variant_id, 'quantity' => $qty]], 'note' => 'Ghi chú của khách',
        ]);
    }

    public function test_return_within_3_days_any_reason(): void
    {
        $o = $this->completedOrder();
        $this->travel(71)->hours();
        $this->ask($o, 'khong_con_nhu_cau')->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->ask($o, 'chua_su_dung')->assertUnprocessable()->assertJsonPath('code', 'return_request_open');
    }

    public function test_after_3_days_only_store_fault_reasons(): void
    {
        $o = $this->completedOrder();
        $this->travel(73)->hours();
        $this->ask($o, 'khong_con_nhu_cau')->assertUnprocessable()
            ->assertJsonPath('message', 'Đã quá 3 ngày kể từ khi nhận hàng. Vui lòng liên hệ cửa hàng.');
        $this->ask($o, 'san_pham_loi')->assertCreated();
    }

    public function test_return_qty_cannot_exceed_purchased(): void
    {
        $o = $this->completedOrder(2);
        $this->ask($o, 'chua_su_dung', 3)->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_return_requires_completed_order(): void
    {
        $o = $this->placedOrder('cod');
        $this->ask($o, 'chua_su_dung')->assertUnprocessable()->assertJsonPath('code', 'return_not_allowed');
    }

    public function test_partial_return_refunds_items_value(): void
    {
        $o = $this->completedOrder(2);
        $vid = $o->items()->first()->variant_id;
        $id = $this->ask($o, 'chua_su_dung', 1)->json('data.id');

        $this->actingAs($this->admin)->getJson('/api/v1/admin/returns?status=pending')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/receive", ['lines' => [['variant_id' => $vid, 'sellable_qty' => 1, 'damaged_qty' => 0]]])
            ->assertOk()->assertJsonPath('data.status', 'received');

        $o->refresh();
        $this->assertSame('completed', $o->status->value);
        $this->assertSame('refund_pending', $o->payment_status->value);
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => 100000, 'status' => 'pending']);
        $this->assertSame(4, $this->stockOf($o)['on_hand']);
    }

    public function test_full_return_moves_order_to_returned(): void
    {
        $o = $this->completedOrder(2);
        $vid = $o->items()->first()->variant_id;
        $id = $this->ask($o, 'san_pham_loi', 2)->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/approve")->assertOk();
        $this->assertSame('returning', $o->fresh()->status->value);
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/receive", ['lines' => [['variant_id' => $vid, 'sellable_qty' => 1, 'damaged_qty' => 1]]])->assertOk();

        $this->assertSame('returned', $o->fresh()->status->value);
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => 200000]);
        $this->assertSame(4, $this->stockOf($o)['on_hand']);
    }

    public function test_reject_requires_note(): void
    {
        $o = $this->completedOrder();
        $id = $this->ask($o, 'chua_su_dung')->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/reject", [])->assertUnprocessable()->assertJsonValidationErrors('admin_note');
    }

    /** Rà soát cuối: trả toàn bộ đơn chỉ được nhận hàng một lần, qua trang Trả hàng. */
    public function test_full_customer_return_cannot_be_received_twice_via_order_page(): void
    {
        $o = $this->completedOrder(2);
        $vid = $o->items()->first()->variant_id;
        $id = $this->ask($o, 'san_pham_loi', 2)->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/approve")->assertOk();

        $this->actingAs($this->admin)->getJson("/api/v1/admin/orders/{$o->order_code}")->assertJsonPath('data.actions', []);
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/receive-return", [
            'lines' => [['variant_id' => $vid, 'sellable_qty' => 2, 'damaged_qty' => 0]], 'note' => 'Nhận ở trang đơn',
        ])->assertUnprocessable()->assertJsonPath('code', 'use_return_request');

        $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/receive", ['lines' => [['variant_id' => $vid, 'sellable_qty' => 2, 'damaged_qty' => 0]]])->assertOk();
        $this->assertSame(1, $o->refunds()->count());
        $this->assertSame(5, $this->stockOf($o)['on_hand']);
    }

    /** Rà soát cuối: phần đã trả không được trả lại lần nữa; hai lần trả một phần cộng lại thành trả toàn bộ. */
    public function test_already_returned_quantity_cannot_be_returned_again(): void
    {
        $o = $this->completedOrder(2);
        $vid = $o->items()->first()->variant_id;
        $receive = function (int $qty) use ($o, $vid) {
            $id = $this->ask($o, 'chua_su_dung', $qty)->assertCreated()->json('data.id');
            $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/approve")->assertOk();
            $this->actingAs($this->admin)->postJson("/api/v1/admin/returns/{$id}/receive", ['lines' => [['variant_id' => $vid, 'sellable_qty' => $qty, 'damaged_qty' => 0]]])->assertOk();
        };
        $receive(1);
        $this->ask($o, 'chua_su_dung', 2)->assertUnprocessable()->assertJsonValidationErrors('items');
        $receive(1);

        $this->assertSame('returned', $o->fresh()->status->value);
        $this->assertSame(200000, (int) $o->refunds()->sum('amount'));
        $this->ask($o, 'san_pham_loi', 1)->assertUnprocessable();
    }
}
