<?php

namespace App\Http\Requests;

use App\Models\Attempt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['required', 'array:question_id,selected_option_id'],
            'answers.*.question_id' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'answers.*.selected_option_id' => ['required', 'integer', 'exists:options,id'],
        ];
    }

    /**
     * Get the validation callables that run after the initial validation.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $attempt = $this->route('attempt');

                if (! $attempt instanceof Attempt) {
                    return;
                }

                $questions = $attempt->quiz->questions()->with('options')->get()->keyBy('id');
                $answers = $this->input('answers', []);
                $submittedQuestionIds = collect($answers)->pluck('question_id')->map(
                    fn (mixed $questionId): int => (int) $questionId,
                );

                if (
                    $submittedQuestionIds->count() !== $questions->count()
                    || $submittedQuestionIds->diff($questions->keys())->isNotEmpty()
                    || $questions->keys()->diff($submittedQuestionIds)->isNotEmpty()
                ) {
                    $validator->errors()->add(
                        'answers',
                        'An answer must be submitted for every question in this quiz.',
                    );
                }

                foreach ($answers as $answerIndex => $answer) {
                    $question = $questions->get((int) $answer['question_id']);

                    if ($question === null) {
                        $validator->errors()->add(
                            "answers.{$answerIndex}.question_id",
                            'The selected question does not belong to this attempt’s quiz.',
                        );

                        continue;
                    }

                    if (! $question->options->contains('id', (int) $answer['selected_option_id'])) {
                        $validator->errors()->add(
                            "answers.{$answerIndex}.selected_option_id",
                            'The selected option does not belong to this question.',
                        );
                    }
                }
            },
        ];
    }
}
