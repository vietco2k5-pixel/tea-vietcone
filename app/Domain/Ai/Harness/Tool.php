<?php

namespace App\Domain\Ai\Harness;

/** Công cụ có phạm vi quyền hữu hạn mà trợ lý được gọi. */
interface Tool
{
    public function name(): string;

    /** read_kb | read_db | read_calc | propose_client | propose_write */
    public function scope(): string;

    public function requiresLogin(): bool;

    public function description(): string;

    /** JSON Schema của tham số (OpenAI function parameters). @return array<string, mixed> */
    public function parameters(): array;

    /** @param array<string, mixed> $args */
    public function run(array $args, ToolContext $ctx): ToolResult;
}
