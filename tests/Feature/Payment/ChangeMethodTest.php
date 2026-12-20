<?php

namespace Tests\Feature\Payment;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** UC-26; PAY-04, PAY-05, PAY-07, PAY-08 */
#[Group('FR-23')]
class ChangeMethodTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    public function test_pay08_vietqr_cannot_change_method_after_issued(): void
    {
        $this->configureVietQr();
        $o = $this->onlineOrder('vietqr');
        $u = $this->owner($o);
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'cod'])
            ->assertUnprocessable()->assertJsonPath('code', 'vietqr_issued');
        $this->assertSame('vietqr', $o->fresh()->payment_method->value);
    }

    public function test_cod_to_vietqr_sets_deadline_once(): void
    {
        Carbon::setTestNow('2026-12-24 09:00:00');
        $o = $this->onlineOrder('cod', ['status' => 'pending_confirmation', 'payment_started_at' => null, 'payment_expires_at' => null]);
        $u = $this->owner($o);

        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'vietqr'])
            ->assertOk()->assertJsonPath('data.status', 'pending_payment')->assertJsonPath('data.payment_method', 'vietqr');
        $this->assertSame('2026-12-24 09:30:00', $o->fresh()->payment_expires_at->format('Y-m-d H:i:s'));

        Carbon::setTestNow('2026-12-24 09:10:00');
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'cod'])
            ->assertOk()->assertJsonPath('data.status', 'pending_confirmation');
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'vietqr'])
            ->assertOk()->assertJsonPath('data.status', 'pending_payment');
        $this->assertSame('2026-12-24 09:30:00', $o->fresh()->payment_expires_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('payment_method_histories', 3);
    }

    public function test_pay04_retry_does_not_extend_deadline(): void
    {
        $this->configureVietQr();
        Carbon::setTestNow('2026-12-24 09:00:00');
        $o = $this->onlineOrder('momo');
        $this->payment($o, ['status' => 'failed', 'invalidated_at' => now()]);
        $u = $this->owner($o);

        Carbon::setTestNow('2026-12-24 09:20:00');
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'vietqr'])->assertOk();
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk()
            ->assertJsonPath('data.expires_at', '2026-12-24T09:30:00+07:00');
    }

    public function test_pay07_legacy_momo_alive_blocks_change(): void
    {
        $o = $this->onlineOrder('momo');
        $this->payment($o, ['status' => 'pending']);
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'cod'])
            ->assertUnprocessable()->assertJsonPath('code', 'payment_in_progress');
    }

    public function test_paid_or_expired_order_cannot_change(): void
    {
        $paid = $this->onlineOrder('momo', ['status' => 'pending_confirmation', 'payment_status' => 'paid']);
        $this->actingAs($this->owner($paid))->postJson("/api/v1/orders/{$paid->order_code}/payment-method", ['method' => 'cod'])
            ->assertUnprocessable()->assertJsonPath('code', 'payment_not_allowed');

        $expired = $this->onlineOrder('momo', ['payment_expires_at' => now()->subMinute()]);
        $this->actingAs($this->owner($expired))->postJson("/api/v1/orders/{$expired->order_code}/payment-method", ['method' => 'vietqr'])
            ->assertUnprocessable()->assertJsonPath('code', 'payment_expired');
    }
}
