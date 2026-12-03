<?php

namespace Tests\Feature;

use App\Models\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_quizzes_without_answers_or_explanations(): void
    {
        $this->createQuiz();

        $response = $this->getJson('/api/quizzes');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Laravel Basics')
            ->assertJsonMissingPath('data.0.questions');

        $this->assertSensitiveAnswerDataIsMissing($response->getContent());
    }

    public function test_show_returns_questions_and_options_without_answers_or_explanations(): void
    {
        $quiz = $this->createQuiz();

        $response = $this->getJson("/api/quizzes/{$quiz->id}");

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.questions')
            ->assertJsonCount(2, 'data.questions.0.options')
            ->assertJsonPath('data.questions.0.text', 'What is Laravel?')
            ->assertJsonMissingPath('data.questions.0.explanation')
            ->assertJsonMissingPath('data.questions.0.options.0.is_correct');

        $this->assertSensitiveAnswerDataIsMissing($response->getContent());
    }

    public function test_store_creates_a_quiz_with_questions_and_options(): void
    {
        $response = $this->postJson('/api/quizzes', $this->validPayload());

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Laravel Basics')
            ->assertJsonCount(1, 'data.questions')
            ->assertJsonCount(2, 'data.questions.0.options');

        $this->assertDatabaseCount('quizzes', 1);
        $this->assertDatabaseCount('questions', 1);
        $this->assertDatabaseCount('options', 2);
        $this->assertDatabaseHas('options', [
            'text' => 'A PHP framework',
            'is_correct' => true,
        ]);
        $this->assertSensitiveAnswerDataIsMissing($response->getContent());
    }

    public function test_store_requires_at_least_two_options(): void
    {
        $payload = $this->validPayload();
        $payload['questions'][0]['options'] = [$payload['questions'][0]['options'][0]];

        $this->postJson('/api/quizzes', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['questions.0.options']);
    }

    public function test_store_requires_exactly_one_correct_option(): void
    {
        $payload = $this->validPayload();
        $payload['questions'][0]['options'][1]['is_correct'] = true;

        $this->postJson('/api/quizzes', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['questions.0.options']);

        $payload['questions'][0]['options'][0]['is_correct'] = false;
        $payload['questions'][0]['options'][1]['is_correct'] = false;

        $this->postJson('/api/quizzes', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['questions.0.options']);
    }

    private function createQuiz(): Quiz
    {
        $quiz = Quiz::query()->create([
            'title' => 'Laravel Basics',
            'description' => 'A Laravel quiz.',
        ]);
        $question = $quiz->questions()->create([
            'text' => 'What is Laravel?',
            'explanation' => 'Laravel is a PHP web application framework.',
        ]);
        $question->options()->createMany($this->validPayload()['questions'][0]['options']);

        return $quiz;
    }

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     questions: list<array{
     *         text: string,
     *         explanation: string,
     *         options: list<array{text: string, description: string, is_correct: bool}>
     *     }>
     * }
     */
    private function validPayload(): array
    {
        return [
            'title' => 'Laravel Basics',
            'description' => 'A Laravel quiz.',
            'questions' => [
                [
                    'text' => 'What is Laravel?',
                    'explanation' => 'Laravel is a PHP web application framework.',
                    'options' => [
                        [
                            'text' => 'A PHP framework',
                            'description' => 'A web application framework.',
                            'is_correct' => true,
                        ],
                        [
                            'text' => 'A database',
                            'description' => 'A data storage system.',
                            'is_correct' => false,
                        ],
                    ],
                ],
            ],
        ];
    }

    private function assertSensitiveAnswerDataIsMissing(string $json): void
    {
        $this->assertStringNotContainsString('"is_correct"', $json);
        $this->assertStringNotContainsString('"explanation"', $json);
    }
}
