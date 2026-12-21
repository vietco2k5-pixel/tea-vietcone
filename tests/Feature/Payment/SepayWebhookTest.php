<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\CancellationRequest;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Webhook SePay: xác thực API Key, tìm mã đơn trong nội dung chuyển khoản, ghi nhận đúng một lần. */
#[Group('FR-08')]
#[Group('FR-26')]
class SepayWebhookTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureVietQr();
        config(['services.sepay.api_key' => 'khoa-sepay-thu']);
    }

    private function issued(array $attrs = []): Order
    {
        $o = $this->onlineOrder('vietqr', $attrs);
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();

        return $o;
    }

    private function hook(array $body = [], ?string $auth = 'Apikey khoa-sepay-thu'): TestResponse
    {
        $body += ['id' => 92704, 'gateway' => 'Vietcombank', 'transactionDate' => '2026-12-24 10:05:00', 'accountNumber' => '0123456789',
            'subAccount' => '', 'code' => null, 'transferType' => 'in', 'description' => '', 'accumulated' => 0, 'referenceCode' => 'FT26358001'];

        return $this->withHeaders($auth === null ? [] : ['Authorization' => $auth])->postJson('/webhooks/sepay', $body);
    }

    public function test_matching_transfer_marks_order_paid(): void
    {
        $o = $this->issued();
        $this->hook(['content' => 'MBVCB.123 '.strtolower($o->order_code).' thanh toan', 'transferAmount' => $o->total_amount])
            ->assertOk()->assertExactJson(['success' => true]);

        $o->refresh();
        $this->assertSame(OrderStatus::Confirmed, $o->status);
        $this->assertSame('paid', $o->payment_status->value);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'status' => 'succeeded', 'transaction_code' => 'FT26358001', 'received_amount' => $o->total_amount]);
    }

    public function test_paid_order_is_auto_confirmed_with_history(): void
    {
        $o = $this->issued();
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame(['pending_confirmation', 'confirmed'], $o->histories()->orderBy('id')->pluck('to_status')->map(fn ($s) => $s->value ?? $s)->all());
        $this->assertSame('Tự xác nhận: đã nhận đủ tiền thanh toán', $o->histories()->where('to_status', 'confirmed')->value('note'));
        $this->assertNotNull($o->fresh()->confirmed_at);
    }

    public function test_paid_order_with_pending_cancel_request_waits_for_admin(): void
    {
        $o = $this->issued();
        CancellationRequest::query()->create(['order_id' => $o->id, 'user_id' => $o->user_id, 'reason' => 'x', 'status' => 'pending']);
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    public function test_auto_confirm_can_be_turned_off(): void
    {
        config(['shop.auto_confirm_paid' => false]);
        $o = $this->issued();
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    public function test_wrong_or_missing_api_key_is_rejected(): void
    {
        $o = $this->issued();
        $body = ['content' => $o->order_code, 'transferAmount' => $o->total_amount];
        $this->hook($body, 'Apikey sai')->assertUnauthorized();
        $this->hook($body, null)->assertUnauthorized();
        $this->hook($body, 'Bearer khoa-sepay-thu')->assertUnauthorized();
        config(['services.sepay.api_key' => '']);
        $this->hook($body, 'Apikey ')->assertUnauthorized();
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_replayed_webhook_is_recorded_once(): void
    {
        $o = $this->issued();
        $body = ['content' => $o->order_code, 'transferAmount' => $o->total_amount];
        $this->hook($body)->assertOk();
        $this->hook($body)->assertOk()->assertExactJson(['success' => true]);

        $this->assertSame(1, $o->payments()->where('status', 'succeeded')->count());
        $this->assertDatabaseCount('payment_reconciliations', 0);
        $this->assertSame(1, $o->histories()->where('to_status', 'pending_confirmation')->count());
    }

    public function test_amount_mismatch_goes_to_reconciliation(): void
    {
        $o = $this->issued();
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount - 5000])->assertOk();

        $this->assertSame(OrderStatus::PendingVerification, $o->fresh()->status);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'amount_mismatch', 'reference_code' => 'FT26358001']);
    }

    public function test_money_after_cancel_creates_refund(): void
    {
        $o = $this->issued();
        $o->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $o->payments()->update(['status' => 'cancelled', 'invalidated_at' => now()]);
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'kind' => 'order', 'amount' => $o->total_amount, 'status' => 'pending']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status->value);
    }

    public function test_transfer_before_opening_qr_still_matches(): void
    {
        $o = $this->onlineOrder('vietqr');
        $this->hook(['content' => 'chuyen tien '.$o->order_code, 'transferAmount' => $o->total_amount, 'referenceCode' => ''])->assertOk();

        $this->assertSame(OrderStatus::Confirmed, $o->fresh()->status);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'method' => 'vietqr', 'status' => 'succeeded', 'transaction_code' => 'SEPAY92704']);
    }

    public function test_second_transfer_for_paid_order_creates_duplicate_refund(): void
    {
        $o = $this->issued();
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();
        $this->hook(['id' => 92705, 'content' => $o->order_code, 'transferAmount' => $o->total_amount, 'referenceCode' => 'FT26358002'])->assertOk();

        $this->assertSame(1, $o->payments()->where('status', 'succeeded')->count());
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'kind' => 'duplicate', 'amount' => $o->total_amount, 'source_reference' => 'FT26358002', 'status' => 'pending']);
        $this->assertSame('paid', $o->fresh()->payment_status->value); // đơn vẫn đã thanh toán
        // SePay gửi lại webhook trùng không tạo thêm khoản hoàn
        $this->hook(['id' => 92705, 'content' => $o->order_code, 'transferAmount' => $o->total_amount, 'referenceCode' => 'FT26358002'])->assertOk();
        $this->assertSame(1, $o->refunds()->count());
    }

    public function test_transfer_to_cod_order_is_flagged_not_paid(): void
    {
        $o = $this->onlineOrder('cod', ['status' => 'pending_confirmation', 'payment_expires_at' => null]);
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame('unpaid', $o->fresh()->payment_status->value);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'unexpected_transfer']);
    }

    public function test_irrelevant_events_are_acknowledged_without_changes(): void
    {
        $o = $this->issued();
        $this->hook(['content' => $o->order_code, 'transferAmount' => $o->total_amount, 'transferType' => 'out'])->assertOk()->assertExactJson(['success' => true]);
        $this->hook(['content' => 'chuyen tien an trua', 'transferAmount' => 50000])->assertOk()->assertExactJson(['success' => true]);
        $this->hook(['content' => 'CV991231ZZZZ', 'transferAmount' => 50000])->assertOk();
        $this->hook(['content' => ['x'], 'transferAmount' => 1])->assertUnprocessable();

        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        $this->assertDatabaseCount('payment_reconciliations', 0);
    }

    public function test_code_field_from_sepay_prefix_is_used(): void
    {
        $o = $this->issued();
        $this->hook(['code' => $o->order_code, 'content' => 'IBFT khong ro noi dung', 'transferAmount' => $o->total_amount])->assertOk();

        $this->assertSame(OrderStatus::Confirmed, $o->fresh()->status);
    }
}
