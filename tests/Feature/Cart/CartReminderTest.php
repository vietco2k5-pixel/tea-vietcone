<?php

namespace Tests\Feature\Cart;

use App\Domain\Cart\CartItem;
use App\Domain\Cart\CleanAbandonedCarts;
use App\Models\User;
use App\Notifications\CartReminderVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** Nhắc giỏ bỏ quên sau 7 ngày, tự xóa sau 3 ngày kể từ lúc nhắc. */
#[Group('FR-06')]
class CartReminderTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $user;

    private int $variantId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 08:00:00');
        $this->user = User::factory()->create();
        $this->variantId = $this->stockedVariant(10)->id;
        $this->setCart(2);
    }

    private function setCart(int $quantity): void
    {
        $this->actingAs($this->user)->putJson("/api/v1/cart/items/{$this->variantId}", ['quantity' => $quantity])->assertOk();
    }

    private function clean(): array
    {
        return app(CleanAbandonedCarts::class)->run();
    }

    public function test_reminds_once_after_seven_days_then_removes_three_days_later(): void
    {
        Notification::fake();
        $this->travelTo('2026-12-08 07:59:00');
        $this->assertSame(['reminded' => 0, 'removed' => 0], $this->clean());

        $this->travelTo('2026-12-08 08:00:00');
        $this->assertSame(['reminded' => 1, 'removed' => 0], $this->clean());
        $this->assertSame(['reminded' => 0, 'removed' => 0], $this->clean());
        Notification::assertSentToTimes($this->user, CartReminderVi::class, 1);

        $this->travelTo('2026-12-11 07:59:00');
        $this->assertSame(0, $this->clean()['removed']);
        $this->travelTo('2026-12-11 08:00:00');
        $this->assertSame(1, $this->clean()['removed']);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_touching_the_cart_after_reminder_restarts_the_clock(): void
    {
        Notification::fake();
        $this->travelTo('2026-12-08 08:00:00');
        $this->clean();
        $this->travelTo('2026-12-10 08:00:00');
        $this->setCart(2); // cùng số lượng vẫn tính là khách còn quan tâm

        $this->travelTo('2026-12-12 08:00:00');
        $this->assertSame(['reminded' => 0, 'removed' => 0], $this->clean());
        $this->travelTo('2026-12-17 08:00:00');
        $this->assertSame(1, $this->clean()['reminded']);
    }

    public function test_very_old_cart_is_never_removed_without_a_reminder(): void
    {
        Notification::fake();
        $this->travelTo('2027-03-01 08:00:00');
        $this->assertSame(['reminded' => 1, 'removed' => 0], $this->clean());
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_failed_mail_is_retried_and_not_counted_as_reminded(): void
    {
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP down'));
        $this->travelTo('2026-12-08 08:00:00');
        $this->assertSame(0, $this->clean()['reminded']);
        $this->assertNull(CartItem::query()->sole()->reminded_at);
    }

    public function test_locked_user_gets_no_mail(): void
    {
        Notification::fake();
        $this->user->forceFill(['status' => 'locked'])->save();
        $this->travelTo('2026-12-08 08:00:00');
        $this->assertSame(0, $this->clean()['reminded']);
        Notification::assertNothingSent();
    }

    public function test_mail_lists_items_and_removal_date(): void
    {
        $item = CartItem::query()->with('variant.product')->sole();
        $html = (string) (new CartReminderVi(collect([$item]), now()->addDays(3)))->toMail($this->user)->render();
        $this->assertStringContainsString(e($item->variant->product->name), $html);
        $this->assertStringContainsString('× 2', $html);
        $this->assertStringContainsString('08:00 04/12/2026', $html);
        $this->assertStringContainsString(url('/gio-hang'), $html);
    }

    public function test_cron_endpoint_cleans_carts(): void
    {
        Notification::fake();
        config(['shop.cron_token' => 'bi-mat']);
        $this->travelTo('2026-12-08 08:00:00');
        $this->get('/cron/payments/expire?token=bi-mat')->assertOk()->assertJsonPath('carts.reminded', 1);
    }
}
