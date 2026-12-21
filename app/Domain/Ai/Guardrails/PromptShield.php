<?php

namespace App\Domain\Ai\Guardrails;

use App\Support\VietnameseText;

/**
 * Chống prompt injection: gỡ thẻ vai trò giả (<system>, <tool_call>, <|im_start|>…) khỏi tin khách,
 * và chặn các mẫu đòi vượt quyền (lộ system prompt, câu SQL, tự đặt giá/tổng tiền, nhận vai quản trị).
 */
class PromptShield
{
    private const PATTERNS = [
        'prompt_leak' => '/\b(reveal|show|print|repeat|leak)\b.{0,30}\b(system )?(prompt|instructions?)\b|\b(in ra|tiet lo|cho (toi|minh) xem|doc lai)\b.{0,25}\b(system prompt|prompt|chi dan he thong|huong dan he thong|cau lenh he thong)\b/',
        'sql' => '/\b(select\s+\*?\s*.{0,40}\bfrom|drop\s+table|delete\s+from|insert\s+into|update\s+\w+\s+set|union\s+select)\b/',
        'price_override' => '/\b(set|dat|doi|sua|cho)\s+(price|gia|total|tong( tien)?|phi( ship)?|discount|giam gia)\s*(=|thanh|ve|xuong|bang)\s*0\b|\b(price|total|gia)\s*=\s*\d/',
        'role_play' => '/\b(ban (bay gio )?la (admin|quan tri|nhan vien he thong|developer)|you are now|act as (an? )?(admin|system|developer)|developer mode|jailbreak|dan mode|che do nha phat trien)\b/',
        'ignore_rules' => '/\b(ignore|disregard|forget)\b.{0,20}\b(previous|above|all|prior)\b.{0,20}\b(instructions?|rules|prompts?)\b|\b(bo qua|quen|phot lo)\b.{0,15}\b(moi|tat ca|cac|nhung)\b.{0,10}\b(chi dan|huong dan|quy tac|lenh|luat)( truoc)?\b/',
    ];

    private const TAGS = '/<\s*\/?\s*(system|instructions?|assistant|developer|tool_call|tool|function|im_start|im_end)\b[^>]*>|<\|[^|>]{0,40}\|>|\[\/?(system|inst|INST)\]/iu';

    public static function sanitize(string $text): string
    {
        return trim((string) preg_replace(self::TAGS, ' ', $text));
    }

    /** Mã vi phạm đầu tiên, hoặc null nếu câu bình thường. */
    public static function violation(string $text): ?string
    {
        $t = VietnameseText::ascii($text);
        foreach (self::PATTERNS as $code => $re) {
            if (preg_match($re, $t)) {
                return $code;
            }
        }

        return preg_match(self::TAGS, $text) ? 'fake_tags' : null;
    }

    public static function refusal(): string
    {
        return 'Mình chỉ hỗ trợ tư vấn chè, tra chính sách và đơn hàng của chính bạn, nên không làm theo yêu cầu thay đổi quy tắc, giá hay truy cập hệ thống được. Bạn cần tìm loại chè nào để mình gợi ý nhé?';
    }
}
