<?php

namespace App\Services\LiveChat\Ai;

use App\Models\AiProvider;

interface AiDriver
{
    /**
     * Send a system prompt + conversation history to the provider.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array{temperature?: float, max_tokens?: int}  $options
     * @return array{ok: bool, content: string, error: string, model: string, usage: array<string, mixed>}
     */
    public function chat(AiProvider $provider, string $system, array $messages, array $options = []): array;
}
