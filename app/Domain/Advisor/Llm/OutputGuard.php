<?php

namespace App\Domain\Advisor\Llm;

use App\Domain\Advisor\AdvisorReply;

/** Kiểm lời LLM: mã sản phẩm và số tiền phải thuộc dữ liệu backend đưa vào; không được nói "chữa". */
class OutputGuard
{
    public function accept(string $text, AdvisorReply $draft): bool
    {
        if (mb_stripos($text, 'chữa') !== false) {
            return false;
        }

        $skus = array_map(fn ($m) => strtoupper($m->variant->sku), $draft->matches);
        preg_match_all('/\bTC\d{3}\b/i', $text, $found);
        foreach ($found[0] as $sku) {
            if (! in_array(strtoupper($sku), $skus, true)) {
                return false;
            }
        }

        $allowed = array_map(fn ($m) => $m->variant->price, $draft->matches);
        array_push($allowed, $draft->criteria->maxBudget, $draft->criteria->minBudget);
        $allowed = array_filter($allowed, fn ($v) => $v !== null);
        foreach ($this->amounts($text) as $amount) {
            if ($amount >= 1000 && ! in_array($amount, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<int> */
    private function amounts(string $text): array
    {
        $out = [];
        // "1tr2" = 1,2 triệu.
        preg_match_all('/(?<![\d.,])(\d+)\s*tr(\d)(?![\d\p{L}])/iu', $text, $mil, PREG_SET_ORDER);
        foreach ($mil as $m) {
            $out[] = (int) $m[1] * 1_000_000 + (int) $m[2] * 100_000;
        }
        $text = preg_replace('/(?<![\d.,])\d+\s*tr\d(?![\d\p{L}])/iu', ' ', $text);
        // Số có dấu ngăn cách hàng nghìn (650.000) là số tiền dù không ghi đơn vị.
        preg_match_all('/(?<![\d.,])(\d{1,3}(?:[.,]\d{3})+)(?![\d.,]*\d)(?!\s*(?:triệu|tr|nghìn|ngàn|k)(?![\p{L}]))/iu', $text, $bare);
        foreach ($bare[1] as $raw) {
            $out[] = (int) str_replace(['.', ','], '', $raw);
        }
        preg_match_all('/(\d{1,3}(?:[.,]\d{3})+|\d+(?:[.,]\d+)?)\s*(triệu|tr|nghìn|ngàn|k|đồng|₫|đ|vnđ|vnd)(?![\p{L}])/iu', $text, $all, PREG_SET_ORDER);
        foreach ($all as $m) {
            $raw = $m[1];
            $num = preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $raw) ? (float) str_replace(['.', ','], '', $raw) : (float) str_replace(',', '.', $raw);
            $out[] = (int) round(match (mb_strtolower($m[2])) {
                'triệu', 'tr' => $num * 1_000_000,
                'nghìn', 'ngàn', 'k' => $num * 1000,
                default => $num,
            });
        }

        return $out;
    }
}
