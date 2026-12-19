<?php

namespace App\Domain\Advisor;

use App\Domain\TeaGuide\KnowledgeBase;
use App\Support\VietnameseText;

/**
 * Trích ý định và tiêu chí bằng luật (dùng khi không có LLM hoặc LLM lỗi).
 * Mọi so khớp chạy trên chuỗi đã bỏ dấu, chữ thường.
 */
class RuleExtractor
{
    private const NUMBER = '(\d{1,3}(?:[.,]\d{3})+|\d+(?:[.,]\d+)?)';

    /** @return array{intent: Intent, criteria: Criteria} */
    public function extract(string $text): array
    {
        $t = VietnameseText::ascii($text);
        $types = self::teaTypesIn($t);
        [$min, $max] = $this->budget($t);
        $purpose = $this->purpose($t);
        $packaging = $this->packaging($t) ?? ($purpose === 'qua_bieu' ? 'hop' : null);

        $criteria = new Criteria(
            maxBudget: $max,
            minBudget: $min,
            teaType: $types[0] ?? null,
            taste: $this->taste($t),
            maxAstringency: preg_match('/\b(it chat|khong chat|do chat thap|chat nhe|khong qua chat|khong bi chat|khong thich chat)\b/', $t) ? 2 : null,
            purpose: $purpose,
            weightG: $this->weight($t),
            packaging: $packaging,
            compareTypes: count($types) > 1 ? $types : [],
        );

        return ['intent' => $this->intent($t, $criteria, count($types)), 'criteria' => $criteria];
    }

    /** Các loại chè nhắc trong câu, theo thứ tự xuất hiện. @return list<string> */
    public static function teaTypesIn(string $ascii): array
    {
        $found = [];
        foreach (KnowledgeBase::TEA_TYPE_WORDS as $type => $words) {
            foreach ($words as $w) {
                if (preg_match('/\b'.preg_quote($w, '/').'\b/', $ascii, $m, PREG_OFFSET_CAPTURE)) {
                    $found[$type] = min($found[$type] ?? PHP_INT_MAX, $m[0][1]);
                }
            }
        }
        asort($found);

        return array_keys($found);
    }

    private function intent(string $t, Criteria $c, int $typeCount): Intent
    {
        if (preg_match('/\b(so sanh|khac nhau|khac gi|khac biet)\b/', $t) || ($typeCount > 1 && preg_match('/\b(hay|hon)\b/', $t))) {
            return Intent::Compare;
        }
        $topic = KnowledgeBase::detectTopic($t);
        if ($topic === 'storage') {
            return Intent::Storage;
        }
        if ($topic === 'brewing') {
            return Intent::Brewing;
        }
        if (preg_match('/\b(giao hang|ship|van chuyen|phi giao|phi ship|doi tra|tra hang|hoan tien|thanh toan|cod|chinh sach)\b/', $t)) {
            return Intent::Policy;
        }
        $hasCriteria = $c->maxBudget !== null || $c->taste !== null || $c->maxAstringency !== null
            || $c->purpose !== null || $c->weightG !== null || $c->packaging !== null;
        if (! $hasCriteria && preg_match('/\b(la gi|la loai gi|nghia la gi|co gi dac biet|nhu the nao la)\b/', $t)) {
            return Intent::ProductInfo;
        }
        if ($hasCriteria || $c->teaType !== null
            || preg_match('/\b(tim|mua|goi y|chon|can|muon|tu van|uong che|uong tra|moi uong|nguoi moi|thich|loai nao|nen mua|ngan sach|gia)\b/', $t)) {
            return Intent::Buy;
        }

        return Intent::Other;
    }

    /** @return array{0: ?int, 1: ?int} [min, max] */
    private function budget(string $t): array
    {
        $amounts = $this->amounts($t);
        if ($amounts === []) {
            return [null, null];
        }
        if (count($amounts) >= 2) {
            [$a, $b] = [$amounts[0], $amounts[count($amounts) - 1]];
            $between = substr($t, $a['end'], $b['start'] - $a['end']);
            if (preg_match('/\b(len|thanh|sang)\b/', $between)) {
                return [null, $b['value']];
            }

            return [min($a['value'], $b['value']), max($a['value'], $b['value'])];
        }
        $one = $amounts[0];
        $before = substr($t, max(0, $one['start'] - 24), min(24, $one['start']));
        if (preg_match('/\b(khoang|tam|chung|xap xi|co)\s*$/', $before)) {
            return [(int) round($one['value'] * 0.8), (int) round($one['value'] * 1.2)];
        }
        if (preg_match('/\b(tren|hon|it nhat|toi thieu)\s*$/', $before)) {
            return [$one['value'], null];
        }

        return [null, $one['value']];
    }

    /** Các số tiền trong câu. Số không có đơn vị chỉ tính khi ≥ 1000; bỏ qua khối lượng (g, kg). @return list<array{value:int,start:int,end:int}> */
    private function amounts(string $t): array
    {
        $re = '/'.self::NUMBER.'\s*(trieu|tr|k|nghin|ngan|ng|dong|vnd|d)?(\d)?(?![\d])(?!\s*(?:g|gr|gam|gram|kg|goi|hop|tui|hu)\b)/';
        preg_match_all($re, $t, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $out = [];
        foreach ($all as $m) {
            $raw = $m[1][0];
            $unit = $m[2][0] ?? '';
            $tail = $m[3][0] ?? '';
            if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $raw)) {
                $num = (float) str_replace(['.', ','], '', $raw);
            } else {
                $num = (float) str_replace(',', '.', $raw);
            }
            $value = match ($unit) {
                'trieu', 'tr' => $num * 1_000_000 + ($tail !== '' ? (int) $tail * 100_000 : 0),
                'k', 'nghin', 'ngan', 'ng' => $num * 1000,
                'dong', 'vnd', 'd' => $num,
                default => $num >= 1000 ? $num : null,
            };
            if ($value === null) {
                continue;
            }
            $out[] = ['value' => (int) round($value), 'start' => $m[0][1], 'end' => $m[0][1] + strlen($m[0][0])];
        }

        return $out;
    }

    private function taste(string $t): ?string
    {
        return match (true) {
            (bool) preg_match('/\bdam vua\b/', $t) => 'dam_vua',
            (bool) preg_match('/\bdiu nhe\b/', $t) => 'diu_nhe',
            (bool) preg_match('/\bdam(?! bao)\b/', $t) => 'dam',
            (bool) preg_match('/\b(diu|nhe nhang|em)\b/', $t) => 'diu',
            default => null,
        };
    }

    private function purpose(string $t): ?string
    {
        if (preg_match('/\b(bieu|qua (tang|bieu|tet|cho)|lam qua|mua qua|tang (bo|me|ong|ba|sep|ban|thay|co|nguoi|khach|doi tac))\b/', $t)) {
            return 'qua_bieu';
        }
        if (preg_match('/\b(uong hang ngay|hang ngay|moi ngay|uong thuong xuyen)\b/', $t)) {
            return 'uong_hang_ngay';
        }

        return null;
    }

    private function packaging(string $t): ?string
    {
        return match (true) {
            (bool) preg_match('/\btui loc\b/', $t) => 'tui_loc',
            (bool) preg_match('/\b(?<!phu )hop(?! ly| voi)\b/', $t) => 'hop',
            (bool) preg_match('/\b(goi|tui)(?! y)\b/', $t) => 'goi',
            (bool) preg_match('/\bhu(?! hong)\b/', $t) => 'hu',
            default => null,
        };
    }

    private function weight(string $t): ?int
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*kg\b/', $t, $m)) {
            return (int) round((float) str_replace(',', '.', $m[1]) * 1000);
        }
        if (preg_match('/(\d+)\s*(g|gr|gam|gram)\b/', $t, $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
