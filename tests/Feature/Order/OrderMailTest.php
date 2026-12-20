<?php

namespace Tests\Feature\Order;

use App\Models\User;
use App\Notifications\OrderPlacedVi;
use App\Notifications\OrderStatusChangedVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-09')]
class OrderMailTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
    }

    public function test_placing_and_confirming_send_mails(): void
    {
        Notification::fake();
        $o = $this->placedOrder('cod');
        Notification::assertSentTo($o->user, OrderPlacedVi::class);

        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/orders/{$o->order_code}/confirm")->assertOk();
        Notification::assertSentTo($o->user, OrderStatusChangedVi::class, fn ($n) => $n->status->value === 'confirmed');
    }

    public function test_mail_failure_does_not_break_order(): void
    {
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5);
        $this->fillCart($u, [$v->id => 1]);
        $this->placeOrder($u, [$v->id], 'cod', 115000)->assertCreated();
        $this->assertDatabaseCount('orders', 1);
    }
}
