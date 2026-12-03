<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreQuizRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*' => ['required', 'array:text,explanation,options'],
            'questions.*.text' => ['required', 'string'],
            'questions.*.explanation' => ['nullable', 'string'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.options.*' => ['required', 'array:text,description,is_correct'],
            'questions.*.options.*.text' => ['required', 'string'],
            'questions.*.options.*.description' => ['nullable', 'string'],
            'questions.*.options.*.is_correct' => ['required', 'boolean'],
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
                $questions = $this->input('questions', []);

                if (! is_array($questions)) {
                    return;
                }

                foreach ($questions as $questionIndex => $question) {
                    if (! is_array($question) || ! is_array($question['options'] ?? null)) {
                        continue;
                    }

                    $correctOptionCount = 0;

                    foreach ($question['options'] as $option) {
                        if (
                            is_array($option)
                            && in_array($option['is_correct'] ?? null, [true, 1, '1'], true)
                        ) {
                            $correctOptionCount++;
                        }
                    }

                    if ($correctOptionCount !== 1) {
                        $validator->errors()->add(
                            "questions.{$questionIndex}.options",
                            'Each question must have exactly one correct option.',
                        );
                    }
                }
            },
        ];
    }
}
