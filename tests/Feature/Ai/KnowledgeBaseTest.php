<?php

namespace Tests\Feature\Ai;

use App\Domain\Ai\Kb\Embedder;
use App\Domain\Ai\Kb\HybridSearch;
use App\Domain\Ai\Kb\KbChunk;
use App\Domain\Ai\Kb\KbDocument;
use App\Domain\Ai\Kb\KbSync;
use App\Domain\Catalog\Product;
use Database\Seeders\TeaKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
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
        config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET', 'ai.kb.embedding_model' => '', 'ai.kb.embedding_provider' => '', 'ai.voyage.api_key' => null]);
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

    public function test_voyage_embeddings_use_document_and_query_input_types(): void
    {
        config(['ai.voyage.api_key' => 'voyage-test', 'ai.voyage.base_url' => 'https://api.voyageai.com/v1', 'ai.voyage.model' => 'voyage-4', 'ai.kb.embedding_dimensions' => 256]);
        $embedder = app(Embedder::class);
        $this->assertSame('voyage', $embedder->provider());
        $this->assertTrue($embedder->enabled());
        $this->assertSame('voyage:voyage-4:256', $embedder->signature());

        // Voyage trả data không theo thứ tự: phải sắp lại theo index.
        Http::fake(['api.voyageai.com/v1/embeddings' => function (Request $r) {
            $data = [];
            foreach ($r['input'] as $i => $text) {
                $data[] = ['object' => 'embedding', 'index' => $i, 'embedding' => str_contains($text, 'đổi trả') || str_contains($text, 'đổi ý') ? [1, 0, 0] : [0, 1, 0]];
            }

            return Http::response(['object' => 'list', 'data' => array_reverse($data), 'model' => 'voyage-4', 'usage' => ['total_tokens' => 10]]);
        }]);

        $r = app(KbSync::class)->run();
        $this->assertSame($r['chunks'], $r['embedded']);
        $this->assertSame($r['chunks'], KbChunk::query()->where('embedding_model', 'voyage:voyage-4:256')->count());

        $hits = app(HybridSearch::class)->search('đổi ý thì sao', ['policy']);
        $this->assertSame('policy:returns', $hits[0]['source_key']);
        $this->assertNotNull($hits[0]['vector_rank']);

        Http::assertSent(fn (Request $req) => $req->hasHeader('Authorization', 'Bearer voyage-test')
            && $req['model'] === 'voyage-4' && $req['input_type'] === 'document' && $req['output_dimension'] === 256);
        Http::assertSent(fn (Request $req) => $req['input_type'] === 'query' && $req['input'] === ['đổi ý thì sao']);
        Http::assertNotSent(fn (Request $req) => str_contains($req->url(), 'orcarouter'));

        // Đổi model thì đồng bộ lại tạo vector mới cho mọi đoạn.
        config(['ai.voyage.model' => 'voyage-4-lite']);
        $this->assertSame($r['chunks'], app(KbSync::class)->run()['embedded']);
    }

    public function test_voyage_rate_limit_keeps_progress_and_resumes(): void
    {
        config(['ai.voyage.api_key' => 'voyage-test', 'ai.voyage.base_url' => 'https://api.voyageai.com/v1', 'ai.kb.embedding_dimensions' => 3, 'ai.kb.embedding_batch_tokens' => 2000]);
        $calls = 0;
        Http::fake(['api.voyageai.com/v1/embeddings' => function (Request $r) use (&$calls) {
            if (++$calls === 2) {
                return Http::response(['detail' => 'You have exceeded the rate limit.'], 429, ['Retry-After' => '30']);
            }

            return Http::response(['data' => array_map(fn ($i) => ['index' => $i, 'embedding' => [0, 1, 0]], array_keys($r['input']))]);
        }]);

        $r = app(KbSync::class)->run();
        $this->assertGreaterThan(0, $r['embedded']);
        $this->assertGreaterThan(0, $r['embedding_pending']);
        $this->assertSame($r['chunks'], $r['embedded'] + $r['embedding_pending']);
        $this->assertSame(30, $r['retry_after']);
        $this->assertSame($r['embedded'], KbChunk::query()->where('embedding_model', 'voyage:voyage-4:3')->count());

        // Đang tạm nghỉ: câu hỏi của khách không gọi Voyage, vẫn trả lời bằng BM25.
        $before = $calls;
        $this->assertSame('policy:returns', app(HybridSearch::class)->search('trả hàng', ['policy'])[0]['source_key']);
        $this->assertSame($before, $calls);
        $again = app(KbSync::class)->run();
        $this->assertSame(0, $again['embedded']);
        $this->assertSame($before, $calls);

        // Hết thời gian chờ: đồng bộ lần sau chỉ làm phần còn lại.
        Cache::forget(Embedder::COOLDOWN_KEY);
        $last = app(KbSync::class)->run();
        $this->assertSame($r['embedding_pending'], $last['embedded']);
        $this->assertSame(0, $last['embedding_pending']);
        $this->assertNull($last['embedding_error']);
    }

    public function test_voyage_failure_falls_back_to_bm25(): void
    {
        config(['ai.voyage.api_key' => 'voyage-test', 'ai.voyage.base_url' => 'https://api.voyageai.com/v1']);
        Http::fake(['api.voyageai.com/*' => Http::response(['detail' => 'Provided API key is invalid.'], 401)]);

        $r = app(KbSync::class)->run();
        $this->assertSame(0, $r['embedded']);
        $hit = app(HybridSearch::class)->search('trả hàng', ['policy'])[0];
        $this->assertSame('policy:returns', $hit['source_key']);
        $this->assertNull($hit['vector_rank']);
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
