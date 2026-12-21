<?php

namespace Database\Seeders;

use App\Domain\Cart\CartService;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Order\CancellationService;
use App\Domain\Order\Checkout;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderFulfillment;
use App\Domain\Order\PlaceOrder;
use App\Domain\Payment\ExpireOverduePayments;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\TransactionStatus;
use App\Domain\Returns\ReturnService;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 100 đơn mẫu từ database/data/orders.json, đi qua đúng các dịch vụ nghiệp vụ (giỏ hàng, đặt hàng,
 * thanh toán, xử lý đơn, hủy) thay vì chèn thẳng bảng, nên tồn kho, lịch sử trạng thái, đối soát và hoàn tiền
 * phát sinh như khi dùng thật. Chạy lại không tạo trùng (khóa idempotency "seed-{mã}").
 *
 * Không gọi mạng: giao dịch MoMo được mô phỏng bằng bản ghi giao dịch rồi ghi nhận qua PaymentService
 * (giống IPN đã xác thực); email bị chuyển sang mailer "array" trong lúc chạy.
 */
class OrderSeeder extends Seeder
{
    public const OPERATOR_EMAIL = 'seed-operator@example.invalid';

    /** Đơn COD "pending" được chia đều theo chỉ số để có đủ các bước của vòng đời giao hàng. */
    private const COD_STAGES = ['pending_confirmation', 'confirmed', 'processing', 'shipping', 'completed', 'delivery_failed', 'returning', 'returned'];

    private User $op;

    public function __construct(
        private CartService $cart,
        private Checkout $checkout,
        private PlaceOrder $place,
        private PaymentService $payments,
        private OrderFulfillment $fulfil,
        private CancellationService $cancels,
        private ExpireOverduePayments $expiry,
        private ReturnService $returns,
    ) {}

    public function run(): void
    {
        // Dữ liệu mẫu mô tả lịch sử có sẵn (mỗi đơn đi đúng trạng thái đích), không để đơn trả trước tự xác nhận.
        config(['shop.auto_confirm_paid' => false]);
        $orders = json_decode(file_get_contents(database_path('data/orders.json')), true);
        $customers = collect(json_decode(file_get_contents(database_path('data/customers.json')), true))->keyBy('code');
        $variants = ProductVariant::query()->pluck('id', 'sku');

        $restore = ['mail.default' => config('mail.default'), 'services.sepay' => config('services.sepay')];
        config(['mail.default' => 'array']);
        if (! app(SepayGateway::class)->configured()) {
            // Tài khoản minh họa chỉ để dựng mã QR của dữ liệu mẫu; cấu hình thật lấy từ SEPAY_* (hoặc VIETQR_* cũ).
            config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0000000000', 'services.sepay.account_name' => 'CHE VIET TAN CUONG']);
        }
        $this->op = $this->operator();
        $pending = ['momo' => 0, 'vietqr' => 0];

        try {
            foreach ($orders as $i => $row) {
                $key = 'seed-'.$row['code'];
                if (Order::query()->where('idempotency_key', $key)->exists()) {
                    continue;
                }
                $user = User::query()->where('email', $customers[$row['customer']]['email'] ?? null)->first();
                if (! $user || ! $user->addresses()->exists()) {
                    $this->command?->warn("Bỏ qua {$row['code']}: chưa có khách {$row['customer']} (chạy CustomerSeeder trước).");

                    continue;
                }

                $live = $row['status'] === 'pending' && $row['method'] !== 'cod' && $pending[$row['method']]++ === 0;
                $at = $live ? now()->subMinutes(5) : Carbon::parse($row['date'].' 08:00', 'Asia/Ho_Chi_Minh')->addMinutes(($i * 37) % 600);
                Carbon::setTestNow($at);

                $order = $this->placeOrder($user, $row, $variants->all(), $key);
                if ($order) {
                    $this->advance($order, $row, $i, $live, $user);
                }
                Carbon::setTestNow();
            }
        } finally {
            Carbon::setTestNow();
            config($restore);
        }
    }

    /** @param array<string,int> $variants */
    private function placeOrder(User $user, array $row, array $variants, string $key): ?Order
    {
        $ids = [];
        foreach ($row['items'] as $item) {
            $id = $variants[$item['sku']] ?? null;
            if ($id) {
                $this->cart->setQuantity($user, $id, (int) $item['quantity']);
                $ids[] = $id;
            }
        }
        if (! $ids) {
            return null;
        }
        $address = $user->addresses()->orderByDesc('is_default')->first();
        $lines = $this->checkout->lines($user, $ids);
        $subtotal = $this->checkout->subtotal($lines);
        $total = $subtotal + $this->checkout->quote($address->province_code, $subtotal)->fee; // giá tính lại theo biến thể (spec §13)

        // MoMo đã ngừng nhận đơn mới; đơn MoMo trong dữ liệu gốc được đặt như đơn chuyển khoản rồi trả lại phương thức gốc.
        $legacy = $row['method'] === PaymentMethod::Momo->value;
        try {
            $order = $this->place->handle($user, [
                'address_id' => $address->id, 'payment_method' => $legacy ? PaymentMethod::VietQr->value : $row['method'], 'variant_ids' => $ids,
                'expected_total' => $total, 'note' => null,
            ], $key);
            if ($legacy) {
                $order->update(['payment_method' => PaymentMethod::Momo]);
            }

            return $order;
        } catch (\Throwable $e) {
            $this->cart->removeVariants($user, $ids);
            $this->command?->warn("Bỏ qua {$row['code']}: {$e->getMessage()}");

            return null;
        }
    }

    private function advance(Order $o, array $row, int $i, bool $live, User $user): void
    {
        $method = PaymentMethod::from($row['method']);
        $status = $row['status'];
        $result = $row['payment_status'] ?? null;

        if ($status === 'completed') {
            if ($method->isOnline()) {
                $this->pay($o, $method);
            }
            $this->fulfilTo($o, 'completed');

            return;
        }

        if ($status === 'cancelled') {
            if ($result === 'expired' && $method->isOnline()) {
                $this->later(31);
                $this->expiry->run($o); // PAY-11: không có giao dịch nào đang chờ → tự hủy, trả hàng

                return;
            }
            if ($method === PaymentMethod::Momo) {
                $this->payments->recordFailure($this->momoTransaction($o), $result === 'cancelled' ? 'cancelled' : 'failed', ['seed' => true]);
            } elseif ($method === PaymentMethod::VietQr) {
                $this->payments->startOnline($o, $method);
            }
            $this->later(10);
            $req = $this->cancels->request($o->fresh(), $user, $method === PaymentMethod::Cod ? 'Tôi đặt nhầm, muốn đổi sang sản phẩm khác' : 'Không thanh toán được, xin hủy đơn');
            $this->later(60);
            $this->cancels->approve($req, $this->op);

            return;
        }

        // status "pending"
        if ($method === PaymentMethod::Cod) {
            $stage = self::COD_STAGES[$i % count(self::COD_STAGES)];
            $this->fulfilTo($o, $stage);
            if ($stage === 'completed' && $i % 16 === 4) {
                $this->partialReturn($o, $user);
            }
        } elseif ($method === PaymentMethod::VietQr) {
            $this->payments->startOnline($o, $method); // phát mã QR
            if (! $live) {
                $this->later(31);
                $this->expiry->run($o); // VietQR đã phát mã, hết hạn → chờ đối soát, vẫn giữ hàng (PAY-12)
            }
        } elseif (! $live) {
            // MoMo báo nhận tiền nhưng số tiền lệch → chờ đối soát (PAY-16).
            $this->payments->recordSuccess($this->momoTransaction($o), $o->total_amount - 1000, 'SEED'.$o->id, ['seed' => true]);
        }
    }

    /** Thanh toán trực tuyến thành công: MoMo như IPN hợp lệ, VietQR do quản trị viên xác nhận sau khi xem sao kê. */
    private function pay(Order $o, PaymentMethod $m): void
    {
        $this->later(3);
        if ($m === PaymentMethod::VietQr) {
            $p = $this->payments->startOnline($o, $m);
            $this->later(12);
            $this->payments->recordSuccess($p, $o->total_amount, 'VCB'.Str::upper(Str::random(8)), ['seed' => true], $this->op);
        } else {
            $this->payments->recordSuccess($this->momoTransaction($o), $o->total_amount, (string) (4000000000 + $o->id), ['seed' => true]);
        }
    }

    /** Bản ghi giao dịch như khi gọi MoMo tạo thanh toán (không gọi mạng). */
    private function momoTransaction(Order $o): Payment
    {
        $o->update(['payment_status' => PaymentStatus::Pending]);

        return Payment::query()->create(['order_id' => $o->id, 'method' => PaymentMethod::Momo, 'request_id' => $o->order_code.'-1',
            'expected_amount' => $o->total_amount, 'status' => TransactionStatus::Pending]);
    }

    private function fulfilTo(Order $o, string $target): void
    {
        if ($target === 'pending_confirmation') {
            return;
        }
        $this->later(90);
        $this->fulfil->confirm($o->fresh(), $this->op);
        if ($target === 'confirmed') {
            return;
        }
        $this->later(180);
        $this->fulfil->process($o->fresh(), $this->op);
        if ($target === 'processing') {
            return;
        }
        $this->later(240);
        $this->fulfil->ship($o->fresh(), $this->op, null);
        if ($target === 'shipping') {
            return;
        }
        $this->later(60 * 30);
        if ($target === 'completed') {
            $this->fulfil->deliver($o->fresh(), $this->op);

            return;
        }
        $this->fulfil->deliveryFailed($o->fresh(), $this->op, 'Không liên lạc được người nhận sau 3 lần gọi');
        if ($target === 'delivery_failed') {
            return;
        }
        $this->later(60 * 24);
        $this->fulfil->returnToStock($o->fresh(), $this->op);
        if ($target === 'returning') {
            return;
        }
        $this->later(60 * 48);
        $fresh = $o->fresh('items');
        $this->fulfil->receiveReturn($fresh, $this->op, $fresh->items->map(fn ($it) => [
            'variant_id' => $it->variant_id, 'sellable_qty' => $it->quantity, 'damaged_qty' => 0,
        ])->all(), 'Hàng nguyên vẹn');
    }

    /** Khách trả một phần (một sản phẩm lỗi) trong 3 ngày: đơn vẫn hoàn thành, phát sinh hoàn tiền chờ xử lý (BPM-22). */
    private function partialReturn(Order $o, User $user): void
    {
        $item = $o->items()->orderBy('id')->first();
        $this->later(60 * 20);
        $req = $this->returns->request($o->fresh(), $user, 'san_pham_loi', [['variant_id' => $item->variant_id, 'quantity' => 1]], 'Túi bị rách khi nhận');
        $this->later(120);
        $req = $this->returns->approve($req, $this->op);
        $this->later(60 * 24);
        $this->returns->receive($req, $this->op, [['variant_id' => $item->variant_id, 'sellable_qty' => 0, 'damaged_qty' => 1]], 'Bao bì rách, không bán lại');
    }

    private function later(int $minutes): void
    {
        Carbon::setTestNow(now()->addMinutes($minutes));
    }

    /**
     * Người thao tác của dữ liệu mẫu: tài khoản quản trị không đăng nhập được (mật khẩu ngẫu nhiên, email .invalid),
     * để lịch sử đơn ghi rõ thao tác đến từ dữ liệu mẫu chứ không gán cho người thật.
     */
    private function operator(): User
    {
        $u = User::query()->firstOrNew(['email' => self::OPERATOR_EMAIL]);
        if (! $u->exists) {
            $u->fill(['name' => 'Dữ liệu mẫu', 'password' => Hash::make(Str::random(48))]);
            $u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        }

        return $u;
    }
}
