<?php

namespace App\Services\LiveChat;

use App\Models\Setting;

/**
 * Phase 17 — typed access to the livechat_* settings (group "livechat").
 * DEFAULTS are used when a key is missing; the DB values always win.
 */
final class LiveChatConfig
{
    public const DEFAULTS = [
        'livechat_enabled' => '0',
        'livechat_auto' => '0',
        'livechat_ai_name' => 'UniBot',
        'livechat_widget_title' => 'Universe Tech Support',
        'livechat_widget_subtitle' => 'AI assistant - replies instantly',
        'livechat_welcome' => 'Hi! Welcome to Universe Tech. How can I help you today?',
        'livechat_handover_message' => 'Connecting you with a human support agent - please hold on a moment.',
        'livechat_fallback_message' => 'I am having trouble reaching the AI service right now. A support agent will reply here shortly.',
        'livechat_panel_side' => 'left',
        'livechat_launcher_side' => 'right',
        'livechat_panel_width' => '440',
        'livechat_panel_height' => '100',
        'livechat_theme_primary' => '#f26522',
        'livechat_theme_header_text' => '#ffffff',
        'livechat_theme_bg' => '#ffffff',
        'livechat_theme_text' => '#232a33',
        'livechat_theme_bot_bubble' => '#f1f3f6',
        'livechat_theme_user_bubble' => '#f26522',
        'livechat_theme_user_text' => '#ffffff',
        'livechat_knowledge_top_k' => '4',
        'livechat_tool_rounds' => '2',
        'livechat_allow_order_create' => '1',
    ];

    /** @return array<string, string> every livechat setting with defaults applied */
    public static function all(): array
    {
        $cached = Setting::allCached();
        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $cached[$key] ?? null;
            $out[$key] = ($value === null || $value === '') ? $default : (string) $value;
        }

        return $out;
    }

    public static function get(string $key): string
    {
        $all = self::all();

        return $all[$key] ?? (self::DEFAULTS[$key] ?? '');
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function int(string $key, int $min, int $max): int
    {
        return max($min, min($max, (int) self::get($key)));
    }

    public static function color(string $key): string
    {
        $value = trim(self::get($key));

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : (self::DEFAULTS[$key] ?? '#000000');
    }

    /** Widget-facing subset (also embedded into window.UTLiveChat). */
    public static function widgetConfig(): array
    {
        $all = self::all();

        return [
            'enabled' => $all['livechat_enabled'] === '1',
            'auto' => $all['livechat_auto'] === '1',
            'aiName' => $all['livechat_ai_name'],
            'title' => $all['livechat_widget_title'],
            'subtitle' => $all['livechat_widget_subtitle'],
            'welcome' => $all['livechat_welcome'],
            'side' => $all['livechat_panel_side'] === 'right' ? 'right' : 'left',
            'launcherSide' => $all['livechat_launcher_side'] === 'left' ? 'left' : 'right',
            'width' => self::int('livechat_panel_width', 320, 720),
            'height' => self::int('livechat_panel_height', 60, 100),
            'theme' => [
                'primary' => self::color('livechat_theme_primary'),
                'headerText' => self::color('livechat_theme_header_text'),
                'bg' => self::color('livechat_theme_bg'),
                'text' => self::color('livechat_theme_text'),
                'botBubble' => self::color('livechat_theme_bot_bubble'),
                'userBubble' => self::color('livechat_theme_user_bubble'),
                'userText' => self::color('livechat_theme_user_text'),
            ],
        ];
    }
}
