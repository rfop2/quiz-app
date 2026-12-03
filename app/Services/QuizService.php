<?php

namespace App\Services;

use App\Models\Quiz;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class QuizService
{
    /**
     * @return Collection<int, Quiz>
     */
    public function getAllQuizzes(): Collection
    {
        return Quiz::query()->orderBy('id')->get();
    }

    public function getQuiz(Quiz $quiz): Quiz
    {
        return $quiz->loadMissing('questions.options');
    }

    /**
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     questions: list<array{
     *         text: string,
     *         explanation?: string|null,
     *         options: list<array{
     *             text: string,
     *             description?: string|null,
     *             is_correct: bool
     *         }>
     *     }>
     * }  $attributes
     */
    public function createQuiz(array $attributes): Quiz
    {
        return DB::transaction(function () use ($attributes): Quiz {
            $questions = $attributes['questions'];
            unset($attributes['questions']);

            $quiz = Quiz::query()->create($attributes);

            foreach ($questions as $questionAttributes) {
                $options = $questionAttributes['options'];
                unset($questionAttributes['options']);

                $question = $quiz->questions()->create($questionAttributes);
                $question->options()->createMany($options);
            }

            return $quiz->load('questions.options');
        });
    }
}
