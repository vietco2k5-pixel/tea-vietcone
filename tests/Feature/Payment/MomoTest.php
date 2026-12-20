<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\Gateways\MomoGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** UC-07; PAY-09, PAY-10, PAY-16 — MoMo sandbox (Http::fake, không gọi mạng thật). */
#[Group('FR-08')]
class MomoTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    private const ACCESS = 'test-access';

    private const SECRET = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['momo.endpoint' => 'https://test-payment.momo.vn', 'momo.partner_code' => 'MOMOTEST',
            'momo.access_key' => self::ACCESS, 'momo.secret_key' => self::SECRET, 'app.url' => 'https://shop.test']);
    }

    private function sign(string $raw): string
    {
        return hash_hmac('sha256', $raw, self::SECRET);
    }

    /** @return array<string,mixed> */
    private function ipn(string $orderId, int $amount, int $resultCode = 0, string $transId = '4088878653'): array
    {
        $b = ['partnerCode' => 'MOMOTEST', 'orderId' => $orderId, 'requestId' => $orderId, 'amount' => $amount, 'orderInfo' => 'Thanh toan',
            'orderType' => 'momo_wallet', 'transId' => $transId, 'resultCode' => $resultCode, 'message' => 'Successful.', 'payType' => 'qr',
            'responseTime' => 1766540000000, 'extraData' => ''];
        $raw = 'accessKey='.self::ACCESS.'&amount='.$b['amount'].'&extraData='.$b['extraData'].'&message='.$b['message'].'&orderId='.$b['orderId']
            .'&orderInfo='.$b['orderInfo'].'&orderType='.$b['orderType'].'&partnerCode='.$b['partnerCode'].'&payType='.$b['payType']
            .'&requestId='.$b['requestId'].'&responseTime='.$b['responseTime'].'&resultCode='.$b['resultCode'].'&transId='.$b['transId'];
        $b['signature'] = $this->sign($raw);

        return $b;
    }

    public function test_create_sends_correct_signature(): void
    {
        Http::fake(['test-payment.momo.vn/v2/gateway/api/create' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay/abc'])]);
        $o = $this->onlineOrder('momo', ['total_amount' => 215000]);

        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'momo'])
            ->assertOk()->assertJsonPath('data.pay_url', 'https://test-payment.momo.vn/pay/abc');

        Http::assertSent(function (Request $r) use ($o) {
            $d = $r->data();
            $raw = 'accessKey='.self::ACCESS.'&amount=215000&extraData=&ipnUrl=https://shop.test/payments/momo/ipn&orderId='.$o->order_code.'-1'
                .'&orderInfo='.$d['orderInfo'].'&partnerCode=MOMOTEST&redirectUrl=https://shop.test/payments/momo/return&requestId='.$o->order_code.'-1'
                .'&requestType=captureWallet';

            return $d['signature'] === $this->sign($raw) && $d['orderId'] === $o->order_code.'-1' && $d['amount'] === 215000;
        });
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'request_id' => $o->order_code.'-1', 'status' => 'pending']);
    }

    public function test_gateway_error_leaves_no_live_payment(): void
    {
        Http::fake(['*' => Http::response(['resultCode' => 13, 'message' => 'Lỗi xác thực'])]);
        $o = $this->onlineOrder('momo');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'momo'])
            ->assertUnprocessable()->assertJsonPath('code', 'momo_unavailable');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_duplicate_ipn_is_recorded_once(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);
        $body = $this->ipn($p->request_id, $o->total_amount);

        $this->postJson('/payments/momo/ipn', $body)->assertNoContent();
        $this->postJson('/payments/momo/ipn', $body)->assertNoContent();

        $o->refresh();
        $this->assertSame(OrderStatus::PendingConfirmation, $o->status);
        $this->assertSame(PaymentStatus::Paid, $o->payment_status);
        $this->assertSame(1, $o->histories()->where('to_status', 'pending_confirmation')->count());
    }

    #[Group('security')]
    public function test_momo_ipn_rejects_non_scalar_fields(): void
    {
        foreach (['orderId', 'amount', 'resultCode', 'transId'] as $field) {
            $b = $this->ipn('DH-KHONGCO-1', 100000);
            $b[$field] = ['x'];
            $this->postJson('/payments/momo/ipn', $b)->assertStatus(400);
        }
    }

    public function test_ipn_with_bad_signature_is_rejected(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);
        $body = $this->ipn($p->request_id, $o->total_amount);
        $body['amount'] = 1000;

        $this->postJson('/payments/momo/ipn', $body)->assertStatus(400);
        $this->assertSame('pending', $p->fresh()->status->value);
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_ipn_amount_mismatch_goes_to_reconciliation(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);
        $this->postJson('/payments/momo/ipn', $this->ipn($p->request_id, $o->total_amount - 5000))->assertNoContent();

        $this->assertSame(OrderStatus::PendingVerification, $o->fresh()->status);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'amount_mismatch']);
    }

    public function test_failed_ipn_invalidates_payment(): void
    {
        $o = $this->onlineOrder('momo', ['payment_status' => 'pending']);
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);
        $this->postJson('/payments/momo/ipn', $this->ipn($p->request_id, $o->total_amount, 1006))->assertNoContent();

        $this->assertNotNull($p->fresh()->invalidated_at);
        $this->assertSame('cancelled', $p->fresh()->status->value);
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_pay09_return_url_does_not_trust_browser_params(): void
    {
        Http::fake(['test-payment.momo.vn/v2/gateway/api/query' => Http::response(['resultCode' => 1000, 'amount' => 215000, 'transId' => 0])]);
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);

        $this->get("/payments/momo/return?orderId={$p->request_id}&resultCode=0&amount={$o->total_amount}&transId=1")
            ->assertRedirect("/tai-khoan/don-hang/{$o->order_code}?thanh-toan=1");

        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        $this->assertSame('pending', $p->fresh()->status->value);
    }

    public function test_return_url_records_success_confirmed_by_query(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);
        Http::fake(['test-payment.momo.vn/v2/gateway/api/query' => Http::response(['resultCode' => 0, 'amount' => $o->total_amount, 'transId' => 999])]);

        $this->get("/payments/momo/return?orderId={$p->request_id}")->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $o->fresh()->payment_status);
    }

    public function test_query_timeout_is_unknown_not_failed(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o, ['request_id' => $o->order_code.'-1']);

        $this->assertSame('unknown', app(MomoGateway::class)->query($p)->state);
    }
}
