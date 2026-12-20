<?php

namespace Tests\Unit;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\InvalidOrderTransition;
use App\Domain\Order\Order;
use App\Domain\Order\OrderWorkflow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-15')]
class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function order(OrderStatus $status): Order
    {
        return Order::factory()->create(['status' => $status]);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $o = $this->order(OrderStatus::Shipping);
        $this->expectException(InvalidOrderTransition::class);
        app(OrderWorkflow::class)->transition($o, OrderStatus::Confirmed, null);
    }

    public function test_transition_writes_history(): void
    {
        $admin = User::factory()->admin()->create();
        $o = $this->order(OrderStatus::PendingConfirmation);
        $o = app(OrderWorkflow::class)->transition($o, OrderStatus::Confirmed, $admin, 'Đã gọi xác nhận');

        $this->assertSame(OrderStatus::Confirmed, $o->status);
        $this->assertNotNull($o->confirmed_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $o->id, 'from_status' => 'pending_confirmation', 'to_status' => 'confirmed', 'actor_id' => $admin->id, 'note' => 'Đã gọi xác nhận',
        ]);
    }

    public function test_every_status_has_vietnamese_label(): void
    {
        $this->assertCount(11, OrderStatus::cases());
        foreach (OrderStatus::cases() as $s) {
            $this->assertNotSame('', $s->label());
        }
    }
}
