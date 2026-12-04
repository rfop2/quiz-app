<?php

namespace App\Jobs;

use App\Contracts\AttemptNotificationService;
use App\Models\Attempt;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendAttemptResultNotification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  array{
     *     user_name: string,
     *     user_email: string,
     *     quiz_title: string,
     *     correct_answers: int,
     *     total_questions: int,
     *     percentage_score: float,
     *     performance_message: string,
     *     completed_at: string
     * }  $payload
     */
    public function __construct(
        public readonly int $attemptId,
        public readonly array $payload,
    ) {
        $this->onConnection('database');
    }

    public function handle(AttemptNotificationService $notificationService): void
    {
        DB::transaction(function () use ($notificationService): void {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($this->attemptId);

            if ($attempt->notification_status === Attempt::NOTIFICATION_SENT) {
                return;
            }

            $notificationService->deliver($attempt->id, $this->payload);

            $attempt->update([
                'notification_status' => Attempt::NOTIFICATION_SENT,
                'notification_error' => null,
                'notification_sent_at' => now(),
            ]);
        });
    }

    public function backoff(): int
    {
        return 0;
    }

    public function failed(?Throwable $exception): void
    {
        Attempt::query()
            ->whereKey($this->attemptId)
            ->where('notification_status', '!=', Attempt::NOTIFICATION_SENT)
            ->update([
                'notification_status' => Attempt::NOTIFICATION_FAILED,
                'notification_error' => $exception?->getMessage() ?? 'Unknown notification failure.',
            ]);
    }
}
