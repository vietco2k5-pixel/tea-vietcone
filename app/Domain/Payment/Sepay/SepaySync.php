<?php

namespace App\Domain\Payment\Sepay;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hỏi SePay lịch sử giao dịch gần đây (API Token) rồi xử lý như webhook. Đây là đường dự phòng khi webhook
 * không đến được web (sai URL, sai khóa, bật "bỏ qua giao dịch không có code"...): khách vẫn được xác nhận
 * vài giây sau khi chuyển khoản. Dữ liệu lấy từ máy chủ SePay bằng token bí mật nên vẫn đáng tin (PAY-09).
 */
class SepaySync
{
    public function __construct(private SepayTransactionHandler $handler) {}

    public function enabled(): bool
    {
        return ! empty(config('services.sepay.api_token'));
    }

    /**
     * @param  bool  $throttle  true: bỏ qua nếu vừa hỏi trong 10 giây (SePay giới hạn 2 yêu cầu/giây; khách mở nhiều trang cùng lúc).
     * @return array{checked:int, handled:array<string,int>}|null null khi chưa cấu hình, đang bị giới hạn hoặc SePay lỗi.
     */
    public function run(bool $throttle = true): ?array
    {
        if (! $this->enabled() || ($throttle && ! Cache::add('sepay-sync', 1, 10))) {
            return null;
        }
        try {
            $res = Http::withToken((string) config('services.sepay.api_token'))->acceptJson()->timeout(8)
                ->get(rtrim((string) config('services.sepay.api_url'), '/').'/transactions/list', array_filter([
                    'account_number' => config('services.sepay.account_no'),
                    'transaction_date_min' => now('Asia/Ho_Chi_Minh')->subDays(2)->format('Y-m-d H:i:s'),
                    'limit' => 100,
                ]));
        } catch (Throwable $e) {
            Log::warning('SePay API: không kết nối được', ['error' => $e->getMessage()]);

            return null;
        }
        if (! $res->successful() || ! is_array($res->json('transactions'))) {
            Log::warning('SePay API: phản hồi lỗi', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);

            return null;
        }

        $handled = [];
        $txs = array_filter($res->json('transactions'), 'is_array');
        foreach (array_reverse($txs) as $t) { // cũ trước, mới sau
            $tx = SepayTransactionHandler::fromApi($t);
            if ($tx['amount'] <= 0 || ! preg_match('/CV\d{6}[A-Z0-9]{4}/', strtoupper($tx['content'].' '.$tx['code']))) {
                continue; // không mang mã đơn: không đụng tới
            }
            try {
                $o = $this->handler->handle($tx, 'api', ['sepay_api' => $t]);
            } catch (Throwable) {
                $o = 'error';
            }
            $handled[$o] = ($handled[$o] ?? 0) + 1;
        }

        return ['checked' => count($txs), 'handled' => $handled];
    }
}
