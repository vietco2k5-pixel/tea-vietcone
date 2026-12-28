<?php

namespace App\Domain\Delivery;

use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Tạo vận đơn trên Viettel Post (môi trường Dev/Test). Phí khách trả vẫn theo khu vực của cửa hàng; phí hãng chỉ lưu tham khảo. */
class ViettelPostGateway implements CarrierGateway
{
    private const TOKEN_KEY = 'viettelpost.token';

    public function code(): string
    {
        return 'viettelpost';
    }

    public static function configured(): bool
    {
        return (string) config('viettelpost.token') !== ''
            || ((string) config('viettelpost.username') !== '' && (string) config('viettelpost.password') !== '');
    }

    /** Môi trường thử nghiệm (Dev): không có bưu tá thật nên cho phép mô phỏng hành trình. */
    public static function sandbox(): bool
    {
        return (bool) config('viettelpost.sandbox');
    }

    public function createShipment(Order $o): array
    {
        $o->loadMissing('items.variant');
        $payload = $this->payload($o);
        $res = $this->post('/order/createOrderNlp', $payload, $this->token());
        if ($res->status() === 401 && (string) config('viettelpost.token') === '') {
            Cache::forget(self::TOKEN_KEY);
            $res = $this->post('/order/createOrderNlp', $payload, $this->token());
        }
        $body = (array) $res->json();
        if (! $res->successful() || ($body['error'] ?? false) || empty($body['data']['ORDER_NUMBER'])) {
            throw new CarrierError('Viettel Post từ chối tạo vận đơn: '.($body['message'] ?? 'HTTP '.$res->status()));
        }

        $fee = $body['data']['MONEY_TOTAL'] ?? null;

        return ['tracking_code' => (string) $body['data']['ORDER_NUMBER'], 'fee' => is_numeric($fee) ? (int) $fee : null, 'raw' => $body['data']];
    }

    /**
     * Kiểm tra kết nối cho trang quản trị: lấy được token là thông tin đăng nhập đúng.
     *
     * @return array{ok: bool, message: string}
     */
    public function check(): array
    {
        Cache::forget(self::TOKEN_KEY);
        try {
            $this->token();

            return ['ok' => true, 'message' => 'Kết nối Viettel Post thành công.'];
        } catch (CarrierError $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Token gửi kèm header "Token". Ưu tiên VTP_TOKEN; nếu không có thì đăng nhập rồi đổi sang token dài hạn (ownerconnect),
     * đổi không được thì dùng tạm token đăng nhập.
     */
    private function token(): string
    {
        $fixed = (string) config('viettelpost.token');
        if ($fixed !== '') {
            return $fixed;
        }

        return Cache::remember(self::TOKEN_KEY, now()->addHours(12), function () {
            $cred = ['USERNAME' => config('viettelpost.username'), 'PASSWORD' => config('viettelpost.password')];
            $res = $this->post('/user/Login', $cred);
            $token = $res->json('data.token');
            if (! $res->successful() || $res->json('error') || ! is_string($token) || $token === '') {
                throw new CarrierError('Không đăng nhập được Viettel Post: '.($res->json('message') ?? 'HTTP '.$res->status()));
            }
            $long = $this->post('/user/ownerconnect', $cred, $token);
            $longToken = $long->json('data.token');

            return $long->successful() && ! $long->json('error') && is_string($longToken) && $longToken !== '' ? $longToken : $token;
        });
    }

    /** @param array<string, mixed> $body */
    private function post(string $path, array $body, ?string $token = null): Response
    {
        try {
            return Http::acceptJson()->asJson()
                ->timeout(max(1, (int) config('viettelpost.timeout', 10)))
                ->withHeaders($token ? ['Token' => $token] : [])
                ->post(config('viettelpost.base_url').$path, $body);
        } catch (ConnectionException $e) {
            throw new CarrierError('Không kết nối được Viettel Post: '.$e->getMessage(), 0, $e);
        }
    }

    /** @return array<string, mixed> */
    private function payload(Order $o): array
    {
        $items = $o->items;
        $weight = fn (OrderItem $i) => (int) ($i->variant?->weight_g ?? 0) * $i->quantity;
        $first = $items->first();
        $name = $first ? $first->product_name.($items->count() > 1 ? ' và '.($items->count() - 1).' sản phẩm khác' : '') : 'Chè Thái Nguyên';
        $cod = $o->payment_method === PaymentMethod::Cod && $o->payment_status !== PaymentStatus::Paid;
        $store = config('shop.store');

        return [
            'ORDER_NUMBER' => $o->order_code,
            'SENDER_FULLNAME' => $store['name'],
            'SENDER_ADDRESS' => $store['address'],
            'SENDER_PHONE' => preg_replace('/\D/', '', (string) $store['phone']),
            'RECEIVER_FULLNAME' => $o->recipient_name,
            'RECEIVER_ADDRESS' => $o->shipping_address,
            'RECEIVER_PHONE' => $o->recipient_phone,
            'PRODUCT_NAME' => $name,
            'PRODUCT_DESCRIPTION' => 'Chè Thái Nguyên, hàng dễ hút ẩm',
            'PRODUCT_QUANTITY' => (int) $items->sum('quantity'),
            'PRODUCT_PRICE' => (int) $o->subtotal,
            'PRODUCT_WEIGHT' => max(1, (int) $items->sum($weight)),
            'PRODUCT_LENGTH' => 0,
            'PRODUCT_WIDTH' => 0,
            'PRODUCT_HEIGHT' => 0,
            'PRODUCT_TYPE' => 'HH',
            'ORDER_PAYMENT' => $cod ? 3 : 1,
            'ORDER_SERVICE' => config('viettelpost.service'),
            'ORDER_SERVICE_ADD' => '',
            'ORDER_NOTE' => (string) ($o->note ?? ''),
            'MONEY_COLLECTION' => $cod ? (int) $o->total_amount : 0,
            ...array_filter([
                'GROUPADDRESS_ID' => is_numeric(config('viettelpost.group_address_id')) ? (int) config('viettelpost.group_address_id') : null,
                'CUS_ID' => is_numeric(config('viettelpost.cus_id')) ? (int) config('viettelpost.cus_id') : null,
            ]),
            'LIST_ITEM' => $items->map(fn (OrderItem $i) => [
                'PRODUCT_NAME' => $i->product_name.' '.$i->variant_label,
                'PRODUCT_PRICE' => (int) $i->unit_price,
                'PRODUCT_WEIGHT' => max(1, $weight($i)),
                'PRODUCT_QUANTITY' => (int) $i->quantity,
            ])->values()->all(),
        ];
    }
}
