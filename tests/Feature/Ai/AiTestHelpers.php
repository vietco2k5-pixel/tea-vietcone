<?php

namespace Tests\Feature\Ai;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Order\OrderTestHelpers;

trait AiTestHelpers
{
    use OrderTestHelpers;

    protected const CHAT_URL = 'https://api.orcarouter.ai/v1/chat/completions';

    protected function enableLlm(): void
    {
        config(['advisor.api_key' => 'test-key', 'advisor.base_url' => 'https://api.orcarouter.ai/v1', 'advisor.model' => 'orcarouter/free', 'ai.kb.embedding_model' => '', 'ai.kb.embedding_provider' => '', 'ai.voyage.api_key' => null]);
    }

    protected function teaVariant(string $name, string $type, int $price, int $stock = 10, string $sku = 'TC900', array $extra = []): ProductVariant
    {
        $p = Product::factory()->create(['name' => $name, 'tea_type' => $type, 'taste' => 'dam'] + $extra);
        $v = ProductVariant::factory()->for($p)->create(['sku' => $sku, 'price' => $price]);
        if ($stock > 0) {
            app(InventoryService::class)->receive($v, $stock, 'Nhập thử', null);
        }

        return $v->fresh();
    }

    /** @param array<string, mixed> $args */
    protected static function toolCall(string $name, array $args, string $id = 'call_1'): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [
            ['id' => $id, 'type' => 'function', 'function' => ['name' => $name, 'arguments' => json_encode($args, JSON_UNESCAPED_UNICODE)]],
        ]]]]];
    }

    protected static function answer(string $text): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]];
    }

    /** Giả lập OrcaRouter trả lần lượt các phản hồi. */
    protected function fakeLlm(array ...$responses): void
    {
        $seq = Http::sequence();
        foreach ($responses as $r) {
            $seq->push($r);
        }
        Http::fake(['api.orcarouter.ai/v1/chat/completions' => $seq]);
    }
}
