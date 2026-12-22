<?php

namespace App\Services\LiveChat\Ai;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Google Gemini driver — POST {base}/models/{model}:generateContent with x-goog-api-key.
 */
class GeminiDriver implements AiDriver
{
    public function chat(AiProvider $provider, string $system, array $messages, array $options = []): array
    {
        $base = rtrim($provider->effectiveBaseUrl(), '/');
        $model = preg_replace('#^models/#', '', (string) $provider->model);
        $url = $base.'/models/'.$model.':generateContent';

        // Gemini expects alternating user/model turns — merge consecutive same-role turns.
        $contents = [];
        foreach ($messages as $m) {
            $role = $m['role'] === 'assistant' ? 'model' : 'user';
            $text = (string) $m['content'];
            $last = count($contents) - 1;
            if ($last >= 0 && $contents[$last]['role'] === $role) {
                $contents[$last]['parts'][] = ['text' => $text];
            } else {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            }
        }

        $payload = [
            'contents' => $contents,
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'generationConfig' => [
                'temperature' => (float) ($options['temperature'] ?? $provider->temperature ?? 0.4),
                'maxOutputTokens' => (int) ($options['max_tokens'] ?? $provider->max_tokens ?? 900),
            ],
        ];

        try {
            $res = Http::withHeaders(['x-goog-api-key' => (string) $provider->api_key])
                ->acceptJson()
                ->asJson()
                ->timeout(50)
                ->post($url, $payload);
        } catch (\Throwable $e) {
            return $this->fail('Could not reach '.$provider->name.' — '.Str::limit($e->getMessage(), 220));
        }

        if ($res->failed()) {
            $message = data_get($res->json(), 'error.message') ?? strip_tags($res->body());
            return $this->fail('HTTP '.$res->status().': '.Str::limit(trim((string) $message), 260));
        }

        $json = $res->json();
        $parts = data_get($json, 'candidates.0.content.parts');
        if (! is_array($parts) || $parts === []) {
            $block = data_get($json, 'promptFeedback.blockReason');
            return $this->fail($block ? 'Gemini blocked the prompt ('.$block.').' : 'Gemini returned an empty answer.');
        }

        $content = trim(implode('', array_map(fn ($p) => (string) ($p['text'] ?? ''), $parts)));
        if ($content === '') {
            return $this->fail('Gemini returned an empty answer.');
        }

        return [
            'ok' => true,
            'content' => $content,
            'error' => '',
            'model' => (string) (data_get($json, 'modelVersion') ?? $provider->model),
            'usage' => [
                'prompt_tokens' => data_get($json, 'usageMetadata.promptTokenCount'),
                'completion_tokens' => data_get($json, 'usageMetadata.candidatesTokenCount'),
                'total_tokens' => data_get($json, 'usageMetadata.totalTokenCount'),
            ],
        ];
    }

    private function fail(string $error): array
    {
        return ['ok' => false, 'content' => '', 'error' => $error, 'model' => '', 'usage' => []];
    }
}
