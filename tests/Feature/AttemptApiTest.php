<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Quiz;
use App\Models\User;
use App\Services\AttemptScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttemptApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_start_an_attempt(): void
    {
        $user = User::factory()->create();
        $quiz = $this->createQuiz();

        $this->postJson("/api/quizzes/{$quiz->id}/attemps", ['user_id' => $user->id])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.quiz_id', $quiz->id)
            ->assertJsonPath('data.status', Attempt::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.score', 0);

        $this->assertDatabaseHas('attempts', [
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => Attempt::STATUS_IN_PROGRESS,
        ]);
    }

    public function test_start_requires_an_existing_user(): void
    {
        $quiz = $this->createQuiz();

        $this->postJson("/api/quizzes/{$quiz->id}/attemps", ['user_id' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_submission_scores_and_persists_answers(): void
    {
        [$attempt, $answers] = $this->createAttemptAndAnswers(correctAnswers: 2);

        $response = $this->postJson("/api/attemps/{$attempt->id}/submit", [
            'answers' => $answers,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.status', Attempt::STATUS_FINISHED)
            ->assertJsonPath('data.total_correct', 2)
            ->assertJsonPath('data.total_questions', 3)
            ->assertJsonPath('data.score', 66.67)
            ->assertJsonPath('data.message', 'Good job! Keep improving!')
            ->assertJsonCount(3, 'data.questions')
            ->assertJsonStructure([
                'data' => [
                    'questions' => [[
                        'question_id',
                        'question',
                        'selected_option',
                        'is_correct',
                        'correct_option',
                        'explanation',
                    ]],
                ],
            ]);

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'status' => Attempt::STATUS_FINISHED,
            'score' => 66.67,
        ]);
        $this->assertDatabaseCount('attempt_answers', 3);

        foreach ($answers as $answer) {
            $this->assertDatabaseHas('attempt_answers', [
                'attempt_id' => $attempt->id,
                'question_id' => $answer['question_id'],
                'selected_option_id' => $answer['selected_option_id'],
            ]);
        }
    }

    public function test_duplicate_submission_is_idempotent(): void
    {
        [$attempt, $answers] = $this->createAttemptAndAnswers(correctAnswers: 3);
        $payload = ['answers' => $answers];

        $firstResponse = $this->postJson("/api/attemps/{$attempt->id}/submit", $payload)
            ->assertOk();
        $secondResponse = $this->postJson("/api/attemps/{$attempt->id}/submit", $payload)
            ->assertOk();

        $this->assertSame($firstResponse->json('data'), $secondResponse->json('data'));
        $this->assertDatabaseCount('attempt_answers', 3);
    }

    public function test_submission_requires_every_question_once(): void
    {
        [$attempt, $answers] = $this->createAttemptAndAnswers(correctAnswers: 2);
        array_pop($answers);

        $this->postJson("/api/attemps/{$attempt->id}/submit", ['answers' => $answers])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers']);

        $this->assertDatabaseCount('attempt_answers', 0);
        $this->assertSame(Attempt::STATUS_IN_PROGRESS, $attempt->fresh()->status);
    }

    public function test_submission_rejects_an_option_from_another_question(): void
    {
        [$attempt, $answers] = $this->createAttemptAndAnswers(correctAnswers: 2);
        $answers[0]['selected_option_id'] = $answers[1]['selected_option_id'];

        $this->postJson("/api/attemps/{$attempt->id}/submit", ['answers' => $answers])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.0.selected_option_id']);

        $this->assertDatabaseCount('attempt_answers', 0);
    }

    public function test_performance_messages_use_the_required_boundaries(): void
    {
        $service = app(AttemptScoringService::class);

        $this->assertSame('Nice work!', $service->performanceMessage(80));
        $this->assertSame('Good job! Keep improving!', $service->performanceMessage(79.99));
        $this->assertSame('Good job! Keep improving!', $service->performanceMessage(50));
        $this->assertSame('Keep studying and try again!', $service->performanceMessage(49.99));
    }

    /**
     * @return array{Attempt, list<array{question_id: int, selected_option_id: int}>}
     */
    private function createAttemptAndAnswers(int $correctAnswers): array
    {
        $quiz = $this->createQuiz();
        $attempt = $quiz->attempts()->create([
            'user_id' => User::factory()->create()->id,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'score' => 0,
            'notification_status' => Attempt::NOTIFICATION_PENDING,
        ]);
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

        return [$attempt, $answers];
    }

    private function createQuiz(): Quiz
    {
        $quiz = Quiz::query()->create([
            'title' => 'Laravel Attempts',
            'description' => 'A quiz for testing attempts.',
        ]);

        foreach (range(1, 3) as $number) {
            $question = $quiz->questions()->create([
                'text' => "Question {$number}",
                'explanation' => "Explanation {$number}",
            ]);
            $question->options()->createMany([
                [
                    'text' => "Correct {$number}",
                    'description' => 'The correct option.',
                    'is_correct' => true,
                ],
                [
                    'text' => "Incorrect {$number}",
                    'description' => 'The incorrect option.',
                    'is_correct' => false,
                ],
            ]);
        }

        return $quiz;
    }
}
