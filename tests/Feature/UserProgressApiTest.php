<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProgressApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_retakes_remain_in_history_and_statistics_are_aggregated(): void
    {
        $user = User::factory()->create();
        $quiz = $this->createQuiz();

        $firstAttemptId = $this->startAttempt($user, $quiz);
        $secondAttemptId = $this->startAttempt($user, $quiz);

        $this->submitAttempt($firstAttemptId, $quiz, correctAnswers: 2);
        $this->submitAttempt($secondAttemptId, $quiz, correctAnswers: 1);

        $history = $this->getJson("/api/users/{$user->id}/attempts")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertEqualsCanonicalizing(
            [$firstAttemptId, $secondAttemptId],
            collect($history->json('data'))->pluck('id')->all(),
        );
        $this->assertStringNotContainsString('"correct_option"', $history->getContent());
        $this->assertStringNotContainsString('"explanation"', $history->getContent());

        $this->getJson("/api/users/{$user->id}/statistics")
            ->assertOk()
            ->assertJsonPath('data.total_attempts', 2)
            ->assertJsonPath('data.completed_attempts', 2)
            ->assertJsonPath('data.average_percentage_score', 75)
            ->assertJsonPath('data.completed_quizzes', 1);

        $this->assertDatabaseCount('attempts', 2);
    }

    public function test_completed_attempt_detail_returns_the_result_breakdown(): void
    {
        $user = User::factory()->create();
        $quiz = $this->createQuiz();
        $attemptId = $this->startAttempt($user, $quiz);
        $this->submitAttempt($attemptId, $quiz, correctAnswers: 1);

        $this->getJson("/api/attempts/{$attemptId}")
            ->assertOk()
            ->assertJsonPath('data.status', Attempt::STATUS_FINISHED)
            ->assertJsonPath('data.total_correct', 1)
            ->assertJsonPath('data.total_questions', 2)
            ->assertJsonPath('data.score', 50)
            ->assertJsonCount(2, 'data.questions')
            ->assertJsonStructure([
                'data' => [
                    'questions' => [[
                        'selected_option',
                        'is_correct',
                        'correct_option',
                        'explanation',
                    ]],
                ],
            ]);
    }

    public function test_incomplete_attempt_detail_does_not_expose_correct_answers(): void
    {
        $user = User::factory()->create();
        $quiz = $this->createQuiz();
        $attemptId = $this->startAttempt($user, $quiz);

        $response = $this->getJson("/api/attempts/{$attemptId}")
            ->assertConflict()
            ->assertJsonPath('message', 'Results are not available until the attempt is finished.');

        $this->assertStringNotContainsString('"correct_option"', $response->getContent());
        $this->assertStringNotContainsString('"is_correct"', $response->getContent());
        $this->assertStringNotContainsString('"explanation"', $response->getContent());
    }

    public function test_statistics_include_incomplete_attempts_only_in_the_total(): void
    {
        $user = User::factory()->create();
        $quiz = $this->createQuiz();
        $completedAttemptId = $this->startAttempt($user, $quiz);
        $this->submitAttempt($completedAttemptId, $quiz, correctAnswers: 2);
        $this->startAttempt($user, $quiz);

        $this->getJson("/api/users/{$user->id}/statistics")
            ->assertOk()
            ->assertJsonPath('data.total_attempts', 2)
            ->assertJsonPath('data.completed_attempts', 1)
            ->assertJsonPath('data.average_percentage_score', 100)
            ->assertJsonPath('data.completed_quizzes', 1);
    }

    private function startAttempt(User $user, Quiz $quiz): int
    {
        return $this->postJson("/api/quizzes/{$quiz->id}/attemps", [
            'user_id' => $user->id,
        ])->assertCreated()->json('data.id');
    }

    private function submitAttempt(int $attemptId, Quiz $quiz, int $correctAnswers): void
    {
        $answers = [];

        foreach ($quiz->questions()->with('options')->get() as $index => $question) {
            $selectedOption = $index < $correctAnswers
                ? $question->options->firstWhere('is_correct', true)
                : $question->options->firstWhere('is_correct', false);

            $answers[] = [
                'question_id' => $question->id,
                'selected_option_id' => $selectedOption->id,
            ];
        }

        $this->postJson("/api/attemps/{$attemptId}/submit", ['answers' => $answers])
            ->assertOk();
    }

    private function createQuiz(): Quiz
    {
        $quiz = Quiz::query()->create([
            'title' => 'Progress Quiz',
            'description' => 'A quiz for progress testing.',
        ]);

        foreach (range(1, 2) as $number) {
            $question = $quiz->questions()->create([
                'text' => "Question {$number}",
                'explanation' => "Explanation {$number}",
            ]);
            $question->options()->createMany([
                [
                    'text' => "Correct {$number}",
                    'description' => 'Correct.',
                    'is_correct' => true,
                ],
                [
                    'text' => "Incorrect {$number}",
                    'description' => 'Incorrect.',
                    'is_correct' => false,
                ],
            ]);
        }

        return $quiz;
    }
}
