<?php

namespace Tests\Feature\Payment;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-08')]
class SepayQrTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    public function test_qr_url_contains_account_order_code_and_total(): void
    {
        $this->configureVietQr();
        $o = $this->onlineOrder('vietqr', ['total_amount' => 215000]);
        $res = $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        $url = $res->json('data.qr_url');
        $this->assertStringStartsWith('https://qr.sepay.vn/img?acc=0123456789&bank=Vietcombank&', $url);
        $this->assertStringContainsString('amount=215000', $url);
        $this->assertStringContainsString('des='.$o->order_code, $url);
        $this->assertSame($o->payment_expires_at->toIso8601String(), $res->json('data.expires_at'));
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'method' => 'vietqr', 'request_id' => $o->order_code, 'status' => 'pending']);
    }

    public function test_opening_qr_twice_reuses_transaction_and_browser_never_confirms(): void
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

    public function test_qr_without_bank_config_is_refused(): void
    {
        config(['services.sepay.bank' => null, 'services.sepay.account_no' => null, 'services.sepay.account_name' => null]);
        $o = $this->onlineOrder('vietqr');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])
            ->assertUnprocessable()->assertJsonPath('code', 'sepay_not_configured');
    }
}
