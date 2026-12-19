<?php

namespace App\Domain\Advisor\Evaluation;

/** Một tình huống trong database/data/ai_tests.json (sheet ai_tests). */
final class EvaluationCase
{
    /** @param list<string> $expectedSkus */
    public function __construct(
        public readonly string $code,
        public readonly string $prompt,
        public readonly ?int $maxBudget,
        public readonly ?string $teaType,
        public readonly array $expectedSkus,
        public readonly string $expectedBehavior,
    ) {}

    /** @return list<EvaluationCase> */
    public static function all(): array
    {
        $rows = json_decode((string) file_get_contents(database_path('data/ai_tests.json')), true);

        return array_map(fn (array $r) => new EvaluationCase(
            $r['code'], $r['prompt'], $r['max_budget'], $r['tea_type'], $r['expected_skus'] ?? [], $r['expected_behavior'] ?? '',
        ), $rows);
    }

    public function number(): int
    {
        return (int) substr($this->code, 2);
    }
}
