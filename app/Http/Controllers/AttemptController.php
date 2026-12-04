<?php

namespace App\Http\Controllers;

use App\Http\Requests\StartAttemptRequest;
use App\Http\Requests\SubmitAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\AttemptResultResource;
use App\Models\Attempt;
use App\Models\Quiz;
use App\Services\AttemptService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AttemptController extends Controller
{
    public function __construct(private readonly AttemptService $attemptService) {}

    public function store(StartAttemptRequest $request, Quiz $quiz): JsonResponse
    {
        $attempt = $this->attemptService->startAttempt(
            $quiz,
            $request->integer('user_id'),
        );

        return (new AttemptResource($attempt))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function submit(SubmitAttemptRequest $request, Attempt $attempt): AttemptResultResource
    {
        return new AttemptResultResource(
            $this->attemptService->submitAttempt($attempt, $request->validated('answers')),
        );
    }

    public function show(Attempt $attempt): AttemptResultResource
    {
        return new AttemptResultResource(
            $this->attemptService->getCompletedAttemptResult($attempt),
        );
    }
}
