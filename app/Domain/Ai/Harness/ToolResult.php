<?php

namespace App\Domain\Ai\Harness;

/**
 * Kết quả một lần gọi công cụ. data: gửi lại cho LLM (không chứa SĐT/địa chỉ đầy đủ);
 * summary: câu tóm tắt tiếng Việt cho nhật ký và lời dự phòng; cards: thẻ hiển thị cho khách.
 */
final class ToolResult
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $cards
     * @param  array<int, list<string>>  $products  variant_id => lý do (thẻ sản phẩm)
     * @param  list<array{title: string, url: ?string}>  $sources
     */
    public function __construct(
        public readonly string $status,
        public readonly array $data,
        public readonly string $summary,
        public readonly array $cards = [],
        public readonly array $products = [],
        public readonly array $sources = [],
    ) {}

    public static function ok(array $data, string $summary, array $cards = [], array $products = [], array $sources = []): self
    {
        return new self('ok', $data, $summary, $cards, $products, $sources);
    }

    public static function denied(string $message, string $status = 'denied'): self
    {
        return new self($status, ['status' => $status, 'message' => $message], $message);
    }

    public static function loginRequired(): self
    {
        $msg = 'Khách chưa đăng nhập. Mời khách đăng nhập để dùng chức năng này.';

        return new self('login_required', ['status' => 'login_required', 'message' => $msg], 'Bạn cần đăng nhập để mình xem giỏ hàng, đơn hàng hoặc đặt hàng giúp bạn.',
            [['type' => 'login', 'message' => 'Đăng nhập để trợ lý xem giỏ hàng, đơn hàng và đặt hàng giúp bạn.']]);
    }

    public static function error(string $message): self
    {
        return new self('error', ['status' => 'error', 'message' => $message], $message);
    }
}
