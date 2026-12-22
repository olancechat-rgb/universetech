<?php

namespace App\Services\LiveChat\Ai;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * OpenAI-compatible Chat Completions driver.
 * Works with OpenAI, xAI Grok, Mistral, DeepSeek, OpenRouter and any custom compatible gateway.
 */
class OpenAiDriver implements AiDriver
{
    public function chat(AiProvider $provider, string $system, array $messages, array $options = []): array
    {
        $base = rtrim($provider->effectiveBaseUrl(), '/');
        $url = str_ends_with($base, '/chat/completions') ? $base : $base.'/chat/completions';

        $payload = [
            'model' => (string) $provider->model,
            'messages' => array_merge(
                [['role' => 'system', 'content' => $system]],
                array_values(array_map(fn (array $m): array => [
                    'role' => $m['role'] === 'assistant' ? 'assistant' : 'user',
                    'content' => (string) $m['content'],
                ], $messages)),
            ),
            'temperature' => (float) ($options['temperature'] ?? $provider->temperature ?? 0.4),
            'max_tokens' => (int) ($options['max_tokens'] ?? $provider->max_tokens ?? 900),
        ];

        try {
            $res = Http::withToken((string) $provider->api_key)
                ->acceptJson()
                ->asJson()
                ->timeout(50)
                ->post($url, $payload);
        } catch (\Throwable $e) {
            return $this->fail('Could not reach '.$provider->name.' — '.Str::limit($e->getMessage(), 220));
        }

        if ($res->failed()) {
            return $this->fail($this->errorFrom($res->status(), $res->json(), $res->body()));
        }

        $json = $res->json();
        $content = data_get($json, 'choices.0.message.content');

        if (is_array($content)) {
            $content = collect($content)->map(fn ($part) => is_array($part) ? (string) ($part['text'] ?? '') : (string) $part)->implode('');
        }
        $content = trim((string) $content);

        if ($content === '') {
            return $this->fail($provider->name.' returned an empty answer'.(data_get($json, 'choices.0.finish_reason') ? ' (finish reason: '.data_get($json, 'choices.0.finish_reason').')' : '').'.');
        }

        return [
            'ok' => true,
            'content' => $content,
            'error' => '',
            'model' => (string) (data_get($json, 'model') ?? $provider->model),
            'usage' => (array) (data_get($json, 'usage') ?? []),
        ];
    }

    private function errorFrom(int $status, mixed $json, string $body): string
    {
        $message = data_get($json, 'error.message') ?? data_get($json, 'message') ?? null;
        if (! is_string($message) || $message === '') {
            $message = $body !== '' ? $body : 'Request failed';
        }

        return 'HTTP '.$status.': '.Str::limit(trim(strip_tags($message)), 260);
    }

    private function fail(string $error): array
    {
        return ['ok' => false, 'content' => '', 'error' => $error, 'model' => '', 'usage' => []];
    }
}
