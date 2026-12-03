<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuizRequest;
use App\Http\Resources\QuizResource;
use App\Models\Quiz;
use App\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class QuizController extends Controller
{
    public function __construct(private readonly QuizService $quizService) {}

    public function index(): AnonymousResourceCollection
    {
        return QuizResource::collection($this->quizService->getAllQuizzes());
    }

    public function show(Quiz $quiz): QuizResource
    {
        return new QuizResource($this->quizService->getQuiz($quiz));
    }

    public function store(StoreQuizRequest $request): JsonResponse
    {
        $quiz = $this->quizService->createQuiz($request->validated());

        return (new QuizResource($quiz))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
