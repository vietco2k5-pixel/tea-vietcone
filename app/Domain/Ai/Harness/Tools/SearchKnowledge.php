<?php

namespace App\Domain\Ai\Harness\Tools;

use App\Domain\Ai\Harness\Tool;
use App\Domain\Ai\Harness\ToolContext;
use App\Domain\Ai\Harness\ToolResult;
use App\Domain\Ai\Kb\HybridSearch;

/** Tra kho tri thức (chính sách, kiến thức pha/bảo quản chè) bằng Contextual Hybrid RAG. */
class SearchKnowledge implements Tool
{
    public function __construct(private readonly HybridSearch $search) {}

    public function name(): string
    {
        return 'search_knowledge';
    }

    public function scope(): string
    {
        return 'read_kb';
    }

    public function requiresLogin(): bool
    {
        return false;
    }

    public function description(): string
    {
        return 'Tra cứu chính sách cửa hàng (phí giao hàng, thanh toán COD/chuyển khoản QR SePay, hủy đơn, đổi trả, bảo mật, quyền hạn trợ lý) và kiến thức pha, bảo quản chè. Dùng trước khi trả lời mọi câu hỏi về chính sách hoặc cách pha.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'query' => ['type' => 'string', 'description' => 'Câu hỏi hoặc từ khóa tiếng Việt'],
            'topic' => ['type' => 'string', 'enum' => ['policy', 'tea_knowledge', 'any'], 'description' => 'policy = chính sách; tea_knowledge = pha/bảo quản; any = cả hai'],
        ], 'required' => ['query']];
    }

    public function run(array $args, ToolContext $ctx): ToolResult
    {
        $query = trim((string) ($args['query'] ?? ''));
        if ($query === '') {
            return ToolResult::denied('Thiếu câu hỏi.', 'invalid');
        }
        $types = match ($args['topic'] ?? 'any') {
            'policy' => ['policy'],
            'tea_knowledge' => ['knowledge', 'product'],
            default => ['policy', 'knowledge'],
        };
        $hits = $this->search->search($query, $types, 3);
        if ($hits === []) {
            return ToolResult::ok(['results' => [], 'message' => 'Kho tri thức không có thông tin cho câu hỏi này.'], 'Mình chưa tìm thấy thông tin này trong tài liệu của cửa hàng. Bạn liên hệ cửa hàng để được hỗ trợ nhé.');
        }
        $results = array_map(fn ($h) => ['title' => $h['title'], 'section' => $h['heading'], 'text' => $h['text'], 'url' => $h['url']], $hits);
        $top = $hits[0];

        return ToolResult::ok(
            ['results' => $results],
            ($top['heading'] ? $top['heading'].': ' : '').mb_substr(preg_replace('/^[^:\n]*: /u', '', $top['text']), 0, 600),
            sources: array_map(fn ($h) => ['title' => $h['title'], 'url' => $h['url']], $hits),
        );
    }
}
