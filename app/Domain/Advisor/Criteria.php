<?php

namespace App\Domain\Advisor;

/** Tiêu chí chọn chè trích từ hội thoại. Bất biến; merge() trả bản mới. */
final class Criteria
{
    /** @param list<string> $compareTypes */
    public function __construct(
        public readonly ?int $maxBudget = null,
        public readonly ?int $minBudget = null,
        public readonly ?string $teaType = null,
        public readonly ?string $taste = null,
        public readonly ?int $maxAstringency = null,
        public readonly ?string $purpose = null,
        public readonly ?int $weightG = null,
        public readonly ?string $packaging = null,
        public readonly array $compareTypes = [],
    ) {}

    /** Giá trị khác null (hoặc danh sách khác rỗng) của $newer đè lên giá trị cũ. */
    public function merge(Criteria $newer): Criteria
    {
        $old = $this->toArray();
        foreach ($newer->toArray() as $k => $v) {
            if ($v !== null && $v !== []) {
                $old[$k] = $v;
            }
        }
        // Ngân sách mới chỉ có mức trên thì bỏ mức dưới cũ, tránh khoảng giá mâu thuẫn.
        if ($newer->maxBudget !== null && $newer->minBudget === null) {
            $old['min_budget'] = null;
        }

        return self::fromArray($old);
    }

    public function isEmpty(): bool
    {
        return $this->toArray() === self::fromArray([])->toArray();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'max_budget' => $this->maxBudget,
            'min_budget' => $this->minBudget,
            'tea_type' => $this->teaType,
            'taste' => $this->taste,
            'max_astringency' => $this->maxAstringency,
            'purpose' => $this->purpose,
            'weight_g' => $this->weightG,
            'packaging' => $this->packaging,
            'compare_types' => $this->compareTypes,
        ];
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): Criteria
    {
        $int = fn (string $k) => isset($a[$k]) && is_numeric($a[$k]) ? (int) $a[$k] : null;
        $str = fn (string $k) => isset($a[$k]) && is_string($a[$k]) && $a[$k] !== '' ? $a[$k] : null;

        return new Criteria(
            maxBudget: $int('max_budget'),
            minBudget: $int('min_budget'),
            teaType: $str('tea_type'),
            taste: $str('taste'),
            maxAstringency: $int('max_astringency'),
            purpose: $str('purpose'),
            weightG: $int('weight_g'),
            packaging: $str('packaging'),
            compareTypes: array_values(array_filter((array) ($a['compare_types'] ?? []), 'is_string')),
        );
    }
}
