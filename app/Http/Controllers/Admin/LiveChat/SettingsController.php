<?php

namespace App\Http\Controllers\Admin\LiveChat;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AiProvider;
use App\Models\ChatConversation;
use App\Models\ChatDepartment;
use App\Models\ChatKnowledge;
use App\Models\Setting;
use App\Services\LiveChat\Ai\AiManager;
use App\Services\LiveChat\LiveChatConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Phase 17 — Live Chat Settings: master switches (enabled / Live Chat Auto), widget texts,
 * theme (panel side/size + colours) and AI behaviour. Saves livechat_* settings directly.
 */
class SettingsController extends Controller
{
    public function index(AiManager $ai): View
    {
        $settings = LiveChatConfig::all();
        $defaultProvider = $ai->defaultProvider();

        return view('admin.livechat.settings', [
            'settings' => $settings,
            'defaultProvider' => $defaultProvider,
            'departments' => ChatDepartment::query()->with('provider:id,name')->withCount('knowledge')->orderBy('sort_order')->orderBy('id')->get(),
            'stats' => [
                'open' => ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN)->count(),
                'knowledge' => ChatKnowledge::query()->where('is_active', true)->count(),
                'providers' => AiProvider::query()->where('is_enabled', true)->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'livechat_ai_name' => ['required', 'string', 'max:40'],
            'livechat_widget_title' => ['required', 'string', 'max:80'],
            'livechat_widget_subtitle' => ['nullable', 'string', 'max:120'],
            'livechat_welcome' => ['required', 'string', 'max:600'],
            'livechat_handover_message' => ['required', 'string', 'max:300'],
            'livechat_fallback_message' => ['required', 'string', 'max:300'],
            'livechat_panel_side' => ['required', Rule::in(['left', 'right'])],
            'livechat_launcher_side' => ['required', Rule::in(['left', 'right'])],
            'livechat_panel_width' => ['required', 'integer', 'min:320', 'max:720'],
            'livechat_panel_height' => ['required', 'integer', 'min:60', 'max:100'],
            'livechat_theme_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_header_text' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_bg' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_text' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_bot_bubble' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_user_bubble' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_theme_user_text' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'livechat_knowledge_top_k' => ['required', 'integer', 'min:1', 'max:10'],
            'livechat_tool_rounds' => ['required', 'integer', 'min:0', 'max:3'],
        ];

        $validated = $request->validate($rules, [
            'livechat_theme_*.regex' => 'Colours must be 6-digit hex values like #f26522.',
        ]);

        $wasAuto = LiveChatConfig::bool('livechat_auto');
        $wasEnabled = LiveChatConfig::bool('livechat_enabled');

        foreach ($validated as $key => $value) {
            Setting::set($key, trim((string) $value), 'livechat');
        }

        Setting::set('livechat_enabled', $request->boolean('livechat_enabled') ? '1' : '0', 'livechat');
        Setting::set('livechat_auto', $request->boolean('livechat_auto') ? '1' : '0', 'livechat');
        Setting::set('livechat_allow_order_create', $request->boolean('livechat_allow_order_create') ? '1' : '0', 'livechat');

        $isAuto = $request->boolean('livechat_auto');

        // Turning Live Chat Auto ON/OFF applies to the existing (manual) chat history too:
        // open conversations switch to AI handling (or pause AI) in one go.
        if ($wasAuto !== $isAuto) {
            if ($isAuto) {
                ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN)->update([
                    'mode' => ChatConversation::MODE_AUTO,
                    'ai_active' => true,
                    'needs_human' => false,
                    'updated_at' => now(),
                ]);
            } else {
                ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN)->update([
                    'mode' => ChatConversation::MODE_MANUAL,
                    'ai_active' => false,
                    'updated_at' => now(),
                ]);
            }
        }

        ActivityLog::log('livechat.settings.updated', auth('admin')->id(), [
            'enabled' => $request->boolean('livechat_enabled'),
            'enabled_changed' => $wasEnabled !== $request->boolean('livechat_enabled'),
            'auto' => $isAuto,
            'auto_changed' => $wasAuto !== $isAuto,
            'panel_side' => $validated['livechat_panel_side'],
            'primary' => $validated['livechat_theme_primary'],
        ], $request->ip());

        return redirect()->to(route('admin.livechat.settings'))->with('success', 'Live Chat settings saved.');
    }

    /** POST /admin/livechat/settings/test-ai — quick connection test of the default provider. */
    public function testAi(Request $request, AiManager $ai): RedirectResponse
    {
        $provider = $ai->defaultProvider();

        if (! $provider) {
            return redirect()->to(route('admin.livechat.settings'))
                ->with('livechat_test', ['ok' => false, 'message' => 'No enabled AI provider. Enable one under AI Providers and set it as default.']);
        }

        $result = $ai->test($provider);

        ActivityLog::log('livechat.ai.tested', auth('admin')->id(), [
            'provider' => $provider->code,
            'ok' => $result['ok'],
        ], $request->ip());

        return redirect()->to(route('admin.livechat.settings').'#lc-ai')->with('livechat_test', [
            'ok' => $result['ok'],
            'message' => $provider->name.' ('.$provider->code.'): '.$result['message'],
        ]);
    }
}
