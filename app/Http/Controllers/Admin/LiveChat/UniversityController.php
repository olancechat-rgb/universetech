<?php

namespace App\Http\Controllers\Admin\LiveChat;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ChatDepartment;
use App\Models\ChatKnowledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 17 — Live Chat University: the Q&A knowledge base the AI is taught from.
 * Every active article can be matched by the KnowledgeBase and injected into the system prompt.
 */
class UniversityController extends Controller
{
    public const CATEGORY_SUGGESTIONS = [
        'Delivery', 'Tracking', 'Orders', 'Returns', 'Cancel', 'Payments', 'bKash', 'Nagad', 'Bank', 'Cards',
        'Verification', 'Coupon', 'Warranty', 'Troubleshooting', 'Service', 'Repair', 'Software', 'Product', 'Price',
        'Laptops', 'Desktop', 'Gaming', 'Monitors', 'Phones', 'Networking', 'Software', 'Account', 'Login',
        'Registration', 'Profile', 'Reviews', 'Wishlist', 'Rewards', 'Vendor', 'Privacy', 'Contact', 'Showroom',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $departmentId = (int) $request->query('department', 0);
        $category = trim((string) $request->query('category', ''));
        $status = (string) $request->query('status', '');
        $status = in_array($status, ['0', '1'], true) ? $status : '';

        $query = ChatKnowledge::query()->with('department:id,name');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('question', 'like', '%'.$q.'%')
                    ->orWhere('answer', 'like', '%'.$q.'%')
                    ->orWhere('keywords', 'like', '%'.$q.'%');
            });
        }
        if ($departmentId > 0) {
            $query->where('department_id', $departmentId);
        }
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($status !== '') {
            $query->where('is_active', $status === '1');
        }

        $items = $query->orderByDesc('priority')->orderByDesc('id')->paginate(15)->withQueryString();

        $categories = ChatKnowledge::query()->whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category')->all();

        return view('admin.livechat.university.index', [
            'items' => $items,
            'departments' => ChatDepartment::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'categories' => $categories,
            'q' => $q,
            'departmentId' => $departmentId,
            'category' => $category,
            'status' => $status,
            'stats' => [
                'total' => ChatKnowledge::query()->count(),
                'active' => ChatKnowledge::query()->where('is_active', true)->count(),
                'inactive' => ChatKnowledge::query()->where('is_active', false)->count(),
                'categories' => ChatKnowledge::query()->whereNotNull('category')->distinct()->count('category'),
                'used' => (int) ChatKnowledge::query()->sum('usage_count'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.livechat.university.form', [
            'item' => null,
            'departments' => ChatDepartment::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'categories' => self::CATEGORY_SUGGESTIONS,
            'presetDepartment' => (int) $request->query('department', 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $item = ChatKnowledge::query()->create($data);

        ActivityLog::log('livechat.knowledge.created', auth('admin')->id(), ['id' => $item->id, 'question' => mb_substr($item->question, 0, 80)], $request->ip());

        return redirect()->route('admin.livechat.university.index')->with('success', 'Q&A added to Live Chat University.');
    }

    public function edit(ChatKnowledge $knowledge): View
    {
        return view('admin.livechat.university.form', [
            'item' => $knowledge,
            'departments' => ChatDepartment::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'categories' => self::CATEGORY_SUGGESTIONS,
            'presetDepartment' => (int) $knowledge->department_id,
        ]);
    }

    public function update(Request $request, ChatKnowledge $knowledge): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : false;

        $knowledge->update($data);

        ActivityLog::log('livechat.knowledge.updated', auth('admin')->id(), ['id' => $knowledge->id], $request->ip());

        return redirect()->route('admin.livechat.university.index')->with('success', 'Q&A updated.');
    }

    public function toggle(Request $request, ChatKnowledge $knowledge): RedirectResponse
    {
        $knowledge->forceFill(['is_active' => ! $knowledge->is_active])->save();
        ActivityLog::log('livechat.knowledge.toggled', auth('admin')->id(), ['id' => $knowledge->id, 'active' => $knowledge->is_active], $request->ip());

        return back()->with('success', 'Q&A is now '.($knowledge->is_active ? 'active' : 'inactive').'.');
    }

    public function destroy(Request $request, ChatKnowledge $knowledge): RedirectResponse
    {
        $id = $knowledge->id;
        $knowledge->delete();
        ActivityLog::log('livechat.knowledge.deleted', auth('admin')->id(), ['id' => $id], $request->ip());

        return back()->with('success', 'Q&A removed from Live Chat University.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:chat_departments,id'],
            'category' => ['nullable', 'string', 'max:80'],
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        return [
            'department_id' => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'category' => trim((string) ($data['category'] ?? '')) ?: null,
            'question' => trim($data['question']),
            'answer' => trim($data['answer']),
            'keywords' => trim((string) ($data['keywords'] ?? '')) ?: null,
            'priority' => (int) ($data['priority'] ?? 0),
        ];
    }
}
