<?php

namespace App\Domain\TeaGuide;

use App\Support\VietnameseText;
use Illuminate\Support\Collection;

/**
 * Tìm kiến thức chè cho trợ lý: chỉ trong các mục đang bật, khớp không dấu.
 * Biết loại chè thì loại bỏ mục của loại khác; mục chung (không gắn loại) vẫn dùng được.
 */
class KnowledgeBase
{
    /** Từ khóa (không dấu) nhận biết loại chè trong câu hỏi. */
    public const TEA_TYPE_WORDS = [
        'moc_cau' => ['moc cau'],
        'non_tom' => ['non tom'],
        'dinh' => ['che dinh', 'tra dinh', 'tom dinh'],
        'dac_san' => ['dac san', 'che xanh'],
        'tuyen_chon' => ['tuyen chon'],
    ];

    private const TOPIC_WORDS = [
        'storage' => ['bao quan', 'cat giu', 'de lau', 'giu huong', 'am moc'],
        'brewing' => ['pha', 'ham', 'nhiet do', 'nuoc soi', 'bao nhieu gam', 'am chen'],
    ];

    /** @return Collection<int, TeaKnowledge> */
    public function search(string $text, ?string $teaType, ?string $topic, int $limit = 2): Collection
    {
        $q = VietnameseText::ascii($text);
        $teaType ??= self::detectTeaType($q);
        $topic ??= self::detectTopic($q);

        return TeaKnowledge::query()->where('is_active', true)
            ->when($teaType, fn ($w) => $w->where(fn ($x) => $x->where('tea_type', $teaType)->orWhereNull('tea_type')))
            ->get()
            ->map(function (TeaKnowledge $k) use ($q, $teaType, $topic) {
                $score = 0;
                if ($teaType && $k->tea_type === $teaType) {
                    $score += 5;
                }
                if ($topic && $k->topic === $topic) {
                    $score += 3;
                }
                foreach (array_filter(explode(' ', VietnameseText::ascii($k->keywords.' '.$k->title))) as $w) {
                    if (mb_strlen($w) > 2 && str_contains($q, $w)) {
                        $score++;
                    }
                }

                return [$k, $score];
            })
            ->filter(fn ($p) => $p[1] > 0 && (! $topic || $p[0]->topic === $topic || $p[0]->topic === 'general'))
            ->sortByDesc(fn ($p) => $p[1])->take($limit)->map(fn ($p) => $p[0])->values();
    }

    public static function detectTeaType(string $asciiText): ?string
    {
        foreach (self::TEA_TYPE_WORDS as $type => $words) {
            foreach ($words as $w) {
                if (preg_match('/\b'.preg_quote($w, '/').'\b/', $asciiText)) {
                    return $type;
                }
            }
        }

        return null;
    }

    public static function detectTopic(string $asciiText): ?string
    {
        foreach (self::TOPIC_WORDS as $topic => $words) {
            foreach ($words as $w) {
                if (preg_match('/\b'.preg_quote($w, '/').'\b/', $asciiText)) {
                    return $topic;
                }
            }
        }

        return null;
    }
}
