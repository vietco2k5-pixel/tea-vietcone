<?php

namespace App\Domain\Ai\Harness;

use App\Domain\Advisor\ChatSession;
use App\Models\User;

/** Ngữ cảnh lượt chat mà công cụ được biết: ai đang hỏi (hoặc khách vãng lai) và phiên nào. */
final class ToolContext
{
    public function __construct(
        public readonly ?User $user,
        public readonly ?ChatSession $session = null,
    ) {}

    public function guest(): bool
    {
        return $this->user === null;
    }
}
