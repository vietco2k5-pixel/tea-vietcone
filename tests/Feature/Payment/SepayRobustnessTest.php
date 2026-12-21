<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Payment\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * SePay đã nhận tiền mà web không ghi nhận: webhook kiểu HMAC hay form vẫn được nhận, web tự hỏi API SePay khi webhook
 * không đến, chuyển trùng thì tự sinh khoản trả lại, tiền ra "HOAN <mã đơn>" tự xác nhận đã hoàn.
 */
#[Group('FR-08')]
#[Group('FR-26')]
class SepayRobustnessTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureVietQr();
        config(['services.sepay.api_key' => '', 'services.sepay.webhook_secret' => 'bi-mat-hmac', 'services.sepay.api_token' => 'token-sepay',
            'services.sepay.api_url' => 'https://my.sepay.vn/userapi', 'shop.cron_token' => 'cron-thu']);
    }

    private function issued(): Order
    {
        $o = $this->onlineOrder('vietqr');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();

        return $o;
    }

    private function body(Order $o, array $over = []): array
    {
        return $over + ['id' => 5001, 'gateway' => 'MBBank', 'transactionDate' => '2026-12-21 09:00:00', 'accountNumber' => '0123456789',
            'code' => null, 'content' => 'NGUYEN VAN A chuyen tien '.$o->order_code, 'transferType' => 'in', 'description' => '',
            'transferAmount' => $o->total_amount, 'accumulated' => 0, 'referenceCode' => 'FT26355001'];
    }

    private function signed(string $raw, ?int $ts = null, string $secret = 'bi-mat-hmac'): array
    {
        $ts ??= time();

        return ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SEPAY_TIMESTAMP' => (string) $ts,
            'HTTP_X_SEPAY_SIGNATURE' => 'sha256='.hash_hmac('sha256', $ts.'.'.$raw, $secret)];
    }

    public function test_hmac_signed_webhook_marks_order_paid(): void
    {
        $o = $this->issued();
        $raw = json_encode($this->body($o));
        $this->call('POST', '/webhooks/sepay', [], [], [], $this->signed($raw), $raw)->assertOk()->assertExactJson(['success' => true]);

        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
        $this->assertDatabaseHas('sepay_transactions', ['order_code' => $o->order_code, 'source' => 'webhook', 'outcome' => 'paid']);
    }

    /** Đúng thân webhook ACB/VA mà SePay đã gửi thật (code null, mã đơn nằm giữa nội dung "QR - <mã> GD ..."). */
    public function test_real_acb_va_payload_matches_order(): void
    {
        config(['services.sepay.api_key' => 'Vietcone']);
        $o = $this->issued();
        $o->update(['total_amount' => 45000]);
        $o->payments()->update(['expected_amount' => 45000]);
        $this->withHeaders(['Authorization' => 'Apikey Vietcone'])->postJson('/webhooks/sepay', [
            'gateway' => 'ACB', 'transactionDate' => '2026-12-21 12:40:46', 'accountNumber' => '322048', 'subAccount' => 'LOCSPAY000343457', 'code' => null,
            'content' => 'QR - '.$o->order_code.' GD 6355ICBVC2EHDB76 211226-12:40:46', 'transferType' => 'in',
            'description' => 'BankAPINotify QR - '.$o->order_code.' GD 6355ICBVC2EHDB76 211226-12:40:46',
            'transferAmount' => 45000, 'referenceCode' => '2604', 'accumulated' => 0, 'id' => 109237827,
        ])->assertOk()->assertExactJson(['success' => true]);

        $this->assertSame('paid', $o->fresh()->payment_status->value);
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    public function test_bad_or_stale_hmac_is_rejected(): void
    {
        $o = $this->issued();
        $raw = json_encode($this->body($o));
        $this->call('POST', '/webhooks/sepay', [], [], [], $this->signed($raw, secret: 'sai'), $raw)->assertUnauthorized();
        $this->call('POST', '/webhooks/sepay', [], [], [], $this->signed($raw, time() - 900), $raw)->assertUnauthorized();
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_form_encoded_webhook_with_api_key_is_accepted(): void
    {
        config(['services.sepay.api_key' => 'khoa-thu']);
        $o = $this->issued();
        $this->withHeaders(['Authorization' => 'Apikey khoa-thu'])->post('/webhooks/sepay', $this->body($o, ['transferAmount' => (string) $o->total_amount]))
            ->assertOk()->assertExactJson(['success' => true]);
        $this->assertSame('paid', $o->fresh()->payment_status->value);
    }

    public function test_paying_qr_twice_creates_duplicate_refund_and_refund_transfer_completes_it(): void
    {
        config(['services.sepay.api_key' => 'khoa-thu']);
        $o = $this->issued();
        $hook = fn (array $b) => $this->withHeaders(['Authorization' => 'Apikey khoa-thu'])->postJson('/webhooks/sepay', $b)->assertOk();
        $hook($this->body($o));
        $hook($this->body($o, ['id' => 5002, 'referenceCode' => 'FT26355002']));

        $refund = Refund::query()->sole();
        $this->assertSame('duplicate', $refund->kind);
        $this->assertSame('paid', $o->fresh()->payment_status->value);
        // Quản trị viên chuyển trả với nội dung "HOAN <mã đơn>": SePay báo tiền ra, web tự đánh dấu đã hoàn.
        $hook($this->body($o, ['id' => 5003, 'transferType' => 'out', 'content' => 'HOAN '.$o->order_code, 'referenceCode' => 'FT26355003']));
        $this->assertSame('completed', $refund->fresh()->status);
        $this->assertStringContainsString('FT26355003', $refund->fresh()->note);
        $this->assertSame('paid', $o->fresh()->payment_status->value); // trả lại tiền trùng không làm đơn thành "đã hoàn"
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    public function test_out_transfer_with_other_amount_does_not_complete_refund(): void
    {
        config(['services.sepay.api_key' => 'khoa-thu']);
        $o = $this->onlineOrder('vietqr', ['status' => 'cancelled', 'payment_status' => 'refund_pending']);
        Refund::query()->create(['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending', 'reason' => 'x']);
        $this->withHeaders(['Authorization' => 'Apikey khoa-thu'])->postJson('/webhooks/sepay',
            $this->body($o, ['transferType' => 'out', 'content' => 'HOAN '.$o->order_code, 'transferAmount' => 1000]))->assertOk();
        $this->assertSame('pending', Refund::query()->sole()->status);
    }

    private function fakeApi(Order $o, array $extra = []): void
    {
        Http::fake(['my.sepay.vn/*' => Http::response(['status' => 200, 'error' => null, 'messages' => ['success' => true], 'transactions' => array_merge($extra, [[
            'id' => '7001', 'bank_brand_name' => 'MBBank', 'account_number' => '0123456789', 'transaction_date' => '2026-12-21 09:00:00',
            'amount_out' => '0.00', 'amount_in' => $o->total_amount.'.00', 'accumulated' => '0.00',
            'transaction_content' => 'MBVCB.1 '.$o->order_code.' chuyen khoan', 'reference_number' => 'FT26355777', 'code' => null, 'sub_account' => null,
        ]])])]);
    }

    public function test_payment_page_check_confirms_via_sepay_api_when_webhook_missing(): void
    {
        $o = $this->issued();
        $this->fakeApi($o, [['id' => '7000', 'amount_in' => '50000.00', 'amount_out' => '0.00', 'transaction_content' => 'tien an trua', 'reference_number' => 'X1']]);

        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments/check")->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')->assertJsonPath('data.status', 'pending_confirmation');
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer token-sepay') && str_contains($r->url(), '/userapi/transactions/list')
            && str_contains($r->url(), 'account_number=0123456789'));
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'status' => 'succeeded', 'transaction_code' => 'FT26355777']);
        $this->assertDatabaseHas('sepay_transactions', ['source' => 'api', 'outcome' => 'paid']);
        $this->assertDatabaseCount('sepay_transactions', 1); // giao dịch không mang mã đơn bị bỏ qua

        // Webhook đến muộn cho cùng giao dịch: không ghi nhận lần hai, không tạo hoàn tiền.
        config(['services.sepay.api_key' => 'khoa-thu']);
        $this->withHeaders(['Authorization' => 'Apikey khoa-thu'])->postJson('/webhooks/sepay', $this->body($o, ['referenceCode' => 'FT26355777']))->assertOk();
        $this->assertSame(1, $o->payments()->where('status', 'succeeded')->count());
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_check_is_owner_only_and_skips_api_when_not_configured(): void
    {
        $o = $this->issued();
        $this->actingAs(User::factory()->create())->postJson("/api/v1/orders/{$o->order_code}/payments/check")->assertNotFound();
        config(['services.sepay.api_token' => '']);
        Http::fake();
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments/check")->assertOk()->assertJsonPath('data.status', 'pending_payment');
        Http::assertNothingSent();
    }

    public function test_cron_syncs_before_expiring_so_paid_order_is_not_sent_to_reconciliation(): void
    {
        $o = $this->issued();
        $o->update(['payment_expires_at' => now()->subMinute()]);
        $this->fakeApi($o);
        $this->get('/cron/payments/expire?token=cron-thu')->assertOk()->assertJsonPath('sepay_sync.handled.paid', 1);

        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
        $this->assertDatabaseCount('payment_reconciliations', 0);
    }

    public function test_admin_sees_sepay_log_and_can_sync(): void
    {
        $o = $this->issued();
        $this->fakeApi($o);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/api/v1/admin/sepay/sync')->assertOk()->assertJsonPath('data.handled.paid', 1);
        $this->actingAs($admin)->getJson('/api/v1/admin/sepay')->assertOk()
            ->assertJsonPath('config.api', true)->assertJsonPath('config.webhook', true)
            ->assertJsonPath('data.0.order_code', $o->order_code)->assertJsonPath('data.0.outcome_label', 'Ghi nhận thanh toán');
        $this->actingAs($o->user)->getJson('/api/v1/admin/sepay')->assertForbidden();
    }

    public function test_sepay_api_error_is_reported_not_crashing(): void
    {
        $this->issued();
        Http::fake(['my.sepay.vn/*' => Http::response(['error' => 'unauthorized'], 401)]);
        $this->actingAs(User::factory()->admin()->create())->postJson('/api/v1/admin/sepay/sync')->assertStatus(502);
    }
}
