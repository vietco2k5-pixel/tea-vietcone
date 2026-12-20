<?php

namespace Tests\Feature\Payment;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-08')]
class VietQrTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    public function test_vietqr_url_contains_order_code_and_total(): void
    {
        $this->configureVietQr();
        $o = $this->onlineOrder('vietqr', ['total_amount' => 215000]);
        $res = $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        $url = $res->json('data.qr_url');
        $this->assertStringStartsWith('https://img.vietqr.io/image/970436-0123456789-compact2.png?', $url);
        $this->assertStringContainsString('amount=215000', $url);
        $this->assertStringContainsString('addInfo='.$o->order_code, $url);
        $this->assertSame($o->payment_expires_at->toIso8601String(), $res->json('data.expires_at'));
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'method' => 'vietqr', 'request_id' => $o->order_code, 'status' => 'pending']);
    }

    public function test_vietqr_is_never_auto_confirmed(): void
    {
        $this->configureVietQr();
        $o = $this->onlineOrder('vietqr');
        $u = $this->owner($o);
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        $this->actingAs($u)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        $this->travel(40)->minutes();
        $this->actingAs($u)->getJson("/api/v1/orders/{$o->order_code}")->assertOk()
            ->assertJsonPath('data.payments.0.status', 'pending')->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.status', 'pending_verification');
        $this->assertNull($o->payments()->first()->invalidated_at);
    }

    public function test_vietqr_without_bank_config_is_refused(): void
    {
        config(['services.vietqr' => ['bank_id' => null, 'account_no' => null, 'account_name' => null]]);
        $o = $this->onlineOrder('vietqr');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])
            ->assertUnprocessable()->assertJsonPath('code', 'vietqr_not_configured');
    }
}
