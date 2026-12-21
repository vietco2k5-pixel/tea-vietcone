<?php

namespace App\Domain\Ai\Harness;

use App\Domain\Advisor\Llm\OutputGuard;

/**
 * Kiểm lời cuối của agent: mọi số tiền (≥ 1.000 ₫) và mã SKU phải xuất hiện trong dữ liệu công cụ đã trả,
 * câu của khách hoặc lời trợ lý đã kiểm ở lượt trước; không được nói chè "chữa" bệnh; không lộ thuật ngữ nội bộ.
 */
class AnswerGuard
{
    private const JARGON = '/\b(tool_call|function call|system prompt|propose_order|search_products|search_knowledge|ai_action_requests|RAG|BM25|embedding)\b/iu';

    public function __construct(private readonly OutputGuard $amounts) {}

    /** @param list<string> $evidence các chuỗi được phép trích số (JSON dữ liệu công cụ, câu khách, lời cũ) */
    public function accept(string $answer, array $evidence): bool
    {
        if (trim($answer) === '' || mb_stripos($answer, 'chữa') !== false || preg_match(self::JARGON, $answer)) {
            return false;
        }
        $haystack = implode("\n", $evidence);
        $allowed = [];
        foreach ($evidence as $e) {
            foreach ($this->amounts->amounts($e) as $a) {
                $allowed[$a] = true;
            }
            preg_match_all('/(?<![\d.,])\d{4,}(?![\d.,]?\d)/', $e, $raw); // số nguyên trong JSON (90000)
            foreach ($raw[0] as $n) {
                $allowed[(int) $n] = true;
            }
        }
        foreach ($this->amounts->amounts($answer) as $amount) {
            if ($amount >= 1000 && ! isset($allowed[$amount])) {
                return false;
            }
        }
        preg_match_all('/\bTC\d{3,}\b/i', $answer, $skus);
        foreach ($skus[0] as $sku) {
            if (stripos($haystack, $sku) === false) {
                return false;
            }
        }

        return true;
    }
}
