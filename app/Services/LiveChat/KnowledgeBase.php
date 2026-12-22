<?php

namespace App\Services\LiveChat;

use App\Models\ChatKnowledge;
use Illuminate\Support\Collection;

/**
 * Live Chat University matcher — picks the best Q&A rows for a visitor message and
 * injects them into the AI system prompt. Pure lexical scoring (keywords + question tokens).
 */
class KnowledgeBase
{
    private const STOPWORDS = [
        'the', 'a', 'an', 'is', 'are', 'am', 'was', 'were', 'be', 'been', 'to', 'of', 'in', 'on', 'for', 'and', 'or',
        'do', 'does', 'did', 'can', 'could', 'will', 'would', 'should', 'i', 'my', 'me', 'we', 'you', 'your', 'it', 'its',
        'this', 'that', 'these', 'those', 'with', 'how', 'what', 'when', 'where', 'why', 'who', 'which', 'there', 'have',
        'has', 'had', 'from', 'at', 'by', 'about', 'if', 'please', 'need', 'want', 'know', 'tell', 'give', 'kivabe',
        'ami', 'amar', 'apni', 'apnar', 'tumi', 'tomar', 'ki', 'kothay', 'kobe', 'keno', 'er', 'ar', 'ekta', 'kore',
        'kore', 'korte', 'korbo', 'chai', 'hoy', 'na', 'nai', 'ache', 'ase', 'hay', 'kemon', 'kono',
    ];

    /**
     * @return Collection<int, ChatKnowledge>
     */
    public function match(string $text, ?int $departmentId = null, int $limit = 4): Collection
    {
        $limit = max(1, min(10, $limit));
        $lower = mb_strtolower(trim($text));
        if ($lower === '') {
            return collect();
        }
        $tokens = $this->tokens($text);
        if ($tokens === []) {
            return collect();
        }

        $rows = ChatKnowledge::query()
            ->where('is_active', true)
            ->when($departmentId, fn ($q) => $q->where(fn ($w) => $w->where('department_id', $departmentId)->orWhereNull('department_id')))
            ->orderByDesc('priority')
            ->limit(600)
            ->get();

        $scored = [];
        foreach ($rows as $row) {
            $score = $this->score($row, $lower, $tokens, $departmentId);
            if ($score >= 2.0) {
                $scored[] = ['row' => $row, 'score' => $score];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        $picked = collect(array_slice($scored, 0, $limit))->map(fn ($s) => $s['row'])->values();

        if ($picked->isNotEmpty()) {
            ChatKnowledge::query()->whereIn('id', $picked->pluck('id')->all())->increment('usage_count');
        }

        return $picked;
    }

    /** @return array<int, string> */
    public function tokens(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach ($parts as $token) {
            if (mb_strlen($token) < 2 || in_array($token, self::STOPWORDS, true)) {
                continue;
            }
            $out[$token] = true;
        }

        return array_keys($out);
    }

    private function score(ChatKnowledge $row, string $lowerText, array $tokens, ?int $departmentId): float
    {
        $score = 0.0;

        foreach ($row->keywordList() as $keyword) {
            if (mb_strlen($keyword) < 2) {
                continue;
            }
            if (mb_strpos($lowerText, $keyword) !== false) {
                $score += 3.0 + (str_contains($keyword, ' ') ? 1.0 : 0.0);
            }
        }

        $questionTokens = array_unique($this->tokens((string) $row->question));
        $overlap = array_intersect($questionTokens, $tokens);
        $score += count($overlap) * 2.0;

        $category = mb_strtolower((string) $row->category);
        if ($category !== '' && mb_strlen($category) >= 3 && mb_strpos($lowerText, $category) !== false) {
            $score += 1.0;
        }

        if ($departmentId && (int) $row->department_id === $departmentId) {
            $score += 1.0;
        } elseif ($row->department_id !== null && $departmentId && (int) $row->department_id !== $departmentId) {
            $score -= 1.0;
        }

        // Tiny tie-breaker so higher-priority entries win equal matches.
        $score += ((int) $row->priority) * 0.05;

        return $score;
    }
}
