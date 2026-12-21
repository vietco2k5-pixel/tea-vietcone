<?php

namespace App\Domain\Ai\Harness;

/** Kết quả một lượt của agent. */
final class HarnessOutcome
{
    /**
     * @param  list<array<string, mixed>>  $cards
     * @param  array<int, list<string>>  $products  variant_id => lý do
     * @param  list<array{title: string, url: ?string}>  $sources
     * @param  list<array{tool: string, status: string}>  $trace
     */
    public function __construct(
        public readonly string $text,
        public readonly array $cards = [],
        public readonly array $products = [],
        public readonly array $sources = [],
        public readonly array $trace = [],
        public readonly bool $guarded = false,
    ) {}
}
