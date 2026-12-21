<?php

namespace App\Domain\Payment\Trial;

use App\Domain\Account\Address;
use App\Domain\Cart\CartService;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Domain\Order\CancellationService;
use App\Domain\Order\Checkout;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Order\OrderFulfillment;
use App\Domain\Order\PlaceOrder;
use App\Domain\Payment\ExpireOverduePayments;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\TransactionStatus;
use App\Domain\Shipping\ShippingZone;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Chạy các kịch bản thanh toán qua đúng service nghiệp vụ và controller IPN của hệ thống.
 * Webhook SePay được dựng đúng định dạng SePay gửi (kèm header Authorization: Apikey) rồi gửi qua route /webhooks/sepay,
 * nên phần kiểm API Key, tìm mã đơn trong nội dung chuyển khoản, chống ghi trùng và chuyển trạng thái là thật. Lệnh gọi bao bọc mọi thứ trong một transaction và rollback.
 */
class TrialScenario
{
    public const SCENARIOS = [
        'cod_giao_thanh_cong', 'cod_giao_that_bai_hoan_kho', 'sepay_webhook_thanh_cong', 'sepay_webhook_thieu_tien',
        'sepay_webhook_gui_trung', 'sepay_webhook_sai_api_key', 'sepay_qua_han_chua_co_tien', 'sepay_admin_xac_nhan_thu_cong',
        'sepay_qua_han_chua_phat_ma', 'sepay_tien_den_sau_huy', 'doi_qr_sang_cod', 'huy_truoc_xac_nhan',
    ];

    private User $admin;

    private ProductVariant $variant;

    private string $province;

    private int $seq = 0;

    /** @var list<string> */
    private array $notes = [];

    public function __construct(
        private CartService $cart,
        private Checkout $checkout,
        private PlaceOrder $place,
        private PaymentService $payments,
        private OrderFulfillment $fulfil,
        private CancellationService $cancels,
        private ExpireOverduePayments $expiry,
        private InventoryService $inventory,
    ) {}

    /**
     * @return list<array<string,string|int>>
     */
    public function run(int $rounds = 2): array
    {
        $this->prepare();
        $rows = [];
        $stt = 0;
        foreach (self::SCENARIOS as $name) {
            for ($lan = 1; $lan <= $rounds; $lan++) {
                $this->notes = [];
                $order = null;
                $error = '';
                try {
                    $order = $this->{Str::camel($name)}();
                } catch (Throwable $e) {
                    $error = class_basename($e).': '.$e->getMessage();
                } finally {
                    Carbon::setTestNow();
                }
                $rows[] = $this->row(++$stt, $name, $lan, $order, $error);
            }
        }

        return $rows;
    }

    private function prepare(): void
    {
        $this->admin = $this->user('trial.admin@example.invalid', admin: true);
        $variant = ProductVariant::query()->where('status', 'active')
            ->whereHas('product', fn ($q) => $q->where('status', 'active'))->orderBy('id')->first();
        if (! $variant) {
            throw new RuntimeException('Chưa có biến thể sản phẩm đang bán. Hãy chạy seeder catalog trước.');
        }
        $this->variant = $variant;
        $this->inventory->receive($variant, 200, 'Nhập tạm cho lượt thanh toán thử nghiệm (rollback)', $this->admin);

        $zone = ShippingZone::query()->where('is_active', true)->where('cod_enabled', true)->orderBy('id')->first();
        $code = $zone?->provinces()->value('province_code');
        if (! $code) {
            throw new RuntimeException('Chưa có khu vực giao hàng hỗ trợ COD. Hãy chạy seeder vận chuyển trước.');
        }
        $this->province = (string) $code;

        // Lượt thử chỉ chạy trong transaction rồi rollback: dùng tài khoản và API Key giả nếu chưa cấu hình.
        $sepay = config('services.sepay');
        config(['services.sepay' => array_merge($sepay, [
            'bank' => $sepay['bank'] ?: 'Vietcombank', 'account_no' => $sepay['account_no'] ?: '0000000000',
            'account_name' => $sepay['account_name'] ?: 'CHE VIET TAN CUONG', 'api_key' => $sepay['api_key'] ?: 'trial-'.Str::random(24),
        ])]);
    }

    private function user(string $email, bool $admin = false): User
    {
        $u = new User(['name' => $admin ? 'Thử nghiệm quản trị' : 'Khách thử nghiệm', 'email' => $email, 'phone' => '0912345678', 'password' => Hash::make(Str::random(40))]);
        $u->forceFill(['role' => $admin ? 'admin' : 'customer', 'email_verified_at' => now()])->save();

        return $u;
    }

    private function order(string $method): Order
    {
        $u = $this->user('trial.'.(++$this->seq).'@example.invalid');
        $a = new Address(['recipient_name' => 'Khách thử nghiệm', 'phone' => '0912345678', 'province_code' => $this->province,
            'province_name' => 'Thử nghiệm', 'ward' => 'Phường thử nghiệm', 'street' => 'Số 1', 'is_default' => true]);
        $a->user()->associate($u)->save();
        $this->cart->setQuantity($u, $this->variant->id, 1);
        $lines = $this->checkout->lines($u, [$this->variant->id]);
        $subtotal = $this->checkout->subtotal($lines);
        $total = $subtotal + $this->checkout->quote($this->province, $subtotal)->fee;

        return $this->place->handle($u, ['address_id' => $a->id, 'payment_method' => $method, 'variant_ids' => [$this->variant->id],
            'expected_total' => $total, 'note' => null], 'trial-'.$this->seq);
    }

    /** Gửi webhook SePay qua route thật (nội dung chuyển khoản chứa mã đơn); trả mã HTTP. */
    private function webhook(Order $o, int $amount, ?string $reference = null, bool $badKey = false): int
    {
        $id = 900000 + (++$this->seq);
        $b = ['id' => $id, 'gateway' => 'Vietcombank', 'transactionDate' => now()->format('Y-m-d H:i:s'),
            'accountNumber' => config('services.sepay.account_no'), 'subAccount' => '', 'code' => null,
            'content' => 'CT DEN:'.$id.' '.$o->order_code.' thanh toan don hang', 'transferType' => 'in', 'description' => '',
            'transferAmount' => $amount, 'accumulated' => 0, 'referenceCode' => $reference ?? 'FT'.$id];
        $key = $badKey ? 'khoa-sai' : (string) config('services.sepay.api_key');
        $res = app(Kernel::class)->handle(Request::create('/webhooks/sepay', 'POST', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_AUTHORIZATION' => 'Apikey '.$key,
        ], content: json_encode($b)));
        $this->notes[] = "webhook {$amount} đ, ref {$b['referenceCode']}".($badKey ? ' (sai API Key)' : '')." → HTTP {$res->getStatusCode()}";

        return $res->getStatusCode();
    }

    /** Khách mở trang thanh toán: phát mã QR SePay cho đơn. */
    private function qrOrder(): Order
    {
        $o = $this->order('vietqr');
        $this->payments->startOnline($o, PaymentMethod::VietQr);
        $this->later(3);

        return $o;
    }

    private function later(int $minutes): void
    {
        Carbon::setTestNow(now()->addMinutes($minutes));
    }

    private function codGiaoThanhCong(): Order
    {
        $o = $this->order('cod');
        $this->fulfil->confirm($o, $this->admin);
        $this->fulfil->process($o->fresh(), $this->admin);
        $this->fulfil->ship($o->fresh(), $this->admin, 'TRIAL'.$o->id);
        $this->fulfil->deliver($o->fresh(), $this->admin);

        return $o;
    }

    private function codGiaoThatBaiHoanKho(): Order
    {
        $o = $this->order('cod');
        $this->fulfil->confirm($o, $this->admin);
        $this->fulfil->process($o->fresh(), $this->admin);
        $this->fulfil->ship($o->fresh(), $this->admin, 'TRIAL'.$o->id);
        $this->fulfil->deliveryFailed($o->fresh(), $this->admin, 'Không liên lạc được người nhận');
        $this->fulfil->returnToStock($o->fresh(), $this->admin);
        $fresh = $o->fresh('items');
        $this->fulfil->receiveReturn($fresh, $this->admin, $fresh->items->map(fn ($it) => [
            'variant_id' => $it->variant_id, 'sellable_qty' => $it->quantity, 'damaged_qty' => 0,
        ])->all(), 'Hàng nguyên vẹn');

        return $o;
    }

    private function sepayWebhookThanhCong(): Order
    {
        $o = $this->qrOrder();
        $this->webhook($o, $o->total_amount);

        return $o;
    }

    private function sepayWebhookThieuTien(): Order
    {
        $o = $this->qrOrder();
        $this->webhook($o, $o->total_amount - 10000);

        return $o;
    }

    private function sepayWebhookGuiTrung(): Order
    {
        $o = $this->qrOrder();
        $ref = 'FTDUP'.$o->id;
        $this->webhook($o, $o->total_amount, $ref);
        $this->webhook($o, $o->total_amount, $ref); // SePay gửi lại cùng giao dịch

        return $o;
    }

    private function sepayWebhookSaiApiKey(): Order
    {
        $o = $this->qrOrder();
        $this->webhook($o, $o->total_amount, badKey: true);

        return $o;
    }

    private function sepayQuaHanChuaCoTien(): Order
    {
        $o = $this->qrOrder();
        $this->later(31);
        $this->expiry->run($o); // đã phát mã mà chưa thấy tiền: chờ đối soát, không tự hủy

        return $o;
    }

    private function sepayAdminXacNhanThuCong(): Order
    {
        $o = $this->qrOrder();
        $this->later(5);
        $this->payments->confirmTransfer($o->fresh(), $o->total_amount, 'TRIALQR'.$o->id, 'Thử nghiệm: webhook chưa tới, thấy tiền trong sao kê', $this->admin);

        return $o;
    }

    private function sepayQuaHanChuaPhatMa(): Order
    {
        $o = $this->order('vietqr');
        $this->later(31);
        $this->expiry->run($o);

        return $o;
    }

    private function sepayTienDenSauHuy(): Order
    {
        $o = $this->qrOrder();
        $req = $this->cancels->request($o->fresh(), $o->user, 'Không thanh toán được, xin hủy đơn');
        $this->cancels->approve($req, $this->admin);
        $this->later(20);
        $this->webhook($o, $o->total_amount);

        return $o;
    }

    private function doiQrSangCod(): Order
    {
        $o = $this->order('vietqr');
        $this->payments->changeMethod($o, PaymentMethod::Cod, $o->user);

        return $o;
    }

    private function huyTruocXacNhan(): Order
    {
        $o = $this->order('cod');
        $req = $this->cancels->request($o, $o->user, 'Tôi đặt nhầm sản phẩm');
        $this->cancels->approve($req, $this->admin);

        return $o;
    }

    /** @return array<string,string|int> */
    private function row(int $stt, string $name, int $lan, ?Order $o, string $error): array
    {
        $o = $o?->fresh();

        return [
            'stt' => $stt, 'kich_ban' => $name, 'lan' => $lan,
            'phuong_thuc' => $o?->payment_method->value ?? '',
            'ma_don' => $o?->order_code ?? '',
            'trang_thai_cuoi_don' => $o?->status->value ?? '',
            'trang_thai_thanh_toan' => $o?->payment_status->value ?? '',
            'so_giao_dich_thanh_cong' => $o ? $o->payments()->where('status', TransactionStatus::Succeeded->value)->count() : 0,
            'ho_so_doi_soat' => $o ? $o->reconciliations()->count() : 0,
            'yeu_cau_hoan_tien' => $o ? $o->refunds()->count() : 0,
            'qua_webhook' => str_contains(implode(' ', $this->notes), 'webhook') ? 'có' : 'không',
            'ghi_chu' => implode('; ', $this->notes),
            'loi' => $error,
        ];
    }
}
