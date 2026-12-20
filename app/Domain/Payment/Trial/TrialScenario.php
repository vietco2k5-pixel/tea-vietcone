<?php

namespace App\Domain\Payment\Trial;

use App\Domain\Account\Address;
use App\Domain\Cart\CartService;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Domain\Order\CancellationService;
use App\Domain\Order\Checkout;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderFulfillment;
use App\Domain\Order\PlaceOrder;
use App\Domain\Payment\ExpireOverduePayments;
use App\Domain\Payment\Payment;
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
 * IPN MoMo được dựng và ký HMAC-SHA256 bằng khóa đang cấu hình (sandbox), rồi gửi qua route /payments/momo/ipn,
 * nên phần kiểm chữ ký, chống ghi trùng và chuyển trạng thái là thật. Lệnh gọi bao bọc mọi thứ trong một transaction và rollback.
 */
class TrialScenario
{
    public const SCENARIOS = [
        'cod_giao_thanh_cong', 'cod_giao_that_bai_hoan_kho', 'momo_ipn_thanh_cong', 'momo_ipn_that_bai',
        'momo_ipn_gui_trung', 'momo_ipn_sai_chu_ky', 'momo_khong_phan_hoi', 'vietqr_xac_nhan_truoc_han',
        'vietqr_qua_han_chua_phat_ma', 'vietqr_tien_den_sau_huy', 'doi_momo_sang_cod', 'huy_truoc_xac_nhan',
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
    public function run(bool $liveMomo, int $rounds = 2): array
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
                    $order = $this->{Str::camel($name)}($liveMomo);
                } catch (Throwable $e) {
                    $error = class_basename($e).': '.$e->getMessage();
                } finally {
                    Carbon::setTestNow();
                }
                $rows[] = $this->row(++$stt, $name, $lan, $order, $liveMomo, $error);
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

        if (! config('services.vietqr.bank_id') || ! config('services.vietqr.account_no')) {
            config(['services.vietqr' => ['bank_id' => '970436', 'account_no' => '0000000000', 'account_name' => 'CHE VIET TAN CUONG']]);
        }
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

    /** Giao dịch MoMo: gọi thật cổng sandbox khi có --live-momo, nếu không thì tạo bản ghi như khi cổng trả về payUrl. */
    private function momoPayment(Order $o, bool $live): Payment
    {
        if ($live) {
            $p = $this->payments->startOnline($o, PaymentMethod::Momo);
            $this->notes[] = 'MoMo sandbox trả payUrl';

            return $p;
        }
        $o->update(['payment_status' => PaymentStatus::Pending]);

        return Payment::query()->create(['order_id' => $o->id, 'method' => PaymentMethod::Momo, 'request_id' => $o->order_code.'-1',
            'expected_amount' => $o->total_amount, 'status' => TransactionStatus::Pending]);
    }

    /** Gửi IPN đã ký qua route thật; trả mã HTTP. */
    private function ipn(Payment $p, int $resultCode, bool $badSignature = false): int
    {
        $c = config('momo');
        $b = ['partnerCode' => $c['partner_code'], 'orderId' => $p->request_id, 'requestId' => $p->request_id, 'amount' => $p->expected_amount,
            'orderInfo' => 'Thanh toan thu nghiem', 'orderType' => 'momo_wallet', 'transId' => (string) (3000000000 + $p->id),
            'resultCode' => $resultCode, 'message' => $resultCode === 0 ? 'Successful.' : 'Failed.', 'payType' => 'qr',
            'responseTime' => now()->getTimestampMs(), 'extraData' => ''];
        $raw = 'accessKey='.$c['access_key'];
        foreach (['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'] as $k) {
            $raw .= "&{$k}={$b[$k]}";
        }
        $b['signature'] = hash_hmac('sha256', $raw, $badSignature ? 'khoa-sai' : (string) $c['secret_key']);
        $res = app(Kernel::class)->handle(Request::create('/payments/momo/ipn', 'POST', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '127.0.0.1',
        ], content: json_encode($b)));
        $this->notes[] = "IPN resultCode={$resultCode}".($badSignature ? ' (sai chữ ký)' : '')." → HTTP {$res->getStatusCode()}";

        return $res->getStatusCode();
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

    private function momoIpnThanhCong(bool $live): Order
    {
        $o = $this->order('momo');
        $this->ipn($this->momoPayment($o, $live), 0);

        return $o;
    }

    private function momoIpnThatBai(bool $live): Order
    {
        $o = $this->order('momo');
        $this->ipn($this->momoPayment($o, $live), 1006);

        return $o;
    }

    private function momoIpnGuiTrung(bool $live): Order
    {
        $o = $this->order('momo');
        $p = $this->momoPayment($o, $live);
        $this->ipn($p, 0);
        $this->ipn($p, 0);

        return $o;
    }

    private function momoIpnSaiChuKy(bool $live): Order
    {
        $o = $this->order('momo');
        $this->ipn($this->momoPayment($o, $live), 0, badSignature: true);

        return $o;
    }

    private function momoKhongPhanHoi(bool $live): Order
    {
        $o = $this->order('momo');
        $this->momoPayment($o, $live);
        $endpoint = config('momo.endpoint');
        if (! $live) {
            config(['momo.endpoint' => 'http://127.0.0.1:9']); // cổng không phản hồi: truy vấn trạng thái lỗi kết nối
            $this->notes[] = 'truy vấn MoMo tới địa chỉ không phản hồi';
        } else {
            $this->notes[] = 'truy vấn MoMo sandbox thật';
        }
        try {
            $this->later(31);
            $this->expiry->run($o);
        } finally {
            config(['momo.endpoint' => $endpoint]);
        }

        return $o;
    }

    private function vietqrXacNhanTruocHan(): Order
    {
        $o = $this->order('vietqr');
        $this->payments->startOnline($o, PaymentMethod::VietQr);
        $this->later(5);
        $this->payments->confirmTransfer($o->fresh(), $o->total_amount, 'TRIALQR'.$o->id, 'Thử nghiệm: thấy tiền trong sao kê', $this->admin);

        return $o;
    }

    private function vietqrQuaHanChuaPhatMa(): Order
    {
        $o = $this->order('vietqr');
        $this->later(31);
        $this->expiry->run($o);

        return $o;
    }

    private function vietqrTienDenSauHuy(): Order
    {
        $o = $this->order('vietqr');
        $this->payments->startOnline($o, PaymentMethod::VietQr);
        $this->later(5);
        $req = $this->cancels->request($o->fresh(), $o->user, 'Không thanh toán được, xin hủy đơn');
        $this->cancels->approve($req, $this->admin);
        $this->later(20);
        $this->payments->confirmTransfer($o->fresh(), $o->total_amount, 'TRIALLATE'.$o->id, 'Thử nghiệm: tiền đến sau khi hủy', $this->admin);

        return $o;
    }

    private function doiMomoSangCod(): Order
    {
        $o = $this->order('momo');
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
    private function row(int $stt, string $name, int $lan, ?Order $o, bool $live, string $error): array
    {
        $o = $o?->fresh();
        $usesMomo = str_starts_with($name, 'momo') || $name === 'doi_momo_sang_cod';

        return [
            'stt' => $stt, 'kich_ban' => $name, 'lan' => $lan,
            'phuong_thuc' => $o?->payment_method->value ?? '',
            'ma_don' => $o?->order_code ?? '',
            'trang_thai_cuoi_don' => $o?->status->value ?? '',
            'trang_thai_thanh_toan' => $o?->payment_status->value ?? '',
            'so_giao_dich_thanh_cong' => $o ? $o->payments()->where('status', TransactionStatus::Succeeded->value)->count() : 0,
            'ho_so_doi_soat' => $o ? $o->reconciliations()->count() : 0,
            'goi_cong_that' => $live && $usesMomo && $name !== 'doi_momo_sang_cod' ? 'có' : 'không',
            'ghi_chu' => implode('; ', $this->notes),
            'loi' => $error,
        ];
    }
}
