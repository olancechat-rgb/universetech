<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\LiveChat\ChatEngine;
use App\Services\LiveChat\LiveChatConfig;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Phase 17 — public Live Chat widget endpoints (visitor side).
 * The visitor is identified by the unguessable 64-char conversation token kept in localStorage.
 */
class LiveChatController extends Controller
{
    public function __construct(private readonly ChatEngine $engine)
    {
    }

    /** POST /livechat/start — resume the token's conversation or start a new one with the greeting. */
    public function start(Request $request): JsonResponse
    {
        if (! LiveChatConfig::bool('livechat_enabled')) {
            return response()->json(['ok' => false, 'message' => 'Live chat is currently unavailable.'], 404);
        }

        $data = $request->validate([
            'token' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'name' => ['nullable', 'string', 'max:90'],
            'page' => ['nullable', 'string', 'max:240'],
        ]);

        [$conversation, $created, $greeting] = $this->engine->startConversation($request, $data['token'] ?? null, [
            'name' => $data['name'] ?? null,
            'page' => $data['page'] ?? null,
        ]);

        $messages = [];
        if ($created && $greeting) {
            $messages = [$greeting];
        }

        return response()->json([
            'ok' => true,
            'token' => $conversation->token,
            'created' => $created,
            'conversation' => $this->conversationState($conversation),
            'messages' => array_map(fn (ChatMessage $m) => $this->mapMessage($m), $messages),
        ]);
    }

    /** GET /livechat/{token}/messages?after_id=N — poll new messages. */
    public function messages(Request $request, string $token): JsonResponse
    {
        $conversation = ChatEngine::findByToken($token);
        if (! $conversation) {
            return response()->json(['ok' => false, 'not_found' => true], 404);
        }

        $afterId = max(0, (int) $request->query('after_id', 0));

        if ($afterId > 0) {
            $rows = $conversation->messages()->with('admin:id,name')->where('id', '>', $afterId)->orderBy('id')->limit(200)->get();
        } else {
            $rows = $conversation->messages()->with('admin:id,name')->orderByDesc('id')->limit(200)->get()->reverse()->values();
        }

        $this->engine->markReadByVisitor($conversation);

        return response()->json([
            'ok' => true,
            'conversation' => $this->conversationState($conversation->fresh()),
            'messages' => $rows->map(fn (ChatMessage $m) => $this->mapMessage($m))->all(),
        ]);
    }

    /** POST /livechat/{token}/send — visitor message + (Auto ON) the AI reply. */
    public function send(Request $request, string $token): JsonResponse
    {
        if (! LiveChatConfig::bool('livechat_enabled')) {
            return response()->json(['ok' => false, 'message' => 'Live chat is currently unavailable.'], 404);
        }

        $conversation = ChatEngine::findByToken($token);
        if (! $conversation) {
            return response()->json(['ok' => false, 'not_found' => true], 404);
        }

        if (! $conversation->isOpen()) {
            return response()->json([
                'ok' => false,
                'closed' => true,
                'message' => 'This chat has been closed. Start a new chat to talk to us again.',
                'conversation' => $this->conversationState($conversation),
            ], 422);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $body = trim($data['body']);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => 'Type a message first.']);
        }

        $created = $this->engine->visitorSend($conversation, $body);

        return response()->json([
            'ok' => true,
            'conversation' => $this->conversationState($conversation->fresh()),
            'messages' => array_map(fn (ChatMessage $m) => $this->mapMessage($m->loadMissing('admin')), $created),
        ]);
    }

    /** @return array<string, mixed> */
    private function conversationState(ChatConversation $conversation): array
    {
        return [
            'status' => $conversation->status,
            'closed' => ! $conversation->isOpen(),
            'ai_active' => (bool) $conversation->ai_active,
            'needs_human' => (bool) $conversation->needs_human,
            'auto' => LiveChatConfig::bool('livechat_auto'),
        ];
    }

    /** @return array<string, mixed> */
    private function mapMessage(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender' => $message->sender,
            'body' => $message->body,
            'time' => Clock::display($message->created_at, 'h:i A'),
            'admin_name' => $message->sender === ChatMessage::SENDER_STAFF ? ($message->admin?->name ?? 'Support') : null,
        ];
    }
}
