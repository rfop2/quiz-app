<?php

namespace App\Contracts;

interface AttemptNotificationService
{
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
    public function deliver(int $attemptId, array $payload): void;
}
