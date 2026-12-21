<?php

namespace App\Domain\Payment\Sepay;

use App\Domain\Order\Order;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Refund;
use App\Domain\Payment\RefundService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Xử lý một giao dịch ngân hàng SePay báo về, dùng chung cho webhook và cho đồng bộ qua API (khi webhook không đến).
 * Gọi lại nhiều lần với cùng giao dịch là an toàn: tiền vào dựa trên mã tham chiếu, tiền ra dựa trên trạng thái khoản hoàn.
 */
class SepayTransactionHandler
{
    public function __construct(private SepayGateway $sepay, private PaymentService $payments, private RefundService $refunds) {}

    /**
     * @param  array{id:int|string|null, type:string, amount:int, reference:string, code:?string, content:string, description:string}  $tx
     * @param  array<string,mixed>  $raw
     */
    public function handle(array $tx, string $source, array $raw = []): string
    {
        $code = $this->sepay->orderCodeFrom(['code' => $tx['code'], 'content' => $tx['content'], 'description' => $tx['description']]);
        $reference = mb_substr($tx['reference'] !== '' ? $tx['reference'] : 'SEPAY'.$tx['id'], 0, 64);
        if ($source === 'api' && SepayTransaction::query()->where('reference_code', $reference)->where('outcome', '!=', 'error')->exists()) {
            return 'duplicate'; // đã xử lý (qua webhook hoặc lần đồng bộ trước)
        }
        try {
            $outcome = $this->process($tx, $code, $reference, $raw + ['source' => 'sepay_'.$source]);
        } catch (Throwable $e) {
            Log::error('SePay: lỗi xử lý giao dịch', ['id' => $tx['id'], 'order' => $code, 'error' => $e->getMessage()]);
            $outcome = 'error';
        }
        if ($outcome !== 'duplicate' || $source === 'webhook') {
            SepayTransaction::query()->create([
                'sepay_id' => is_numeric($tx['id']) ? (int) $tx['id'] : null, 'source' => $source, 'transfer_type' => $tx['type'],
                'amount' => $tx['amount'], 'order_code' => $code, 'reference_code' => $reference,
                'content' => mb_substr($tx['content'], 0, 255), 'outcome' => $outcome, 'created_at' => now(),
            ]);
        }
        if ($outcome === 'error') {
            throw $e; // để webhook trả lỗi và SePay gửi lại
        }

        return $outcome;
    }

    private function process(array $tx, ?string $code, string $reference, array $raw): string
    {
        $order = $code ? Order::query()->where('order_code', $code)->first() : null;
        if ($tx['type'] === 'out') {
            return $order ? $this->refundSent($order, $tx['amount'], $reference) : 'out_ignored';
        }
        if (! $order) {
            Log::info('SePay: tiền về không chứa mã đơn hợp lệ', ['id' => $tx['id'], 'code' => $code]);

            return 'no_order';
        }

        return $this->payments->recordBankTransfer($order, $tx['amount'], $reference, $raw);
    }

    /** Tiền ra có nội dung "HOAN <mã đơn>" đúng số tiền một khoản hoàn đang chờ: tự đánh dấu đã hoàn. */
    private function refundSent(Order $order, int $amount, string $reference): string
    {
        $refund = Refund::query()->where('order_id', $order->id)->whereIn('status', ['pending', 'processing'])
            ->where('amount', $amount)->orderBy('id')->first();
        if (! $refund) {
            return 'out_ignored';
        }
        $this->refunds->complete($refund, null, $reference, 'Tự xác nhận: SePay báo tiền ra từ tài khoản cửa hàng.');

        return 'refund_completed';
    }

    /** Chuẩn hóa thân webhook SePay. */
    public static function fromWebhook(array $b): array
    {
        return [
            'id' => $b['id'] ?? null, 'type' => (string) ($b['transferType'] ?? ''), 'amount' => (int) round((float) ($b['transferAmount'] ?? 0)),
            'reference' => trim((string) ($b['referenceCode'] ?? '')), 'code' => isset($b['code']) ? (string) $b['code'] : null,
            'content' => (string) ($b['content'] ?? ''), 'description' => (string) ($b['description'] ?? ''),
        ];
    }

    /** Chuẩn hóa một giao dịch của API userapi/transactions/list (số tiền dạng chuỗi "150000.00"). */
    public static function fromApi(array $t): array
    {
        $in = (int) round((float) ($t['amount_in'] ?? 0));
        $out = (int) round((float) ($t['amount_out'] ?? 0));

        return [
            'id' => $t['id'] ?? null, 'type' => $in > 0 ? 'in' : 'out', 'amount' => $in > 0 ? $in : $out,
            'reference' => trim((string) ($t['reference_number'] ?? '')), 'code' => isset($t['code']) && $t['code'] !== '' ? (string) $t['code'] : null,
            'content' => (string) ($t['transaction_content'] ?? ''), 'description' => '',
        ];
    }
}
