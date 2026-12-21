<?php

namespace App\Domain\Advisor;

use App\Domain\TeaGuide\TeaKnowledge;

/**
 * Câu trả lời của trợ lý. mode: "agent" (agent gọi công cụ), "llm" (LLM viết lại lời) hoặc "rules";
 * guarded: lời đã bị chặn/thay bằng mẫu an toàn. cards/productReasons/sources/trace do agent hoặc bộ định tuyến luật điền.
 */
final class AdvisorReply
{
    /**
     * @param  list<ProductMatch>  $matches
     * @param  list<TeaKnowledge>  $knowledge
     */
    public function __construct(
        public readonly string $text,
        public readonly Intent $intent,
        public readonly Criteria $criteria,
        public readonly array $matches = [],
        public readonly array $knowledge = [],
        public readonly ?string $followUp = null,
        public readonly string $mode = 'rules',
        public readonly bool $guarded = false,
        public readonly array $cards = [],
        public readonly array $productReasons = [],
        public readonly array $sources = [],
        public readonly array $trace = [],
    ) {}

    /** variant_id => lý do của mọi thẻ sản phẩm (từ bộ lọc luật hoặc từ công cụ). @return array<int, list<string>> */
    public function productReasons(): array
    {
        $out = $this->productReasons;
        foreach ($this->matches as $m) {
            $out[$m->variant->id] ??= $m->reasons;
        }

        return $out;
    }

    /** Câu bị chặn không được xóa tiêu chí khách đã nói trước đó. */
    public function withCriteria(Criteria $c): AdvisorReply
    {
        return new AdvisorReply($this->text, $this->intent, $c, $this->matches, $this->knowledge, $this->followUp, $this->mode, $this->guarded, $this->cards, $this->productReasons, $this->sources, $this->trace);
    }

    public function with(string $text, string $mode, bool $guarded): AdvisorReply
    {
        return new AdvisorReply($text, $this->intent, $this->criteria, $this->matches, $this->knowledge, $this->followUp, $mode, $guarded, $this->cards, $this->productReasons, $this->sources, $this->trace);
    }
}
