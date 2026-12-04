<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Option;
use LogicException;

class AttemptScoringService
{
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
    public function calculate(Attempt $attempt): array
    {
        $attempt->loadMissing(['quiz.questions.options', 'answers.selectedOption']);
        $answers = $attempt->answers->keyBy('question_id');
        $breakdown = [];
        $totalCorrect = 0;

        foreach ($attempt->quiz->questions as $question) {
            $selectedOption = $answers->get($question->id)?->selectedOption;
            $correctOption = $question->options->firstWhere('is_correct', true);

            if (! $selectedOption instanceof Option || ! $correctOption instanceof Option) {
                throw new LogicException('The attempt does not contain a complete, valid answer set.');
            }

            $isCorrect = $selectedOption->is($correctOption);
            $totalCorrect += $isCorrect ? 1 : 0;

            $breakdown[] = [
                'question_id' => $question->id,
                'question' => $question->text,
                'selected_option' => $this->serializeOption($selectedOption),
                'is_correct' => $isCorrect,
                'correct_option' => $this->serializeOption($correctOption),
                'explanation' => $question->explanation,
            ];
        }

        $totalQuestions = $attempt->quiz->questions->count();
        $percentage = $totalQuestions === 0
            ? 0.0
            : round(($totalCorrect / $totalQuestions) * 100, 2);

        return [
            'attempt' => $attempt,
            'total_correct' => $totalCorrect,
            'total_questions' => $totalQuestions,
            'percentage' => $percentage,
            'message' => $this->performanceMessage($percentage),
            'questions' => $breakdown,
        ];
    }

    public function performanceMessage(float $percentage): string
    {
        if ($percentage >= 80) {
            return 'Nice work!';
        }

        if ($percentage >= 50) {
            return 'Good job! Keep improving!';
        }

        return 'Keep studying and try again!';
    }

    /**
     * @return array{id: int, text: string, description: string|null}
     */
    private function serializeOption(Option $option): array
    {
        return [
            'id' => $option->id,
            'text' => $option->text,
            'description' => $option->description,
        ];
    }
}
