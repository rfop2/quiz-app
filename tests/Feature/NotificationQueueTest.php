<?php

namespace Tests\Feature;

use App\Contracts\AttemptNotificationService;
use App\Models\Attempt;
use App\Models\NotificationDelivery;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class NotificationQueueTest extends TestCase
{
    use DatabaseMigrations;

    public function test_submission_queues_and_processes_a_mock_notification_asynchronously(): void
    {
        Mail::fake();
        [$attempt, $payload] = $this->createAttemptSubmissionPayload();

        $this->postJson("/api/attemps/{$attempt->id}/submit", $payload)
            ->assertOk()
            ->assertJsonPath('data.status', Attempt::STATUS_FINISHED)
            ->assertJsonPath('data.notification_status', Attempt::NOTIFICATION_PENDING);

        $this->assertDatabaseCount('attempt_answers', 2);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertSame(Attempt::NOTIFICATION_PENDING, $attempt->fresh()->notification_status);

        $this->runNextDatabaseQueueJob();

        $attempt->refresh();
        $delivery = NotificationDelivery::query()->whereBelongsTo($attempt)->firstOrFail();

        $this->assertSame(Attempt::NOTIFICATION_SENT, $attempt->notification_status);
        $this->assertNull($attempt->notification_error);
        $this->assertNotNull($attempt->notification_sent_at);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('notification_deliveries', 1);
        $this->assertSame($attempt->user->name, $delivery->payload['user_name']);
        $this->assertSame($attempt->user->email, $delivery->payload['user_email']);
        $this->assertSame($attempt->quiz->title, $delivery->payload['quiz_title']);
        $this->assertSame(1, $delivery->payload['correct_answers']);
        $this->assertSame(2, $delivery->payload['total_questions']);
        $this->assertSame(50, $delivery->payload['percentage_score']);
        $this->assertSame('Good job! Keep improving!', $delivery->payload['performance_message']);
        $this->assertNotEmpty($delivery->payload['completed_at']);
        Mail::assertNothingSent();
    }

    public function test_final_notification_failure_is_recorded_without_reverting_submission(): void
    {
        $this->app->bind(
            AttemptNotificationService::class,
            FailingAttemptNotificationService::class,
        );
        [$attempt, $payload] = $this->createAttemptSubmissionPayload();

        $this->postJson("/api/attemps/{$attempt->id}/submit", $payload)
            ->assertOk()
            ->assertJsonPath('data.status', Attempt::STATUS_FINISHED);

        $this->assertDatabaseCount('attempt_answers', 2);
        $this->assertDatabaseCount('jobs', 1);

        foreach (range(1, 3) as $_attemptNumber) {
            $this->runNextDatabaseQueueJob();
        }

        $attempt->refresh();

        $this->assertSame(Attempt::STATUS_FINISHED, $attempt->status);
        $this->assertSame(Attempt::NOTIFICATION_FAILED, $attempt->notification_status);
        $this->assertSame('Mock delivery failed.', $attempt->notification_error);
        $this->assertDatabaseCount('attempt_answers', 2);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);

        $this->getJson("/api/attempts/{$attempt->id}")
            ->assertOk()
            ->assertJsonPath('data.notification_status', Attempt::NOTIFICATION_FAILED)
            ->assertJsonPath('data.notification_error', 'Mock delivery failed.');
    }

    private function runNextDatabaseQueueJob(): void
    {
        $exitCode = Artisan::call('queue:work', [
            'connection' => 'database',
            '--queue' => 'default',
            '--once' => true,
            '--sleep' => 0,
            '--tries' => 3,
        ]);

        $this->assertSame(0, $exitCode, Artisan::output());
    }

    /**
     * @return array{Attempt, array{answers: list<array{question_id: int, selected_option_id: int}>}}
     */
    private function createAttemptSubmissionPayload(): array
    {
        $user = User::factory()->create([
            'name' => 'Quiz User',
            'email' => 'quiz@example.com',
        ]);
        $quiz = Quiz::query()->create([
            'title' => 'Queue Quiz',
            'description' => 'A quiz for queue testing.',
        ]);
        $answers = [];

        foreach (range(1, 2) as $index) {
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

            $answers[] = [
                'question_id' => $question->id,
                'selected_option_id' => $index === 1
                    ? $options->firstWhere('is_correct', true)->id
                    : $options->firstWhere('is_correct', false)->id,
            ];
        }

        $attempt = $quiz->attempts()->create([
            'user_id' => $user->id,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'score' => 0,
            'notification_status' => Attempt::NOTIFICATION_PENDING,
        ]);

        return [$attempt, ['answers' => $answers]];
    }
}

class FailingAttemptNotificationService implements AttemptNotificationService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function deliver(int $attemptId, array $payload): void
    {
        throw new RuntimeException('Mock delivery failed.');
    }
}
