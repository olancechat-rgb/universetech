<?php

namespace App\Services\LiveChat;

use App\Models\ChatDepartment;

/**
 * Picks the department that best matches a visitor message using each department's
 * comma-separated keywords. Returns null when nothing matches (keep the current department).
 */
class DepartmentRouter
{
    public function route(string $text): ?ChatDepartment
    {
        $lower = mb_strtolower(trim($text));
        if ($lower === '') {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (ChatDepartment::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() as $department) {
            $score = 0;
            foreach ($department->keywordList() as $keyword) {
                if (mb_strlen($keyword) < 2) {
                    continue;
                }
                if (mb_strpos($lower, $keyword) !== false) {
                    $score += mb_strlen($keyword) >= 5 ? 3 : 2;
                }
            }
            if ($score > $bestScore) {
                $best = $department;
                $bestScore = $score;
            }
        }

        return $best;
    }
}
