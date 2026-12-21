<?php

namespace App\Domain\Ai\Kb;

use App\Domain\Advisor\Llm\LlmUnavailable;

/** Nhà cung cấp embedding trả 429; retryAfter lấy từ header Retry-After nếu có. */
class EmbeddingRateLimited extends LlmUnavailable
{
    public function __construct(string $message, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message, 429);
    }
}
