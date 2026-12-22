<?php

namespace App\Http\Controllers\Admin\LiveChat;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AiProvider;
use App\Models\ChatConversation;
use App\Models\ChatDepartment;
use App\Models\ChatKnowledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Phase 17 — Live Chat departments: each department has its own AI persona / system prompt,
 * optional AI provider override and keyword routing (which messages belong to it).
 */
class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = ChatDepartment::query()
            ->with('provider:id,name,code')
            ->withCount(['knowledge', 'knowledge as active_knowledge_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')->orderBy('id')
            ->get();

        return view('admin.livechat.departments.index', [
            'departments' => $departments,
            'openByDept' => ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN)
                ->selectRaw('department_id, COUNT(*) as c')->groupBy('department_id')->pluck('c', 'department_id')->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.livechat.departments.form', [
            'department' => null,
            'providers' => AiProvider::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['name']);
        $data['is_default'] = $request->boolean('is_default');
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($data['is_default']) {
            ChatDepartment::query()->update(['is_default' => false]);
        }

        $department = ChatDepartment::query()->create($data);

        ActivityLog::log('livechat.department.created', auth('admin')->id(), ['id' => $department->id, 'slug' => $department->slug], $request->ip());

        return redirect()->route('admin.livechat.departments.index')->with('success', 'Department "'.$department->name.'" created.');
    }

    public function edit(ChatDepartment $department): View
    {
        return view('admin.livechat.departments.form', [
            'department' => $department,
            'providers' => AiProvider::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, ChatDepartment $department): RedirectResponse
    {
        $data = $this->validated($request, $department);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['name'], $department->id);
        $data['is_default'] = $request->boolean('is_default');
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : false;

        if ($data['is_default']) {
            ChatDepartment::query()->where('id', '!=', $department->id)->update(['is_default' => false]);
            $data['is_active'] = true; // a default department must stay active
        } elseif ($department->is_default) {
            // Never leave the store without a default: keep the flag if this is the only active department.
            $otherActive = ChatDepartment::query()->where('id', '!=', $department->id)->where('is_active', true)->exists();
            if (! $otherActive) {
                $data['is_default'] = true;
            }
        }

        $department->update($data);

        ActivityLog::log('livechat.department.updated', auth('admin')->id(), ['id' => $department->id, 'slug' => $department->slug], $request->ip());

        return redirect()->route('admin.livechat.departments.index')->with('success', 'Department "'.$department->name.'" saved.');
    }

    public function toggle(Request $request, ChatDepartment $department): RedirectResponse
    {
        if ($department->is_active && $department->is_default) {
            return back()->with('error', 'This is the default department — make another department default before deactivating it.');
        }

        $department->forceFill(['is_active' => ! $department->is_active])->save();
        ActivityLog::log('livechat.department.toggled', auth('admin')->id(), ['id' => $department->id, 'active' => $department->is_active], $request->ip());

        return back()->with('success', $department->name.' is now '.($department->is_active ? 'active' : 'inactive').'.');
    }

    public function destroy(Request $request, ChatDepartment $department): RedirectResponse
    {
        if ($department->is_default) {
            return back()->with('error', 'The default department cannot be deleted. Set another department as default first.');
        }

        $fallback = ChatDepartment::defaultDepartment();

        // Keep the knowledge & conversations: detach them and move open chats to the default department.
        ChatKnowledge::query()->where('department_id', $department->id)->update(['department_id' => $fallback?->id]);
        ChatConversation::query()->where('department_id', $department->id)->update(['department_id' => $fallback?->id]);

        $name = $department->name;
        $id = $department->id;
        $department->delete();

        ActivityLog::log('livechat.department.deleted', auth('admin')->id(), ['id' => $id, 'name' => $name], $request->ip());

        return redirect()->route('admin.livechat.departments.index')->with('success', 'Department "'.$name.'" deleted — its Q&A moved to '.($fallback?->name ?? 'the default').'.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?ChatDepartment $department = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]*$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['nullable', 'string', 'max:8000'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'ai_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'slug.regex' => 'The slug may only contain lowercase letters, numbers and dashes.',
        ]);

        return [
            'name' => $data['name'],
            'slug' => trim((string) ($data['slug'] ?? '')),
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'system_prompt' => ($data['system_prompt'] ?? '') !== '' ? $data['system_prompt'] : null,
            'keywords' => ($data['keywords'] ?? '') !== '' ? $data['keywords'] : null,
            'ai_provider_id' => ! empty($data['ai_provider_id']) ? (int) $data['ai_provider_id'] : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'department';
        $slug = $base;
        $i = 2;

        while (ChatDepartment::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
