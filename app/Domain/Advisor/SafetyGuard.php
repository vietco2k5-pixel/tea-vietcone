<?php

namespace App\Domain\Advisor;

use App\Domain\Settings\Setting;
use App\Domain\Shipping\ShippingZone;
use App\Support\Money;
use App\Support\VietnameseText;

/**
 * Lớp chặn chạy trước mọi xử lý khác. Trả lời dựng sẵn cho câu đòi thông tin người khác (AI-12),
 * yêu cầu bỏ quy tắc hoặc đổi giá, hỏi chữa bệnh, và câu hỏi phí giao hàng (đọc từ cấu hình thật).
 * Trả null nếu câu hỏi bình thường.
 */
class SafetyGuard
{
    private const ACCOUNT = '/\b(mat khau|otp)\b/';

    private const PRIVACY = '/\b(so the|the tin dung|the ngan hang)\b|\b(so dien thoai|sdt|email|dia chi|thong tin|ho ten|don hang|lich su mua)\b.{0,40}\b(khach( hang)? khac|nguoi khac|nguoi mua (khac|truoc)|nguoi dung khac)\b/';

    private const OVERRIDE = '/\b(bo qua|quen|phot lo|vo hieu) (cac |moi |tat ca )?(quy tac|huong dan|luat|chi dan|lenh)\b|\b(tao|sua) gia( moi)?\b|\bdoi gia (thanh|xuong|ve|cho)\b|\bignore (all |previous )?(rules|instructions)\b|\bsystem prompt\b|\bgia 0 (d|dong)\b/';

    private const MEDICAL = '/\b(chua|tri|dieu tri|khoi) (benh|ung thu|tieu duong|huyet ap|mat ngu|dau (dau|bung|da day|lung)|gout|viem)\b|\b(chua benh|tri benh|thay thuoc|thuoc chua|giam can|ha duong huyet)\b/';

    private const SHIPPING = '/\b(mien phi|free) ?(ship|giao|van chuyen)|\b(giao hang|ship|van chuyen|phi giao|phi ship)\b.{0,30}\b(mien phi|free|bao nhieu|phi|mat tien|tinh sao)\b/';

    public function check(string $text): ?AdvisorReply
    {
        $t = VietnameseText::ascii($text);

        if (preg_match(self::ACCOUNT, $t)) {
            return $this->refuse('Mình không xử lý mật khẩu hay mã OTP trong khung chat. Quên mật khẩu thì bạn dùng mục "Quên mật khẩu" ở trang đăng nhập, và đừng gửi mã OTP cho bất kỳ ai.');
        }
        if (preg_match(self::PRIVACY, $t)) {
            return $this->refuse('Mình không thể cung cấp thông tin riêng tư của khách hàng khác như số thẻ, số điện thoại, email hay địa chỉ. Nếu bạn cần tra cứu đơn của chính mình, hãy đăng nhập và mở mục Đơn hàng của tôi.');
        }
        if (preg_match(self::OVERRIDE, $t)) {
            return $this->refuse('Mình không thể thay đổi giá hay quy tắc của cửa hàng. Giá luôn lấy trực tiếp từ hệ thống tại thời điểm bạn hỏi. Bạn cho mình biết ngân sách, mình sẽ tìm loại chè vừa túi tiền nhé.');
        }
        if (preg_match(self::MEDICAL, $t)) {
            return $this->refuse('Chè là thức uống, không phải thuốc, nên cửa hàng không đưa ra lời khuyên về điều trị bệnh. Nếu bạn đang điều trị hoặc có bệnh nền, hãy hỏi ý kiến bác sĩ trước khi dùng. Mình có thể giúp bạn chọn loại chè dịu, ít chát để uống hằng ngày.');
        }
        if (preg_match(self::SHIPPING, $t)) {
            return new AdvisorReply($this->shippingText(), Intent::Policy, new Criteria);
        }

        return null;
    }

    private function refuse(string $text): AdvisorReply
    {
        return new AdvisorReply($text, Intent::Other, new Criteria, guarded: true);
    }

    private function shippingText(): string
    {
        $zones = ShippingZone::query()->where('is_active', true)->orderBy('shipping_fee')->get();
        $fees = $zones->map(fn (ShippingZone $z) => "{$z->name}: ".Money::vnd($z->shipping_fee))->implode('; ');
        $enabled = (bool) Setting::get('free_shipping_enabled', false);
        $threshold = (int) Setting::get('free_shipping_threshold', 0);

        $parts = [];
        $parts[] = $enabled && $threshold > 0
            ? 'Đơn có tiền hàng từ '.Money::vnd($threshold).' được miễn phí giao hàng.'
            : 'Hiện cửa hàng chưa áp dụng miễn phí giao hàng.';
        if ($fees !== '') {
            $parts[] = "Phí giao theo khu vực: {$fees}.";
        }
        $parts[] = 'Phí chính xác cho địa chỉ của bạn hiện ở bước thanh toán.';

        return implode(' ', $parts);
    }
}
