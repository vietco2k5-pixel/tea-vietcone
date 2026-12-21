<?php

namespace App\Domain\Ai\Kb;

use App\Support\VietnameseText;

/**
 * Tách từ cho BM25 tiếng Việt: bỏ dấu, chữ thường, bỏ dấu câu và từ dừng, thêm bigram ghép âm tiết liền kề
 * (tiếng Việt nhiều từ hai âm tiết như "móc câu", "nõn tôm", "giao hàng").
 */
class VietnameseTokenizer
{
    private const STOPWORDS = [
        'a', 'ai', 'anh', 'ba', 'ban', 'bi', 'bo', 'boi', 'cac', 'cai', 'can', 'chi', 'cho', 'chu', 'co', 'con', 'cua', 'cung',
        'da', 'dang', 'day', 'de', 'den', 'deu', 'di', 'do', 'duoc', 'em', 'gi', 'giup', 'ha', 'hay', 'het', 'ho', 'hoi', 'khi', 'la',
        'lai', 'lam', 'len', 'luc', 'ma', 'minh', 'mot', 'muon', 'nao', 'nay', 'neu', 'nha', 'nhe', 'nhi', 'nho', 'nhu', 'nhung',
        'noi', 'o', 'oi', 'qua', 'ra', 'rang', 'roi', 'sao', 'se', 'shop', 'tai', 'thay', 'the', 'thi', 'tren', 'trong', 'tu', 'toi',
        'va', 'vao', 'van', 'vay', 've', 'vi', 'voi', 'vua', 'xin', 'ah', 'ak', 'ko', 'k', 'khong', 'cac', 'nhieu', 'it',
    ];

    /** @return list<string> */
    public static function tokens(string $text, bool $bigrams = true): array
    {
        $ascii = VietnameseText::ascii($text);
        $ascii = preg_replace('/[^a-z0-9\s]+/', ' ', $ascii);
        $words = array_values(array_filter(explode(' ', (string) $ascii), fn ($w) => $w !== ''));
        $stop = array_flip(self::STOPWORDS);

        $out = [];
        $prev = null;
        foreach ($words as $w) {
            if (isset($stop[$w])) {
                $prev = null;

                continue;
            }
            $out[] = $w;
            if ($bigrams && $prev !== null) {
                $out[] = $prev.'_'.$w;
            }
            $prev = $w;
        }

        return $out;
    }

    public static function searchText(string $text): string
    {
        return implode(' ', self::tokens($text));
    }
}
