<?php

namespace App\Domain\Advisor;

use App\Domain\TeaGuide\TeaKnowledge;

/** Câu trả lời của trợ lý. mode: "llm" hoặc "rules"; guarded: lời đã bị chặn/thay bằng mẫu an toàn. */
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
    ) {}

    /** Câu bị chặn không được xóa tiêu chí khách đã nói trước đó. */
    public function withCriteria(Criteria $c): AdvisorReply
    {
        return new AdvisorReply($this->text, $this->intent, $c, $this->matches, $this->knowledge, $this->followUp, $this->mode, $this->guarded);
    }

    public function with(string $text, string $mode, bool $guarded): AdvisorReply
    {
        return new AdvisorReply($text, $this->intent, $this->criteria, $this->matches, $this->knowledge, $this->followUp, $mode, $guarded);
    }
}
