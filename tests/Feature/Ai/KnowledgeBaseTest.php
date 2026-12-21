<?php

namespace Tests\Feature\Ai;

use App\Domain\Ai\Kb\HybridSearch;
use App\Domain\Ai\Kb\KbChunk;
use App\Domain\Ai\Kb\KbDocument;
use App\Domain\Ai\Kb\KbSync;
use App\Domain\Catalog\Product;
use Database\Seeders\TeaKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('AI-RAG')]
class KnowledgeBaseTest extends TestCase
{
    use AiTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seedShipping();
        $this->seed(TeaKnowledgeSeeder::class);
        config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET', 'ai.kb.embedding_model' => '']);
    }

    public function test_sync_builds_documents_from_live_data_and_is_delta(): void
    {
        $v = $this->teaVariant('Chè móc câu đặc biệt', 'moc_cau', 120000);
        $r = app(KbSync::class)->run();
        $this->assertGreaterThan(0, $r['chunks']);
        $this->assertDatabaseHas('kb_documents', ['source_key' => "product:{$v->product_id}", 'doc_type' => 'product']);
        $this->assertDatabaseHas('kb_documents', ['source_key' => 'policy:shipping']);
        $this->assertDatabaseHas('kb_documents', ['source_key' => 'policy:payment']);
        $this->assertStringContainsString('Chuyển khoản QR qua SePay', KbDocument::query()->where('source_key', 'policy:payment')->value('content'));
        $this->assertStringContainsString('Đoạn này thuộc', KbChunk::query()->value('context'));

        $again = app(KbSync::class)->run();
        $this->assertSame(0, $again['changed']);

        Product::query()->whereKey($v->product_id)->update(['status' => 'hidden']);
        $third = app(KbSync::class)->run();
        $this->assertSame(1, $third['removed']);
        $this->assertDatabaseMissing('kb_documents', ['source_key' => "product:{$v->product_id}"]);
    }

    public function test_hybrid_search_finds_policy_and_tea_knowledge(): void
    {
        $this->teaVariant('Chè nõn tôm', 'non_tom', 200000);
        $s = app(HybridSearch::class);
        $this->assertSame('policy:returns', $s->search('trả hàng được không, mấy ngày', ['policy'])[0]['source_key']);
        $this->assertSame('policy:cancel', $s->search('muốn hủy đơn thì làm sao', ['policy'])[0]['source_key']);
        $hit = $s->search('pha chè móc câu nước bao nhiêu độ', ['knowledge'])[0];
        $this->assertSame('knowledge', $hit['doc_type']);
        $this->assertNotNull($hit['bm25_rank']);
        $this->assertNull($hit['vector_rank']);
    }

    public function test_vector_search_is_fused_when_embedding_enabled(): void
    {
        $this->enableLlm();
        config(['ai.kb.embedding_model' => 'openai/text-embedding-3-small', 'ai.kb.embedding_dimensions' => 3]);
        // Vector giả: mọi đoạn chính sách đổi trả gần truy vấn, các đoạn khác vuông góc.
        Http::fake(['api.orcarouter.ai/v1/embeddings' => function (Request $r) {
            $data = [];
            foreach ($r['input'] as $i => $text) {
                $data[] = ['index' => $i, 'embedding' => str_contains($text, 'đổi trả') || str_contains($text, 'đổi ý') ? [1, 0, 0] : [0, 1, 0]];
            }

            return Http::response(['data' => $data]);
        }]);

        $r = app(KbSync::class)->run();
        $this->assertSame($r['chunks'], $r['embedded']);
        $this->assertSame(0, KbChunk::query()->whereNull('embedding')->count());

        $hits = app(HybridSearch::class)->search('đổi ý thì sao', ['policy']);
        $this->assertSame('policy:returns', $hits[0]['source_key']);
        $this->assertNotNull($hits[0]['vector_rank']);
        Http::assertSent(fn (Request $req) => $req['dimensions'] === 3 && $req['model'] === 'openai/text-embedding-3-small');
    }

    public function test_embedding_failure_falls_back_to_bm25(): void
    {
        $this->enableLlm();
        config(['ai.kb.embedding_model' => 'openai/text-embedding-3-small']);
        Http::fake(['api.orcarouter.ai/v1/embeddings' => Http::response(['error' => 'x'], 500)]);

        $r = app(KbSync::class)->run();
        $this->assertSame(0, $r['embedded']);
        $this->assertSame('policy:returns', app(HybridSearch::class)->search('trả hàng', ['policy'])[0]['source_key']);
    }
}
