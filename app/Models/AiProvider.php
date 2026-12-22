<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Phase 17 — AI provider dictionary for Live Chat.
 *
 * driver = openai     → OpenAI-compatible Chat Completions gateway (OpenAI, Grok, Mistral, DeepSeek, OpenRouter, custom)
 * driver = gemini     → Google Gemini generateContent API
 * driver = anthropic  → Anthropic Claude Messages API
 *
 * api_key is stored encrypted (encrypted cast) and never echoed back to the admin form.
 */
class AiProvider extends Model
{
    public const DRIVER_OPENAI = 'openai';
    public const DRIVER_GEMINI = 'gemini';
    public const DRIVER_ANTHROPIC = 'anthropic';

    public const DRIVERS = [
        self::DRIVER_OPENAI => 'OpenAI-compatible (Chat Completions)',
        self::DRIVER_GEMINI => 'Google Gemini (generateContent)',
        self::DRIVER_ANTHROPIC => 'Anthropic Claude (Messages)',
    ];

    protected $fillable = [
        'name', 'code', 'driver', 'base_url', 'api_key', 'model', 'temperature', 'max_tokens',
        'is_enabled', 'is_default', 'sort_order', 'last_tested_at', 'last_test_ok', 'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
        ];
    }

    public function driverLabel(): string
    {
        return self::DRIVERS[$this->driver] ?? ucfirst((string) $this->driver);
    }

    public function hasKey(): bool
    {
        return trim((string) $this->api_key) !== '';
    }

    /** Safe hint of the saved key: sk-••••1234 (never the whole value). */
    public function maskedKey(): string
    {
        $key = trim((string) $this->api_key);
        if ($key === '') {
            return '';
        }

        return strlen($key) > 10 ? substr($key, 0, 4).'••••'.substr($key, -4) : '••••••';
    }

    public function effectiveBaseUrl(): string
    {
        $url = trim((string) $this->base_url);

        return $url !== '' ? $url : self::defaultBaseUrl($this->driver, $this->code);
    }

    public static function defaultBaseUrl(string $driver, string $code = ''): string
    {
        return match ($driver) {
            self::DRIVER_GEMINI => 'https://generativelanguage.googleapis.com/v1beta',
            self::DRIVER_ANTHROPIC => 'https://api.anthropic.com/v1',
            default => match ($code) {
                'grok' => 'https://api.x.ai/v1',
                'mistral' => 'https://api.mistral.ai/v1',
                'deepseek' => 'https://api.deepseek.com/v1',
                'openrouter' => 'https://openrouter.ai/api/v1',
                default => 'https://api.openai.com/v1',
            },
        };
    }
}
