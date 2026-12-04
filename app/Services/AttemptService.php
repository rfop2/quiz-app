<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AttemptService
{
    public function __construct(private readonly AttemptScoringService $scoringService) {}

    public function startAttempt(Quiz $quiz, int $userId): Attempt
    {
        return $quiz->attempts()->create([
            'user_id' => $userId,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'score' => 0,
            'notification_status' => false,
        ]);
    }

    /**
     * @param  list<array{question_id: int, selected_option_id: int}>  $answers
     * @return array{
     *     attempt: Attempt,
     *     total_correct: int,
     *     total_questions: int,
     *     percentage: float,
     *     message: string,
     *     questions: list<array{
     *         question_id: int,
     *         question: string,
     *         selected_option: array{id: int, text: string, description: string|null},
     *         is_correct: bool,
     *         correct_option: array{id: int, text: string, description: string|null},
     *         explanation: string|null
     *     }>
     * }
     */
    public function submitAttempt(Attempt $attempt, array $answers): array
    {
        return DB::transaction(function () use ($attempt, $answers): array {
            $lockedAttempt = Attempt::query()
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if ($lockedAttempt->status === Attempt::STATUS_FINISHED) {
                return $this->scoringService->calculate($lockedAttempt);
            }

            $lockedAttempt->answers()->createMany($answers);
            $result = $this->scoringService->calculate($lockedAttempt);

            $lockedAttempt->update([
                'status' => Attempt::STATUS_FINISHED,
                'score' => $result['percentage'],
            ]);

            $result['attempt'] = $lockedAttempt->refresh();

            return $result;
        }, attempts: 3);
    }

    /**
     * @return array{
     *     attempt: Attempt,
     *     total_correct: int,
     *     total_questions: int,
     *     percentage: float,
     *     message: string,
     *     questions: list<array{
     *         question_id: int,
     *         question: string,
     *         selected_option: array{id: int, text: string, description: string|null},
     *         is_correct: bool,
     *         correct_option: array{id: int, text: string, description: string|null},
     *         explanation: string|null
     *     }>
     * }
     */
    public function getCompletedAttemptResult(Attempt $attempt): array
    {
        if ($attempt->status !== Attempt::STATUS_FINISHED) {
            throw new ConflictHttpException('Results are not available until the attempt is finished.');
        }

        return $this->scoringService->calculate($attempt);
    }
}
