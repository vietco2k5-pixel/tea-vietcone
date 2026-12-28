<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Catalog\Enums\Purpose;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Catalog\Traceability;
use App\Domain\Order\CancelReason;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Settings\Setting;
use App\Domain\Shipping\ShippingZone;
use App\Domain\TeaGuide\TeaKnowledge;
use App\Support\Money;

/**
 * Dựng tài liệu nguồn cho kho tri thức từ dữ liệu sống: sản phẩm đang bán, kiến thức chè đang bật
 * và các chính sách (phí ship đọc từ cấu hình vận chuyển, phương thức thanh toán theo cấu hình SePay, ngưỡng HITL).
 * Giá trong tài liệu chỉ để tìm kiếm; khi trả lời, công cụ luôn đọc lại giá và tồn từ CSDL.
 */
class KbCatalog
{
    public function __construct(private readonly SepayGateway $sepay) {}

    /** @return list<array{source_key: string, doc_type: string, source_id: ?int, title: string, content: string, meta: array<string, mixed>}> */
    public function documents(): array
    {
        return [...$this->products(), ...$this->knowledge(), ...$this->policies()];
    }

    /** @return list<array<string, mixed>> */
    private function products(): array
    {
        $docs = [];
        $products = Product::query()->visible()->with(['category', 'activeVariants'])->orderBy('id')->get();
        foreach ($products as $p) {
            $purposes = collect($p->purposes ?? [])->map(fn ($v) => Purpose::tryFrom($v)?->label())->filter()->implode(', ');
            $lines = ["# {$p->name}", '## Tổng quan'];
            $lines[] = 'Loại: '.($p->tea_type?->label() ?? 'chè').'. Danh mục: '.($p->category?->name ?? '').'. Vùng: '.($p->origin ?: 'Tân Cương, Thái Nguyên').'.';
            $lines[] = 'Vị: '.($p->taste?->label() ?? 'chưa xác định').($p->astringency ? ". Độ chát {$p->astringency}/5" : '').($purposes ? ". Phù hợp: {$purposes}" : '').'.';
            if ($p->short_description) {
                $lines[] = trim($p->short_description);
            }
            if ($p->description) {
                $lines[] = trim(strip_tags($p->description));
            }
            $lines[] = '## Quy cách và giá tham khảo';
            foreach ($p->activeVariants as $v) {
                /** @var ProductVariant $v */
                $lines[] = "- {$v->label()}: ".Money::vnd($v->price)." (mã {$v->sku})";
            }
            if ($p->brewing_guide) {
                $lines[] = '## Cách pha';
                $lines[] = trim($p->brewing_guide);
            }
            if ($p->storage_guide) {
                $lines[] = '## Bảo quản';
                $lines[] = trim($p->storage_guide);
            }
            foreach (Traceability::text($p->traceability) as $title => $rows) {
                $lines[] = "## {$title}";
                array_push($lines, ...$rows);
            }
            $docs[] = [
                'source_key' => "product:{$p->id}", 'doc_type' => 'product', 'source_id' => $p->id, 'title' => $p->name,
                'content' => implode("\n", $lines),
                'meta' => ['slug' => $p->slug, 'url' => "/san-pham/{$p->slug}", 'keywords' => implode(', ', array_filter([$p->tea_type?->label(), $p->taste?->label(), $purposes]))],
            ];
        }

        return $docs;
    }

    /** @return list<array<string, mixed>> */
    private function knowledge(): array
    {
        return TeaKnowledge::query()->where('is_active', true)->orderBy('id')->get()->map(fn (TeaKnowledge $k) => [
            'source_key' => "knowledge:{$k->id}", 'doc_type' => 'knowledge', 'source_id' => $k->id, 'title' => $k->title,
            'content' => "# {$k->title}\n## ".(TeaKnowledge::TOPICS[$k->topic] ?? 'Kiến thức')."\n{$k->content}",
            'meta' => ['topic' => $k->topic, 'tea_type' => $k->tea_type, 'url' => '/cach-pha-che', 'keywords' => $k->keywords],
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function policies(): array
    {
        $zones = ShippingZone::query()->where('is_active', true)->with('provinces')->orderBy('shipping_fee')->get();
        $free = (bool) Setting::get('free_shipping_enabled', false);
        $threshold = (int) Setting::get('free_shipping_threshold', 0);
        $shipping = ['# Chính sách giao hàng', '## Phạm vi', 'Giao hàng toàn quốc qua đơn vị vận chuyển đối tác. Phí chính xác cho từng địa chỉ hiện ở bước đặt hàng.', '## Phí giao hàng theo khu vực'];
        foreach ($zones as $z) {
            $shipping[] = "- {$z->name}: ".Money::vnd($z->shipping_fee).' ('.$z->provinces->count().' tỉnh/thành'.($z->cod_enabled ? ', có nhận COD' : ', không nhận COD').')';
        }
        $shipping[] = '## Miễn phí giao hàng';
        $shipping[] = $free && $threshold > 0 ? 'Đơn có tiền hàng từ '.Money::vnd($threshold).' được miễn phí giao hàng.' : 'Hiện cửa hàng chưa áp dụng miễn phí giao hàng.';
        $shipping[] = '## Giao không thành công';
        $shipping[] = 'Nếu không giao được, cửa hàng liên hệ để hẹn giao lại. Khi vẫn không nhận được hàng, đơn được hoàn về cửa hàng và khách nhận lại tiền nếu đã thanh toán trước.';

        $ttl = (int) config('shop.payment_ttl_minutes', 30);
        $payment = ['# Phương thức thanh toán', '## Thanh toán khi nhận hàng (COD)', 'Khách trả tiền mặt cho nhân viên giao hàng khi nhận. Một số khu vực không nhận COD.'];
        if ($this->sepay->configured()) {
            $payment[] = '## Chuyển khoản QR qua SePay';
            $payment[] = "Sau khi đặt đơn, khách quét mã QR bằng ứng dụng ngân hàng; nội dung chuyển khoản có sẵn mã đơn. Đơn được xác nhận tự động khi SePay báo tiền về. Mã QR có hiệu lực {$ttl} phút, quá hạn đơn tự hủy và hoàn kho.";
            $payment[] = '## Chuyển khoản bị lỗi';
            $payment[] = 'Nếu đã chuyển nhưng đơn chưa cập nhật, khách giữ biên lai và liên hệ cửa hàng; quản trị viên đối soát giao dịch SePay và xác nhận thủ công. Chuyển thiếu tiền thì đơn chờ đối soát.';
        } else {
            $payment[] = '## Chuyển khoản QR';
            $payment[] = 'Hiện cửa hàng tạm chưa mở chuyển khoản QR, chỉ nhận thanh toán khi nhận hàng.';
        }

        $reasons = implode('; ', array_values(CancelReason::ALL));
        $cancel = ['# Chính sách hủy đơn', '## Khi nào được hủy',
            'Khách gửi yêu cầu hủy khi đơn còn ở trạng thái chờ thanh toán, chờ đối soát hoặc chờ xác nhận. Đơn đã được cửa hàng xác nhận thì liên hệ cửa hàng.',
            '## Quy trình', "Yêu cầu hủy được quản trị viên duyệt. Lý do chọn một trong: {$reasons}. Đơn đã thanh toán được hoàn tiền bằng chuyển khoản vào tài khoản khách cung cấp."];

        $returns = ['# Chính sách đổi trả và hoàn tiền', '## Thời hạn',
            'Khách gửi yêu cầu trả hàng trong vòng 3 ngày kể từ khi nhận hàng, ngay trong trang chi tiết đơn hàng. Hàng lỗi, hỏng hoặc không đúng mô tả do cửa hàng vẫn được nhận sau thời hạn này.',
            '## Điều kiện', 'Trong 3 ngày, khách trả được cả khi đổi ý, miễn gói chè chưa mở. Với hàng lỗi, hư hỏng khi vận chuyển, sai loại hoặc sai khối lượng, kèm ảnh chụp tình trạng khi nhận. Có thể trả một phần đơn.',
            '## Hoàn tiền', 'Sau khi cửa hàng nhận và kiểm hàng trả, hoặc khi đơn đã thanh toán được hủy, cửa hàng chuyển khoản hoàn tiền và ghi mã giao dịch vào đơn.'];

        $ordering = ['# Hướng dẫn đặt hàng', '## Các bước',
            'Chọn sản phẩm và quy cách, thêm vào giỏ, vào Giỏ hàng bấm Đặt hàng, chọn địa chỉ giao và phương thức thanh toán rồi xác nhận. Khách cần đăng nhập và đã xác minh email để đặt hàng.',
            '## Đặt hàng qua trợ lý', 'Khách đã đăng nhập có thể nhờ trợ lý soạn đơn trong khung chat. Trợ lý chỉ tạo bản đề xuất; đơn chỉ được tạo khi khách bấm Xác nhận đặt hàng trên thẻ đề xuất.',
            '## Theo dõi đơn', 'Khách xem trạng thái đơn ở mục Tài khoản > Đơn hàng, hoặc hỏi trợ lý "đơn của tôi đến đâu rồi".'];

        $h = config('ai.hitl');
        $ai = ['# Quyền hạn của trợ lý AI', '## Trợ lý làm được gì',
            'Tư vấn chọn chè theo ngân sách, khẩu vị, mục đích; tra cách pha, bảo quản; tra chính sách giao hàng, thanh toán, đổi trả; xem giỏ và đơn hàng của chính khách đã đăng nhập; soạn đề xuất đặt hàng hoặc yêu cầu hủy đơn để khách xác nhận.',
            '## Trợ lý không làm', 'Không đổi giá, không tạo mã giảm giá, không xem thông tin khách khác, không tự đặt đơn khi khách chưa bấm xác nhận, không tư vấn chữa bệnh.',
            '## Đơn cần cửa hàng duyệt', 'Đơn đặt qua trợ lý được chuyển nhân viên duyệt trước khi tạo khi: tổng từ '.Money::vnd($h['max_total']).'; mua sỉ (một sản phẩm từ '.$h['line_quantity'].' gói hoặc tổng từ '.$h['total_quantity'].' gói); thanh toán khi nhận hàng với tổng từ '.Money::vnd($h['cod_max_total']).'; hoặc có yêu cầu đặc biệt như xuất hóa đơn VAT, chiết khấu, in logo, giao gấp.'];

        $privacy = ['# Chính sách bảo mật thông tin', '## Thông tin thu thập', 'Họ tên, email, số điện thoại và địa chỉ giao hàng, chỉ dùng để xử lý đơn và chăm sóc khách hàng.',
            '## Bảo vệ dữ liệu', 'Mật khẩu được mã hóa một chiều. Cửa hàng không lưu thông tin thẻ. Trợ lý ẩn email, số điện thoại trước khi gửi cho mô hình AI.',
            '## Trò chuyện với trợ lý', 'Nội dung trò chuyện của khách đăng nhập được lưu để khách xem lại và để cải thiện tư vấn; khách có thể xóa hội thoại.'];

        $policy = fn (string $key, array $lines, string $url, string $kw) => [
            'source_key' => "policy:{$key}", 'doc_type' => 'policy', 'source_id' => null, 'title' => ltrim($lines[0], '# '),
            'content' => implode("\n", $lines), 'meta' => ['url' => $url, 'keywords' => $kw],
        ];

        return [
            $policy('shipping', $shipping, '/chinh-sach/van-chuyen', 'phí ship, giao hàng, vận chuyển, miễn phí'),
            $policy('payment', $payment, '/chinh-sach/thanh-toan', 'thanh toán, COD, chuyển khoản, QR, SePay'),
            $policy('cancel', $cancel, '/tai-khoan/don-hang', 'hủy đơn, huỷ, cancel'),
            $policy('returns', $returns, '/chinh-sach/doi-tra', 'đổi trả, trả hàng, hoàn tiền'),
            $policy('ordering', $ordering, '/gio-hang', 'đặt hàng, mua hàng, giỏ hàng, theo dõi đơn'),
            $policy('ai-assistant', $ai, '/tu-van', 'trợ lý, AI, chatbot, quyền hạn, duyệt đơn'),
            $policy('privacy', $privacy, '/chinh-sach/bao-mat', 'bảo mật, quyền riêng tư, dữ liệu cá nhân'),
        ];
    }
}
