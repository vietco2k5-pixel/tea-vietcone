<?php

namespace App\Domain\Advisor\Llm;

interface LlmClient
{
    public function enabled(): bool;

    /**
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws LlmUnavailable
     */
    public function chat(array $messages, bool $json = false): string;
}
