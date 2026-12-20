<?php

namespace Tests\Feature\Advisor;

use App\Domain\Advisor\AdvisorReply;
use App\Domain\Advisor\AdvisorService;
use App\Domain\Advisor\Criteria;
use App\Domain\Advisor\Intent;
use App\Domain\Advisor\Llm\OutputGuard;
use App\Domain\Advisor\Llm\PiiScrubber;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-11')]
class LlmLayerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://api.orcarouter.ai/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['advisor.api_key' => 'test-key', 'advisor.base_url' => 'https://api.orcarouter.ai/v1', 'advisor.model' => 'orcarouter/free']);
        $p = Product::factory()->create(['name' => 'Chè móc câu thử', 'tea_type' => 'moc_cau', 'taste' => 'dam']);
        $v = ProductVariant::factory()->for($p)->create(['sku' => 'TC001', 'price' => 90000]);
        DB::table('stock_levels')->insert(['variant_id' => $v->id, 'on_hand' => 5, 'reserved' => 0, 'low_stock_threshold' => 1, 'updated_at' => now()]);
    }

    private static function completion(string $content): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $content]]]];
    }

    private function respond(string $text): AdvisorReply
    {
        return app(AdvisorService::class)->respond($text, new Criteria, null);
    }

    public function test_without_key_uses_rules_and_sends_nothing(): void
    {
        config(['advisor.api_key' => null]);
        $r = $this->respond('chè móc câu dưới 100 nghìn');
        $this->assertSame('rules', $r->mode);
        $this->assertSame(Intent::Buy, $r->intent);
        $this->assertSame('TC001', $r->matches[0]->variant->sku);
        $this->assertStringContainsString('90.000', $r->text);
        Http::assertNothingSent();
    }

    public function test_llm_criteria_used_when_valid(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(self::completion('{"intent":"buy","tea_type":"moc_cau","max_budget":100000,"taste":"dam","packaging":"thung"}'))
            ->push(self::completion('Ông nội thích vị đậm thì Chè móc câu thử, giá 90.000 đ, là lựa chọn hợp lý.'))]);

        $r = $this->respond('ông nội tôi hay uống loại xoăn như lưỡi câu, vị đậm');
        $this->assertSame('llm', $r->mode);
        $this->assertFalse($r->guarded);
        $this->assertSame('moc_cau', $r->criteria->teaType);
        $this->assertSame(100000, $r->criteria->maxBudget);
        $this->assertNull($r->criteria->packaging, 'giá trị ngoài miền bị bỏ');
        $this->assertStringContainsString('Ông nội thích vị đậm', $r->text);
        Http::assertSentCount(2);
    }

    public function test_malformed_json_falls_back_to_rules(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Xin lỗi, tôi không hiểu.'))]);
        $r = $this->respond('chè móc câu dưới 100 nghìn');
        $this->assertSame('rules', $r->mode);
        $this->assertSame(100000, $r->criteria->maxBudget);
        $this->assertSame('TC001', $r->matches[0]->variant->sku);
        Http::assertSentCount(1);
    }

    public function test_timeout_or_429_falls_back_to_rules(): void
    {
        Http::fake([self::URL => Http::response(['error' => 'rate limited'], 429)]);
        $this->assertSame('rules', $this->respond('chè móc câu dưới 100 nghìn')->mode);

        Http::fake([self::URL => fn () => throw new ConnectionException('Operation timed out')]);
        $r = $this->respond('chè móc câu dưới 100 nghìn');
        $this->assertSame('rules', $r->mode);
        $this->assertCount(1, $r->matches);
    }

    public function test_pii_is_scrubbed_before_llm(): void
    {
        $this->assertSame('gọi [đã ẩn] hoặc [đã ẩn], thẻ [đã ẩn]', PiiScrubber::scrub('gọi 0912 345 678 hoặc a@b.vn, thẻ 4111111111111111'));

        Http::fake([self::URL => Http::response(self::completion('{"intent":"buy","tea_type":"moc_cau"}'))]);
        $this->respond('Số tôi 0912345678, email a@b.vn, +84912345678, tìm chè móc câu');
        Http::assertSent(fn (Request $r) => ! str_contains($r->body(), '0912345678') && ! str_contains($r->body(), 'a@b.vn') && ! str_contains($r->body(), '912345678'));
    }

    public function test_scrubber_masks_phone_without_leading_zero(): void
    {
        $out = PiiScrubber::scrub('sđt 912345678 nhé, chè 200 nghìn');
        $this->assertStringNotContainsString('912345678', $out);
        $this->assertStringContainsString('200 nghìn', $out);
    }

    public function test_reply_with_unknown_price_is_replaced(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(self::completion('{"intent":"buy","tea_type":"moc_cau","max_budget":100000}'))
            ->push(self::completion('Chè móc câu thử đang giảm còn 50.000 đ, mua ngay!'))]);

        $r = $this->respond('chè móc câu dưới 100 nghìn');
        $this->assertTrue($r->guarded);
        $this->assertStringNotContainsString('50.000', $r->text);
        $this->assertStringContainsString('90.000', $r->text);

        $guard = new OutputGuard;
        $this->assertTrue($guard->accept('Giá 90.000đ, vừa ngân sách 100 nghìn.', $r));
        $this->assertFalse($guard->accept('Chè này chữa mất ngủ.', $r));
        $this->assertFalse($guard->accept('Chỉ 1 triệu thôi.', $r));
        $this->assertFalse($guard->accept('Giá 650.000₫ thôi.', $r));
        $this->assertFalse($guard->accept('Giá chỉ 650.000 cho gói này.', $r));
        $this->assertFalse($guard->accept('Khoảng 1tr2 một cân.', $r));
        $this->assertTrue($guard->accept('Giá 90.000₫, gói 90.000.', $r));
    }

    public function test_reply_with_unknown_sku_is_replaced(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(self::completion('{"intent":"buy","tea_type":"moc_cau"}'))
            ->push(self::completion('Bạn nên lấy mã TC999 nhé.'))]);

        $r = $this->respond('chè móc câu');
        $this->assertTrue($r->guarded);
        $this->assertStringNotContainsString('TC999', $r->text);
        $this->assertTrue((new OutputGuard)->accept('Mã TC001 là hợp.', $r));
    }

    public function test_retries_once_without_response_format_on_400(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(['error' => ['message' => 'response_format is not supported']], 400)
            ->push(self::completion('{"intent":"buy","tea_type":"moc_cau"}'))
            ->push(self::completion('Chè móc câu thử giá 90.000 đ.'))]);

        $r = $this->respond('chè móc câu');
        $this->assertSame('llm', $r->mode);
        $sent = Http::recorded()->map(fn ($pair) => $pair[0]->data());
        $this->assertSame(['type' => 'json_object'], $sent[0]['response_format']);
        $this->assertArrayNotHasKey('response_format', $sent[1]);
        $this->assertSame('orcarouter/free', $sent[0]['model']);
        $this->assertSame('Bearer test-key', Http::recorded()[0][0]->header('Authorization')[0]);
    }
}
