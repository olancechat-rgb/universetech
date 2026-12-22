<?php

namespace App\Http\Controllers\Admin\LiveChat;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AiProvider;
use App\Models\ChatDepartment;
use App\Services\LiveChat\Ai\AiManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Phase 17 — AI Providers: OpenAI, Gemini, Grok, Mistral, DeepSeek, Claude, OpenRouter + custom.
 * Keys are stored encrypted and never echoed back; every provider has a live "Test connection" button.
 */
class ProviderController extends Controller
{
    public function index(): View
    {
        return view('admin.livechat.providers', [
            'providers' => AiProvider::query()->orderBy('sort_order')->orderBy('id')->get(),
            'drivers' => AiProvider::DRIVERS,
        ]);
    }

    /** POST /admin/livechat/providers — add a custom provider (or extra gateway). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/', 'unique:ai_providers,code'],
            'driver' => ['required', Rule::in(array_keys(AiProvider::DRIVERS))],
            'base_url' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:4000'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['nullable', 'integer', 'min:64', 'max:8000'],
        ], [
            'code.regex' => 'The code may only contain lowercase letters, numbers, dashes and underscores.',
            'code.unique' => 'That provider code already exists.',
        ]);

        $provider = AiProvider::query()->create([
            'name' => $data['name'],
            'code' => $data['code'],
            'driver' => $data['driver'],
            'base_url' => trim((string) ($data['base_url'] ?? '')) ?: null,
            'model' => trim((string) ($data['model'] ?? '')) ?: null,
            'api_key' => trim((string) ($data['api_key'] ?? '')) ?: null,
            'temperature' => $data['temperature'] ?? 0.40,
            'max_tokens' => $data['max_tokens'] ?? 900,
            'is_enabled' => $request->boolean('is_enabled'),
            'is_default' => false,
            'sort_order' => 20,
        ]);

        ActivityLog::log('livechat.provider.created', auth('admin')->id(), ['code' => $provider->code, 'driver' => $provider->driver], $request->ip());

        return redirect()->to(route('admin.livechat.providers').'#prov-'.$provider->code)->with('success', $provider->name.' added.');
    }

    public function update(Request $request, AiProvider $provider): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'driver' => ['required', Rule::in(array_keys(AiProvider::DRIVERS))],
            'base_url' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:4000'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['nullable', 'integer', 'min:64', 'max:8000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $isEnabled = $request->boolean('is_enabled');
        $isDefault = $request->boolean('is_default');

        if ($isEnabled && trim((string) ($data['model'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Set a model name before enabling '.$provider->name.'.');
        }
        if ($isDefault) {
            $isEnabled = true; // the default provider must be enabled
        }

        $keyInput = trim((string) ($data['api_key'] ?? ''));
        $keyChanged = $keyInput !== '';

        $provider->fill([
            'name' => $data['name'],
            'driver' => $data['driver'],
            'base_url' => trim((string) ($data['base_url'] ?? '')) ?: null,
            'model' => trim((string) ($data['model'] ?? '')) ?: null,
            'temperature' => $data['temperature'] ?? 0.40,
            'max_tokens' => $data['max_tokens'] ?? 900,
            'is_enabled' => $isEnabled,
            'is_default' => $isDefault,
            'sort_order' => (int) ($data['sort_order'] ?? $provider->sort_order),
        ]);
        if ($keyChanged) {
            $provider->api_key = $keyInput;
        }
        $provider->save();

        if ($isDefault) {
            AiProvider::query()->where('id', '!=', $provider->id)->update(['is_default' => false, 'updated_at' => now()]);
        }

        ActivityLog::log('livechat.provider.updated', auth('admin')->id(), [
            'code' => $provider->code,
            'enabled' => (bool) $provider->is_enabled,
            'is_default' => (bool) $provider->is_default,
            'key_changed' => $keyChanged,
        ], $request->ip());

        return redirect()->to(route('admin.livechat.providers').'#prov-'.$provider->code)->with('success', $provider->name.' saved.');
    }

    public function destroy(Request $request, AiProvider $provider): RedirectResponse
    {
        if ($provider->is_default) {
            return redirect()->to(route('admin.livechat.providers').'#prov-'.$provider->code)
                ->with('error', 'Make another provider the default before deleting '.$provider->name.'.');
        }

        ChatDepartment::query()->where('ai_provider_id', $provider->id)->update(['ai_provider_id' => null]);
        $code = $provider->code;
        $provider->delete();

        ActivityLog::log('livechat.provider.deleted', auth('admin')->id(), ['code' => $code], $request->ip());

        return redirect()->to(route('admin.livechat.providers'))->with('success', 'Provider "'.$code.'" removed.');
    }

    /** POST /admin/livechat/providers/{provider}/test */
    public function test(Request $request, AiProvider $provider, AiManager $ai): RedirectResponse
    {
        $result = $ai->test($provider);

        ActivityLog::log('livechat.provider.tested', auth('admin')->id(), [
            'code' => $provider->code,
            'ok' => $result['ok'],
        ], $request->ip());

        return redirect()->to(route('admin.livechat.providers').'#prov-'.$provider->code)->with('livechat_provider_test', [
            'id' => $provider->id,
            'code' => $provider->code,
            'ok' => $result['ok'],
            'message' => $result['message'],
        ]);
    }
}
