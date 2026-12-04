<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Quiz;
use App\Models\User;
use App\Services\AttemptScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttemptScoringServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_correct_totals_percentage_and_question_breakdown(): void
    {
        $attempt = $this->createAnsweredAttempt(correctAnswers: 2);

        $result = app(AttemptScoringService::class)->calculate($attempt);

        $this->assertSame(2, $result['total_correct']);
        $this->assertSame(3, $result['total_questions']);
        $this->assertSame(66.67, $result['percentage']);
        $this->assertSame('Good job! Keep improving!', $result['message']);
        $this->assertCount(3, $result['questions']);
        $this->assertSame([true, true, false], array_column($result['questions'], 'is_correct'));

        foreach ($result['questions'] as $index => $questionResult) {
            $this->assertSame('Question '.($index + 1), $questionResult['question']);
            $this->assertSame('Explanation '.($index + 1), $questionResult['explanation']);
            $this->assertArrayHasKey('selected_option', $questionResult);
            $this->assertArrayHasKey('correct_option', $questionResult);
        }
    }

    public function test_it_calculates_zero_and_full_scores(): void
    {
        $zeroResult = app(AttemptScoringService::class)->calculate(
            $this->createAnsweredAttempt(correctAnswers: 0),
        );
        $fullResult = app(AttemptScoringService::class)->calculate(
            $this->createAnsweredAttempt(correctAnswers: 3),
        );

        $this->assertSame(0, $zeroResult['total_correct']);
        $this->assertSame(0.0, $zeroResult['percentage']);
        $this->assertSame(3, $fullResult['total_correct']);
        $this->assertSame(100.0, $fullResult['percentage']);
    }

    private function createAnsweredAttempt(int $correctAnswers): Attempt
    {
        $quiz = Quiz::query()->create([
            'title' => 'Scoring Quiz',
            'description' => 'A quiz for scoring tests.',
        ]);
        $attempt = $quiz->attempts()->create([
            'user_id' => User::factory()->create()->id,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'score' => 0,
            'notification_status' => Attempt::NOTIFICATION_PENDING,
        ]);

        foreach (range(1, 3) as $index) {
            $question = $quiz->questions()->create([
                'text' => "Question {$index}",
                'explanation' => "Explanation {$index}",
            ]);
            $options = $question->options()->createMany([
                [
                    'text' => "Correct {$index}",
                    'description' => 'Correct.',
                    'is_correct' => true,
                ],
                [
                    'text' => "Incorrect {$index}",
                    'description' => 'Incorrect.',
                    'is_correct' => false,
                ],
            ]);
            $selectedOption = $index <= $correctAnswers
                ? $options->firstWhere('is_correct', true)
                : $options->firstWhere('is_correct', false);

            $attempt->answers()->create([
                'question_id' => $question->id,
                'selected_option_id' => $selectedOption->id,
            ]);
        }

        return $attempt;
    }
}
