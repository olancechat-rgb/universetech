<?php

namespace App\Services\LiveChat\Ai;

use App\Models\AiProvider;
use App\Models\ChatDepartment;
use Illuminate\Support\Str;

/**
 * Resolves the AI provider for a conversation and runs chat / connection tests.
 */
class AiManager
{
    public function driverFor(AiProvider $provider): ?AiDriver
    {
        return match ($provider->driver) {
            AiProvider::DRIVER_GEMINI => app(GeminiDriver::class),
            AiProvider::DRIVER_ANTHROPIC => app(AnthropicDriver::class),
            AiProvider::DRIVER_OPENAI => app(OpenAiDriver::class),
            default => null,
        };
    }

    /** The default enabled provider, else the first enabled provider, else null. */
    public function defaultProvider(): ?AiProvider
    {
        return AiProvider::query()->where('is_enabled', true)->where('is_default', true)->orderBy('sort_order')->first()
            ?? AiProvider::query()->where('is_enabled', true)->orderBy('sort_order')->orderBy('id')->first();
    }

    /** Department-specific provider (when set + enabled) else the default provider. */
    public function forDepartment(?ChatDepartment $department): ?AiProvider
    {
        if ($department && $department->ai_provider_id) {
            $provider = AiProvider::query()->find($department->ai_provider_id);
            if ($provider && $provider->is_enabled) {
                return $provider;
            }
        }

        return $this->defaultProvider();
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{ok: bool, content: string, error: string, model: string, usage: array<string, mixed>}
     */
    public function chat(AiProvider $provider, string $system, array $messages, array $options = []): array
    {
        if (! $provider->hasKey()) {
            return $this->fail('The API key for '.$provider->name.' is not configured. Add it under Live Chat → AI Providers.');
        }
        if (trim((string) $provider->model) === '') {
            return $this->fail('No model name is set for '.$provider->name.'.');
        }

        $driver = $this->driverFor($provider);
        if (! $driver) {
            return $this->fail('Unsupported AI driver: '.$provider->driver);
        }

        try {
            return $driver->chat($provider, $system, $messages, $options);
        } catch (\Throwable $e) {
            return $this->fail('AI error: '.Str::limit($e->getMessage(), 240));
        }
    }

    /**
     * Live connection test: sends a tiny prompt through the real gateway and stores the outcome.
     *
     * @return array{ok: bool, message: string}
     */
    public function test(AiProvider $provider): array
    {
        $started = microtime(true);

        $result = $this->chat(
            $provider,
            'You are a connectivity test for the Universe Tech live chat gateway. Answer with one short word only.',
            [['role' => 'user', 'content' => 'Reply with the single word OK.']],
            ['max_tokens' => 16, 'temperature' => 0.0],
        );

        $ms = (int) round((microtime(true) - $started) * 1000);
        $ok = (bool) ($result['ok'] ?? false);

        if ($ok) {
            $reply = Str::limit(trim((string) $result['content']), 60);
            $message = 'Connected in '.$ms.' ms — '.$provider->name.' ('.$provider->model.') replied: "'.$reply.'"';
        } else {
            $message = (string) ($result['error'] ?? 'Connection failed.');
        }

        $provider->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $ok,
            'last_test_message' => Str::limit($message, 480),
        ])->saveQuietly();

        return ['ok' => $ok, 'message' => $message];
    }

    private function fail(string $error): array
    {
        return ['ok' => false, 'content' => '', 'error' => $error, 'model' => '', 'usage' => []];
    }
}
