<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UserProgressService
{
    /**
     * @return Collection<int, Attempt>
     */
    public function getAttemptHistory(User $user): Collection
    {
        return $user->attempts()
            ->with('quiz:id,title')
            ->latest()
            ->get();
    }

    /**
     * @return array{
     *     total_attempts: int,
     *     completed_attempts: int,
     *     average_percentage_score: float,
     *     completed_quizzes: int
     * }
     */
    public function getStatistics(User $user): array
    {
        $statistics = DB::table('attempts')
            ->where('user_id', $user->id)
            ->selectRaw(
                <<<'SQL'
                    COUNT(*) AS total_attempts,
                    COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS completed_attempts,
                    COALESCE(AVG(CASE WHEN status = ? THEN score END), 0) AS average_percentage_score,
                    COUNT(DISTINCT CASE WHEN status = ? THEN quiz_id END) AS completed_quizzes
                SQL,
                [
                    Attempt::STATUS_FINISHED,
                    Attempt::STATUS_FINISHED,
                    Attempt::STATUS_FINISHED,
                ],
            )
            ->first();

        return [
            'total_attempts' => (int) $statistics->total_attempts,
            'completed_attempts' => (int) $statistics->completed_attempts,
            'average_percentage_score' => round((float) $statistics->average_percentage_score, 2),
            'completed_quizzes' => (int) $statistics->completed_quizzes,
        ];
    }
}
