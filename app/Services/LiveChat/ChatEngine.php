<?php

namespace App\Services\LiveChat;

use App\Models\ChatConversation;
use App\Models\ChatDepartment;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\LiveChat\Ai\AiManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Phase 17 — Live Chat engine: conversation lifecycle, visitor messages, AI auto-reply
 * (with the JSON tool protocol + tool loop) and staff actions (reply / takeover / close).
 */
class ChatEngine
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly KnowledgeBase $kb,
        private readonly DepartmentRouter $router,
        private readonly ChatTools $tools,
    ) {
    }

    /* ----------------------------------------------------------- conversation start */

    /**
     * Return the existing conversation for the browser token, or create a new one with the greeting.
     *
     * @return array{0: ChatConversation, 1: bool, 2: ?ChatMessage} [conversation, created, greeting]
     */
    public function startConversation(Request $request, ?string $token, array $visitor = []): array
    {
        if ($token) {
            $existing = ChatConversation::query()->where('token', $token)->first();
            if ($existing) {
                return [$existing, false, null];
            }
        }

        $token = $token ?: bin2hex(random_bytes(32));
        $auto = LiveChatConfig::bool('livechat_auto');
        $department = ChatDepartment::defaultDepartment();
        $user = auth('web')->user();

        $conversation = ChatConversation::query()->create([
            'token' => $token,
            'visitor_name' => ($visitor['name'] ?? '') !== '' ? Str::limit((string) $visitor['name'], 90, '') : null,
            'visitor_email' => ($visitor['email'] ?? '') !== '' ? Str::limit((string) $visitor['email'], 140, '') : null,
            'visitor_phone' => ($visitor['phone'] ?? '') !== '' ? Str::limit((string) $visitor['phone'], 28, '') : null,
            'user_id' => $user?->id,
            'department_id' => $department?->id,
            'mode' => $auto ? ChatConversation::MODE_AUTO : ChatConversation::MODE_MANUAL,
            'status' => ChatConversation::STATUS_OPEN,
            'ai_active' => $auto,
            'needs_human' => false,
            'visitor_ip' => $request->ip(),
            'visitor_agent' => Str::limit((string) $request->userAgent(), 240, ''),
            'page_url' => ($visitor['page'] ?? '') !== '' ? Str::limit((string) $visitor['page'], 240, '') : null,
            'last_message_at' => now(),
        ]);

        $welcome = LiveChatConfig::get('livechat_welcome');
        $greeting = $conversation->messages()->create([
            'sender' => $auto ? ChatMessage::SENDER_AI : ChatMessage::SENDER_SYSTEM,
            'body' => $welcome,
            'meta' => ['greeting' => true],
            'is_read' => true,
        ]);

        $conversation->forceFill(['last_message_preview' => Str::limit($welcome, 120)])->save();

        return [$conversation, true, $greeting];
    }

    public static function findByToken(string $token): ?ChatConversation
    {
        return ChatConversation::query()->where('token', $token)->first();
    }

    /* ---------------------------------------------------------------- visitor message */

    /**
     * Store a visitor message, re-route the department and (when Auto is on) run the AI reply loop.
     *
     * @return array<int, ChatMessage> every message created by this call (visitor message first)
     */
    public function visitorSend(ChatConversation $conversation, string $body): array
    {
        $body = trim($body);
        $created = [];

        $created[] = $conversation->messages()->create([
            'sender' => ChatMessage::SENDER_VISITOR,
            'body' => $body,
            'is_read' => false,
        ]);

        $matched = $this->router->route($body);
        $departmentId = $conversation->department_id;
        if ($matched && (int) $matched->id !== (int) $conversation->department_id) {
            $departmentId = $matched->id;
        }

        $conversation->forceFill([
            'department_id' => $departmentId,
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($body, 120),
        ])->save();
        $conversation->refresh();

        if ($this->shouldAutoReply($conversation)) {
            foreach ($this->aiReply($conversation) as $message) {
                $created[] = $message;
            }
            $conversation->refresh();

            // AI handled it completely → no unread for staff. Fallback / handover → needs staff attention.
            if ($conversation->needs_human || ! $conversation->ai_active) {
                $conversation->forceFill(['unread_for_admin' => $conversation->unread_for_admin + 1])->save();
            }
        } else {
            $conversation->forceFill(['unread_for_admin' => $conversation->unread_for_admin + 1])->save();
        }

        return $created;
    }

    public function shouldAutoReply(ChatConversation $conversation): bool
    {
        return LiveChatConfig::bool('livechat_auto')
            && $conversation->status === ChatConversation::STATUS_OPEN
            && $conversation->ai_active
            && ! $conversation->needs_human;
    }

    /**
     * Run the AI answer loop for the conversation's latest visitor message.
     *
     * @return array<int, ChatMessage> created AI / system messages
     */
    public function aiReply(ChatConversation $conversation): array
    {
        $department = $conversation->department ?: ChatDepartment::defaultDepartment();
        $provider = $this->ai->forDepartment($department);

        if (! $provider) {
            return $this->fallback($conversation, 'No enabled AI provider with a default is configured.');
        }

        $lastVisitor = $conversation->messages()->where('sender', ChatMessage::SENDER_VISITOR)->orderByDesc('id')->value('body');
        $knowledge = $this->kb->match((string) $lastVisitor, $department?->id, LiveChatConfig::int('livechat_knowledge_top_k', 1, 10));
        $system = SystemPrompt::build($conversation, $department, $knowledge);
        $history = $this->history($conversation);
        $rounds = LiveChatConfig::int('livechat_tool_rounds', 0, 3);
        $toolLog = [];
        $executed = 0;

        while (true) {
            $result = $this->ai->chat($provider, $system, $history);

            if (! $result['ok']) {
                return $this->fallback($conversation, (string) $result['error']);
            }

            $content = trim((string) $result['content']);
            $tool = $this->parseTool($content);

            if (! $tool) {
                break; // final answer text
            }

            if ($executed >= $rounds) {
                // Tool budget exhausted → hand the chat to a human instead of looping.
                $conversation->forceFill(['ai_active' => false, 'needs_human' => true])->save();
                $sys = $this->createSystem($conversation, LiveChatConfig::get('livechat_handover_message'), ['handover' => true, 'reason' => 'tool round limit']);

                return [$sys];
            }

            $executed++;
            $toolResult = $this->tools->run($tool['tool'], $tool['args'], $conversation);
            $toolLog[] = [
                'tool' => $tool['tool'],
                'args' => $tool['args'],
                'ok' => (bool) ($toolResult['ok'] ?? false),
                'handover' => ! empty($toolResult['handover']),
            ];

            if (! empty($toolResult['handover'])) {
                $sys = $this->createSystem($conversation, LiveChatConfig::get('livechat_handover_message'), [
                    'handover' => true,
                    'reason' => $toolResult['reason'] ?? null,
                    'department' => $department?->name,
                ]);

                return [$sys];
            }

            $history[] = ['role' => 'assistant', 'content' => $content];
            $history[] = [
                'role' => 'user',
                'content' => 'TOOL RESULT ['.$tool['tool'].']: '.json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    ."\n\nUse this result to answer the customer. Reply with ONLY another tool JSON object if truly needed (max {$rounds} tool calls in total), otherwise write the final reply text in the customer language.",
            ];
        }

        $text = trim($content);
        if ($text === '') {
            $text = LiveChatConfig::get('livechat_fallback_message');
        }

        $aiMessage = $conversation->messages()->create([
            'sender' => ChatMessage::SENDER_AI,
            'body' => $text,
            'is_read' => false,
            'meta' => [
                'provider_id' => $provider->id,
                'provider' => $provider->code,
                'model' => $result['model'] ?? $provider->model,
                'department' => $department?->name,
                'knowledge_ids' => $knowledge->pluck('id')->all(),
                'tools' => $toolLog,
                'usage' => $result['usage'] ?? [],
            ],
        ]);

        $conversation->forceFill([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($text, 120),
        ])->save();

        return [$aiMessage];
    }

    /** Convert an AI failure into the fallback system message + hand over to staff. */
    private function fallback(ChatConversation $conversation, string $error): array
    {
        $conversation->forceFill(['ai_active' => false, 'needs_human' => true])->save();

        $message = $conversation->messages()->create([
            'sender' => ChatMessage::SENDER_SYSTEM,
            'body' => LiveChatConfig::get('livechat_fallback_message'),
            'meta' => ['error' => Str::limit($error, 300)],
        ]);

        $conversation->forceFill([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($message->body, 120),
        ])->save();

        return [$message];
    }

    /**
     * Extract a tool call from the AI text: {"tool":"name","args":{...}} (raw or inside fences).
     *
     * @return array{tool: string, args: array<string, mixed>}|null
     */
    public function parseTool(string $content): ?array
    {
        $text = trim($content);
        if ($text === '') {
            return null;
        }
        if (str_starts_with($text, '```')) {
            $text = trim((string) preg_replace('/^```[a-zA-Z0-9_-]*\s*|\s*```$/', '', $text));
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded) && preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
        }

        if (! is_array($decoded) || ! isset($decoded['tool']) || ! is_string($decoded['tool']) || $decoded['tool'] === '') {
            return null;
        }

        return [
            'tool' => strtolower(trim($decoded['tool'])),
            'args' => is_array($decoded['args'] ?? null) ? $decoded['args'] : [],
        ];
    }

    /**
     * Recent conversation history for the AI (visitor → user, ai/staff → assistant).
     *
     * @return array<int, array{role: string, content: string}>
     */
    private function history(ChatConversation $conversation): array
    {
        $rows = $conversation->messages()
            ->whereIn('sender', [ChatMessage::SENDER_VISITOR, ChatMessage::SENDER_AI, ChatMessage::SENDER_STAFF])
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->reverse()
            ->values();

        if ($rows->isEmpty()) {
            return [['role' => 'user', 'content' => 'Hello']];
        }

        return $rows->map(fn (ChatMessage $m): array => [
            'role' => $m->sender === ChatMessage::SENDER_VISITOR ? 'user' : 'assistant',
            'content' => Str::limit((string) $m->body, 3000, ''),
        ])->all();
    }

    /* -------------------------------------------------------------------- staff side */

    public function staffSend(ChatConversation $conversation, User $admin, string $body): ChatMessage
    {
        if (! $conversation->isOpen()) {
            throw ValidationException::withMessages(['body' => 'This conversation is closed. Reopen it before replying.']);
        }

        $message = $conversation->messages()->create([
            'sender' => ChatMessage::SENDER_STAFF,
            'body' => trim($body),
            'admin_id' => $admin->id,
            'is_read' => false,
        ]);

        $conversation->forceFill([
            'ai_active' => false,          // a human is now answering — AI pauses for this conversation
            'needs_human' => false,
            'assigned_to' => $conversation->assigned_to ?: $admin->id,
            'unread_for_visitor' => $conversation->unread_for_visitor + 1,
            'unread_for_admin' => 0,
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($message->body, 120),
        ])->save();

        return $message;
    }

    public function takeover(ChatConversation $conversation, User $admin): void
    {
        $conversation->forceFill([
            'ai_active' => false,
            'needs_human' => false,
            'assigned_to' => $admin->id,
            'unread_for_admin' => 0,
        ])->save();

        $this->createSystem($conversation, $admin->name.' joined the chat.');
    }

    public function resumeAi(ChatConversation $conversation): void
    {
        if (! LiveChatConfig::bool('livechat_auto')) {
            throw ValidationException::withMessages(['ai' => 'Live Chat Auto is turned off. Enable it in Live Chat Settings first.']);
        }
        if (! $conversation->isOpen()) {
            throw ValidationException::withMessages(['ai' => 'Reopen the conversation before resuming the AI.']);
        }

        $conversation->forceFill(['ai_active' => true, 'needs_human' => false])->save();
        $this->createSystem($conversation, 'AI assistant resumed.');
    }

    public function close(ChatConversation $conversation, ?User $admin = null): void
    {
        $conversation->forceFill([
            'status' => ChatConversation::STATUS_CLOSED,
            'closed_at' => now(),
            'needs_human' => false,
            'unread_for_admin' => 0,
        ])->save();

        $this->createSystem($conversation, 'Conversation closed'.($admin ? ' by '.$admin->name : '').'.');
    }

    public function reopen(ChatConversation $conversation): void
    {
        $auto = LiveChatConfig::bool('livechat_auto');
        $conversation->forceFill([
            'status' => ChatConversation::STATUS_OPEN,
            'closed_at' => null,
            'ai_active' => $auto,
            'needs_human' => false,
        ])->save();

        $this->createSystem($conversation, 'Conversation reopened.');
    }

    public function markReadByAdmin(ChatConversation $conversation): void
    {
        if ($conversation->unread_for_admin !== 0) {
            $conversation->forceFill(['unread_for_admin' => 0])->saveQuietly();
        }
        $conversation->messages()->where('sender', ChatMessage::SENDER_VISITOR)->where('is_read', false)->update(['is_read' => true]);
    }

    public function markReadByVisitor(ChatConversation $conversation): void
    {
        if ($conversation->unread_for_visitor !== 0) {
            $conversation->forceFill(['unread_for_visitor' => 0])->saveQuietly();
        }
        $conversation->messages()->where('sender', '!=', ChatMessage::SENDER_VISITOR)->where('is_read', false)->update(['is_read' => true]);
    }

    /** System notice visible to both sides (joined / resumed / closed / reopened). */
    public function createSystem(ChatConversation $conversation, string $body, array $meta = []): ChatMessage
    {
        $message = $conversation->messages()->create([
            'sender' => ChatMessage::SENDER_SYSTEM,
            'body' => $body,
            'meta' => $meta ?: null,
            'is_read' => true,
        ]);

        $conversation->forceFill([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($body, 120),
        ])->save();

        return $message;
    }
}
