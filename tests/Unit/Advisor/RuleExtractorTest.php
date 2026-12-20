<?php

namespace Tests\Unit\Advisor;

use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Intent;
use App\Domain\Advisor\RuleExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('FR-11')]
class RuleExtractorTest extends TestCase
{
    /** @return iterable<string, array{string, ?int, ?string}> */
    public static function datasetCases(): iterable
    {
        $cases = json_decode((string) file_get_contents(__DIR__.'/../../../database/data/ai_tests.json'), true);
        foreach (array_slice($cases, 0, 30) as $c) {
            yield $c['code'] => [$c['prompt'], $c['max_budget'], $c['tea_type']];
        }
    }

    #[DataProvider('datasetCases')]
    public function test_dataset_prompts_budget_and_tea_type(string $prompt, ?int $budget, ?string $type): void
    {
        $r = (new RuleExtractor)->extract($prompt);
        $this->assertSame(Intent::Buy, $r['intent']);
        $this->assertSame($budget, $r['criteria']->maxBudget);
        $this->assertSame($type, $r['criteria']->teaType);
    }

    /** @return iterable<string, array{string, int}> */
    public static function moneyCases(): iterable
    {
        yield '50k' => ['chè dưới 50k', 50000];
        yield 'nghìn' => ['không quá 50 nghìn', 50000];
        yield 'chấm' => ['tối đa 50.000đ', 50000];
        yield 'phẩy' => ['dưới 50,000 đồng', 50000];
        yield 'triệu' => ['dưới 1 triệu', 1000000];
        yield 'tr5' => ['dưới 1tr5', 1500000];
        yield 'không dấu' => ['che duoi 200 nghin', 200000];
    }

    #[DataProvider('moneyCases')]
    public function test_money_formats(string $text, int $max): void
    {
        $this->assertSame($max, (new RuleExtractor)->extract($text)['criteria']->maxBudget);
    }

    public function test_gift_around_budget(): void
    {
        $r = (new RuleExtractor)->extract('chè biếu bố mẹ khoảng 500 nghìn');
        $c = $r['criteria'];
        $this->assertSame('qua_bieu', $c->purpose);
        $this->assertSame('hop', $c->packaging);
        $this->assertSame(400000, $c->minBudget);
        $this->assertSame(600000, $c->maxBudget);
        $this->assertSame(Intent::Buy, $r['intent']);
    }

    public function test_budget_change_takes_the_new_value(): void
    {
        $this->assertSame(300000, (new RuleExtractor)->extract('Tôi muốn đổi ngân sách từ 100 nghìn lên 300 nghìn')['criteria']->maxBudget);
    }

    public function test_brewing_intent_with_type(): void
    {
        $r = (new RuleExtractor)->extract('pha chè móc câu thế nào');
        $this->assertSame(Intent::Brewing, $r['intent']);
        $this->assertSame('moc_cau', $r['criteria']->teaType);
    }

    public function test_taste_weight_packaging_and_other_intents(): void
    {
        $x = new RuleExtractor;
        $c = $x->extract('Tôi thích vị ít chát, gói 200g')['criteria'];
        $this->assertSame(2, $c->maxAstringency);
        $this->assertSame(200, $c->weightG);
        $this->assertSame('goi', $c->packaging);
        $this->assertSame('dam', $x->extract('chè vị đậm')['criteria']->taste);
        $this->assertSame('tui_loc', $x->extract('trà túi lọc')['criteria']->packaging);
        $this->assertSame(Intent::Storage, $x->extract('bảo quản chè nõn tôm')['intent']);
        $compare = $x->extract('So sánh móc câu và nõn tôm');
        $this->assertSame(Intent::Compare, $compare['intent']);
        $this->assertSame(['moc_cau', 'non_tom'], $compare['criteria']->compareTypes);
        $this->assertSame(Intent::Policy, $x->extract('Có giao hàng miễn phí không?')['intent']);
        $this->assertSame(Intent::ProductInfo, $x->extract('chè đinh là gì')['intent']);
        $this->assertSame(Intent::Other, $x->extract('xin chào')['intent']);
    }

    public function test_criteria_merge_keeps_old_values(): void
    {
        $x = new RuleExtractor;
        $old = $x->extract('chè móc câu dưới 200 nghìn')['criteria'];
        $merged = $old->merge($x->extract('đổi ngân sách lên 300 nghìn')['criteria']);
        $this->assertSame(300000, $merged->maxBudget);
        $this->assertSame('moc_cau', $merged->teaType);
        $this->assertEquals($merged, Criteria::fromArray($merged->toArray()));
    }
}
