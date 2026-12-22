<?php

namespace App\Services\LiveChat\Ai;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Anthropic Claude driver — POST {base}/messages with x-api-key + anthropic-version headers.
 */
class AnthropicDriver implements AiDriver
{
    public function chat(AiProvider $provider, string $system, array $messages, array $options = []): array
    {
        $base = rtrim($provider->effectiveBaseUrl(), '/');
        $url = str_ends_with($base, '/messages') ? $base : $base.'/messages';

        $payload = [
            'model' => (string) $provider->model,
            'max_tokens' => (int) ($options['max_tokens'] ?? $provider->max_tokens ?? 900),
            'system' => $system,
            'messages' => array_values(array_map(fn (array $m): array => [
                'role' => $m['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => (string) $m['content'],
            ], $messages)),
            'temperature' => (float) ($options['temperature'] ?? $provider->temperature ?? 0.4),
        ];

        try {
            $res = Http::withHeaders([
                'x-api-key' => (string) $provider->api_key,
                'anthropic-version' => '2023-06-01',
            ])->acceptJson()->asJson()->timeout(50)->post($url, $payload);
        } catch (\Throwable $e) {
            return $this->fail('Could not reach '.$provider->name.' — '.Str::limit($e->getMessage(), 220));
        }

        if ($res->failed()) {
            $message = data_get($res->json(), 'error.message') ?? strip_tags($res->body());
            return $this->fail('HTTP '.$res->status().': '.Str::limit(trim((string) $message), 260));
        }

        $json = $res->json();
        $content = collect((array) data_get($json, 'content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');
        $content = trim($content);

        if ($content === '') {
            return $this->fail($provider->name.' returned an empty answer.');
        }

        return [
            'ok' => true,
            'content' => $content,
            'error' => '',
            'model' => (string) (data_get($json, 'model') ?? $provider->model),
            'usage' => [
                'prompt_tokens' => data_get($json, 'usage.input_tokens'),
                'completion_tokens' => data_get($json, 'usage.output_tokens'),
            ],
        ];
    }

    private function fail(string $error): array
    {
        return ['ok' => false, 'content' => '', 'error' => $error, 'model' => '', 'usage' => []];
    }
}
