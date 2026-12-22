<?php

namespace App\Http\Controllers\Admin\LiveChat;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\LiveChat\ChatEngine;
use App\Services\LiveChat\LiveChatConfig;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 17 — Live Chat Inbox: staff answer visitors manually, take over from the AI,
 * resume the AI and close / reopen conversations. The UI is a light SPA over JSON endpoints.
 */
class InboxController extends Controller
{
    public const FOLDERS = [
        'all' => 'All chats',
        'open' => 'Open',
        'awaiting' => 'Awaiting reply',
        'ai' => 'AI handling',
        'mine' => 'Assigned to me',
        'closed' => 'Closed',
    ];

    public function __construct(private readonly ChatEngine $engine)
    {
    }

    public function index(Request $request): View
    {
        $folder = (string) $request->query('folder', 'all');
        if (! array_key_exists($folder, self::FOLDERS)) {
            $folder = 'all';
        }

        return view('admin.livechat.inbox', [
            'folders' => self::FOLDERS,
            'folder' => $folder,
            'q' => trim((string) $request->query('q', '')),
            'openId' => (int) $request->query('c', 0),
            'auto' => LiveChatConfig::bool('livechat_auto'),
            'enabled' => LiveChatConfig::bool('livechat_enabled'),
            'counts' => $this->counts(),
        ]);
    }

    /** GET /admin/livechat/conversations — list for the current folder + search. */
    public function conversations(Request $request): JsonResponse
    {
        $folder = (string) $request->query('folder', 'all');
        $q = trim((string) $request->query('q', ''));
        $me = (int) auth('admin')->id();

        $query = ChatConversation::query()->with(['department:id,name', 'admin:id,name', 'order:id,order_no']);

        match ($folder) {
            'open' => $query->where('status', ChatConversation::STATUS_OPEN),
            'awaiting' => $query->where('status', ChatConversation::STATUS_OPEN)->where('ai_active', false),
            'ai' => $query->where('status', ChatConversation::STATUS_OPEN)->where('ai_active', true),
            'closed' => $query->where('status', ChatConversation::STATUS_CLOSED),
            'mine' => $query->where('status', ChatConversation::STATUS_OPEN)->where('assigned_to', $me),
            default => null,
        };

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('visitor_name', 'like', '%'.$q.'%')
                    ->orWhere('visitor_phone', 'like', '%'.$q.'%')
                    ->orWhere('last_message_preview', 'like', '%'.$q.'%');
                if (ctype_digit($q)) {
                    $w->orWhere('id', (int) $q);
                }
            });
        }

        $rows = $query->orderByDesc('last_message_at')->orderByDesc('id')->limit(120)->get();

        return response()->json([
            'ok' => true,
            'conversations' => $rows->map(fn (ChatConversation $c) => $this->row($c))->all(),
            'counts' => $this->counts(),
        ]);
    }

    /** GET /admin/livechat/conversations/{conversation}/messages?after_id=N */
    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));

        if ($afterId > 0) {
            $rows = $conversation->messages()->with('admin:id,name')->where('id', '>', $afterId)->orderBy('id')->limit(200)->get();
        } else {
            $rows = $conversation->messages()->with('admin:id,name')->orderByDesc('id')->limit(200)->get()->reverse()->values();
        }

        $this->engine->markReadByAdmin($conversation);

        return response()->json([
            'ok' => true,
            'conversation' => $this->state($conversation->fresh()),
            'messages' => $rows->map(fn (ChatMessage $m) => $this->msg($m))->all(),
        ]);
    }

    /** POST /admin/livechat/conversations/{conversation}/reply */
    public function reply(Request $request, ChatConversation $conversation): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $body = trim($data['body']);
        if ($body === '') {
            return response()->json(['ok' => false, 'message' => 'Type a reply first.'], 422);
        }

        $admin = auth('admin')->user();
        $message = $this->engine->staffSend($conversation, $admin, $body);
        $message->load('admin:id,name');

        return response()->json([
            'ok' => true,
            'message' => $this->msg($message),
            'conversation' => $this->state($conversation->fresh()),
        ]);
    }

    /** POST /admin/livechat/conversations/{conversation}/takeover — pause AI, assign to me. */
    public function takeover(Request $request, ChatConversation $conversation): JsonResponse
    {
        if (! $conversation->isOpen()) {
            return response()->json(['ok' => false, 'message' => 'This conversation is closed — reopen it first.'], 422);
        }
        $admin = auth('admin')->user();
        $this->engine->takeover($conversation, $admin);
        ActivityLog::log('livechat.conversation.takeover', $admin->id, ['conversation' => $conversation->id], $request->ip());

        return response()->json(['ok' => true, 'conversation' => $this->state($conversation->fresh())]);
    }

    /** POST /admin/livechat/conversations/{conversation}/resume-ai */
    public function resumeAi(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->engine->resumeAi($conversation);
        ActivityLog::log('livechat.conversation.resume_ai', auth('admin')->id(), ['conversation' => $conversation->id], $request->ip());

        return response()->json(['ok' => true, 'conversation' => $this->state($conversation->fresh())]);
    }

    /** POST /admin/livechat/conversations/{conversation}/close */
    public function close(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->engine->close($conversation, auth('admin')->user());
        ActivityLog::log('livechat.conversation.closed', auth('admin')->id(), ['conversation' => $conversation->id], $request->ip());

        return response()->json(['ok' => true, 'conversation' => $this->state($conversation->fresh())]);
    }

    /** POST /admin/livechat/conversations/{conversation}/reopen */
    public function reopen(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->engine->reopen($conversation);
        ActivityLog::log('livechat.conversation.reopened', auth('admin')->id(), ['conversation' => $conversation->id], $request->ip());

        return response()->json(['ok' => true, 'conversation' => $this->state($conversation->fresh())]);
    }

    /* ------------------------------------------------------------------ helpers */

    /** @return array<string, int> */
    private function counts(): array
    {
        $me = (int) auth('admin')->id();
        $open = ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN);

        return [
            'all' => ChatConversation::query()->count(),
            'open' => (clone $open)->count(),
            'awaiting' => (clone $open)->where('ai_active', false)->count(),
            'ai' => (clone $open)->where('ai_active', true)->count(),
            'closed' => ChatConversation::query()->where('status', ChatConversation::STATUS_CLOSED)->count(),
            'mine' => (clone $open)->where('assigned_to', $me)->count(),
            'unread' => (int) ChatConversation::query()->where('status', ChatConversation::STATUS_OPEN)->sum('unread_for_admin'),
        ];
    }

    /** @return array<string, mixed> */
    private function row(ChatConversation $c): array
    {
        $when = $c->last_message_at ?? $c->created_at;

        return [
            'id' => $c->id,
            'name' => $c->visitorLabel(),
            'phone' => $c->visitor_phone,
            'preview' => (string) ($c->last_message_preview ?? ''),
            'status' => $c->status,
            'mode' => $c->mode,
            'ai_active' => (bool) $c->ai_active,
            'needs_human' => (bool) $c->needs_human,
            'unread' => (int) $c->unread_for_admin,
            'assigned' => $c->admin?->name,
            'department' => $c->department?->name,
            'order_no' => $c->order_id ? ($c->order?->order_no) : null,
            'time' => $when ? Clock::display($when, 'd M, h:i A') : '',
            'ts' => $when?->timestamp ?? 0,
        ];
    }

    /** @return array<string, mixed> */
    private function state(ChatConversation $conversation): array
    {
        $conversation->loadMissing(['admin:id,name', 'department:id,name', 'order:order_no,id']);

        return [
            'id' => $conversation->id,
            'name' => $conversation->visitorLabel(),
            'phone' => $conversation->visitor_phone,
            'status' => $conversation->status,
            'closed' => ! $conversation->isOpen(),
            'mode' => $conversation->mode,
            'ai_active' => (bool) $conversation->ai_active,
            'needs_human' => (bool) $conversation->needs_human,
            'assigned' => $conversation->admin?->name,
            'assigned_id' => $conversation->assigned_to,
            'department' => $conversation->department?->name,
            'order_no' => $conversation->order?->order_no,
            'ai_name' => LiveChatConfig::get('livechat_ai_name'),
            'auto' => LiveChatConfig::bool('livechat_auto'),
        ];
    }

    /** @return array<string, mixed> */
    private function msg(ChatMessage $m): array
    {
        $meta = is_array($m->meta) ? $m->meta : [];

        return [
            'id' => $m->id,
            'sender' => $m->sender,
            'body' => $m->body,
            'time' => Clock::display($m->created_at, 'h:i A'),
            'admin_name' => $m->sender === ChatMessage::SENDER_STAFF ? ($m->admin?->name ?? 'Staff') : null,
            'tools' => array_values(array_map(fn ($t) => is_array($t) ? ($t['tool'] ?? '') : (string) $t, (array) ($meta['tools'] ?? []))),
            'handover' => ! empty($meta['handover']),
            'error' => isset($meta['error']) ? (string) $meta['error'] : null,
            'greeting' => ! empty($meta['greeting']),
        ];
    }
}
