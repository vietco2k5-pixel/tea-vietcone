<?php

namespace App\Domain\Advisor\Llm;

use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Intent;
use App\Domain\Catalog\Enums\Packaging;
use App\Domain\Catalog\Enums\Purpose;
use App\Domain\Catalog\Enums\Taste;
use App\Domain\Catalog\Enums\TeaType;

/** Nhờ LLM trích ý định và tiêu chí thành JSON theo schema cố định; giá trị ngoài miền bị bỏ. */
class LlmExtractor
{
    public function __construct(private readonly LlmClient $llm) {}

    /**
     * @return array{intent: Intent, criteria: Criteria}
     *
     * @throws LlmUnavailable
     */
    public function extract(string $text, Criteria $previous): array
    {
        $raw = $this->llm->chat([
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => 'Tiêu chí đã biết: '.json_encode($previous->toArray(), JSON_UNESCAPED_UNICODE)."\nCâu mới của khách: ".PiiScrubber::scrub($text)],
        ], json: true);

        if (! preg_match('/\{.*\}/s', $raw, $m)) {
            throw new LlmUnavailable('LLM không trả JSON.');
        }
        $data = json_decode($m[0], true);
        if (! is_array($data)) {
            throw new LlmUnavailable('JSON của LLM hỏng.');
        }
        $intent = Intent::tryFrom((string) ($data['intent'] ?? ''));
        if (! $intent) {
            throw new LlmUnavailable('LLM trả ý định không hợp lệ.');
        }

        $int = fn (string $k, int $lo, int $hi) => isset($data[$k]) && is_numeric($data[$k]) && (int) $data[$k] >= $lo && (int) $data[$k] <= $hi ? (int) $data[$k] : null;
        $enum = fn (string $k, string $class) => isset($data[$k]) && is_string($data[$k]) && $class::tryFrom($data[$k]) ? $data[$k] : null;
        $types = array_values(array_filter((array) ($data['compare_types'] ?? []), fn ($t) => is_string($t) && TeaType::tryFrom($t)));

        return ['intent' => $intent, 'criteria' => new Criteria(
            maxBudget: $int('max_budget', 1, 100_000_000),
            minBudget: $int('min_budget', 1, 100_000_000),
            teaType: $enum('tea_type', TeaType::class),
            taste: $enum('taste', Taste::class),
            maxAstringency: $int('max_astringency', 1, 5),
            purpose: $enum('purpose', Purpose::class),
            weightG: $int('weight_g', 1, 5000),
            packaging: $enum('packaging', Packaging::class),
            compareTypes: $types,
        )];
    }

    private function systemPrompt(): string
    {
        $list = fn (string $class) => implode(', ', array_map(fn ($c) => $c->value, $class::cases()));

        return <<<TXT
        Bạn trích thông tin từ câu hỏi mua chè của khách cửa hàng chè Thái Nguyên. Chỉ trả về MỘT đối tượng JSON, không giải thích.
        Khóa và miền giá trị (không nhắc tới thì để null, không được đoán):
        - intent: một trong buy, brewing, storage, product_info, compare, policy, other
        - max_budget, min_budget: số nguyên VND ("200k" = 200000, "1tr5" = 1500000; "khoảng X" thì min = 0.8X, max = 1.2X; "đổi từ X lên Y" thì max = Y)
        - tea_type: {$list(TeaType::class)}
        - taste: {$list(Taste::class)}
        - max_astringency: 1..5 ("ít chát" = 2)
        - purpose: {$list(Purpose::class)} (biếu, tặng = qua_bieu)
        - weight_g: số gam
        - packaging: {$list(Packaging::class)}
        - compare_types: danh sách tea_type khi khách so sánh các loại
        Chỉ ghi thông tin có trong câu mới; tiêu chí đã biết chỉ để hiểu ngữ cảnh.
        TXT;
    }
}
