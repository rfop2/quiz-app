<?php

namespace Database\Seeders;

use App\Services\QuizService;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function __construct(private readonly QuizService $quizService) {}

    public function run(): void
    {
        foreach ($this->quizzes() as $quiz) {
            $this->quizService->createQuiz($quiz);
        }
    }

    /**
     * @return list<array{
     *     title: string,
     *     description: string,
     *     questions: list<array{
     *         text: string,
     *         explanation: string,
     *         options: list<array{text: string, description: string, is_correct: bool}>
     *     }>
     * }>
     */
    private function quizzes(): array
    {
        return [
            [
                'title' => 'Laravel Fundamentals',
                'description' => 'Test your knowledge of Laravel routing, containers, middleware, configuration, and Artisan.',
                'questions' => [
                    [
                        'text' => 'Which file commonly defines browser-facing routes in a Laravel application?',
                        'explanation' => 'The routes/web.php file receives the web middleware group by default.',
                        'options' => [
                            ['text' => 'routes/web.php', 'description' => 'The conventional web routes file.', 'is_correct' => true],
                            ['text' => 'config/app.php', 'description' => 'Application configuration.', 'is_correct' => false],
                            ['text' => 'bootstrap/providers.php', 'description' => 'Application service providers.', 'is_correct' => false],
                            ['text' => 'artisan', 'description' => 'The command-line entry point.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'What is the primary role of Laravel’s service container?',
                        'explanation' => 'The service container resolves classes and manages their dependencies.',
                        'options' => [
                            ['text' => 'Resolve dependencies', 'description' => 'Build and inject application services.', 'is_correct' => true],
                            ['text' => 'Compile CSS', 'description' => 'Handled by frontend build tools.', 'is_correct' => false],
                            ['text' => 'Store sessions only', 'description' => 'Sessions use configured drivers.', 'is_correct' => false],
                            ['text' => 'Create database indexes', 'description' => 'Indexes are defined in migrations.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'Which Artisan command lists registered routes?',
                        'explanation' => 'php artisan route:list displays the route table.',
                        'options' => [
                            ['text' => 'php artisan route:list', 'description' => 'Lists route methods, URIs, names, and actions.', 'is_correct' => true],
                            ['text' => 'php artisan config:show', 'description' => 'Displays configuration values.', 'is_correct' => false],
                            ['text' => 'php artisan migrate', 'description' => 'Runs database migrations.', 'is_correct' => false],
                            ['text' => 'php artisan serve:list', 'description' => 'This command does not list routes.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'What does middleware commonly do?',
                        'explanation' => 'Middleware inspects or transforms requests and responses around the application.',
                        'options' => [
                            ['text' => 'Filter HTTP requests', 'description' => 'Middleware can authorize, throttle, or transform requests.', 'is_correct' => true],
                            ['text' => 'Define database columns', 'description' => 'Migrations define columns.', 'is_correct' => false],
                            ['text' => 'Render Vite assets', 'description' => 'Vite handles frontend assets.', 'is_correct' => false],
                            ['text' => 'Generate model IDs', 'description' => 'The database commonly generates IDs.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'Where should environment-specific secrets normally be stored locally?',
                        'explanation' => 'The .env file stores local environment values and should not be committed.',
                        'options' => [
                            ['text' => '.env', 'description' => 'Local environment configuration.', 'is_correct' => true],
                            ['text' => 'README.md', 'description' => 'Project documentation.', 'is_correct' => false],
                            ['text' => 'routes/web.php', 'description' => 'Route definitions.', 'is_correct' => false],
                            ['text' => 'composer.lock', 'description' => 'Locked PHP dependency versions.', 'is_correct' => false],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Eloquent and Laravel APIs',
                'description' => 'Review Eloquent relationships, migrations, validation, resources, and transactions.',
                'questions' => [
                    [
                        'text' => 'Which Eloquent relationship represents one quiz containing many questions?',
                        'explanation' => 'A Quiz model uses hasMany to expose its Question models.',
                        'options' => [
                            ['text' => 'hasMany', 'description' => 'One parent owns multiple children.', 'is_correct' => true],
                            ['text' => 'belongsTo', 'description' => 'The inverse child-to-parent relationship.', 'is_correct' => false],
                            ['text' => 'hasOne', 'description' => 'A single related model.', 'is_correct' => false],
                            ['text' => 'morphTo', 'description' => 'A polymorphic inverse relationship.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'What is a Form Request designed to encapsulate?',
                        'explanation' => 'Form Requests centralize request authorization and validation rules.',
                        'options' => [
                            ['text' => 'Authorization and validation', 'description' => 'Validates incoming request data.', 'is_correct' => true],
                            ['text' => 'Database backups', 'description' => 'Handled by database tooling.', 'is_correct' => false],
                            ['text' => 'Queue workers', 'description' => 'Workers process queued jobs.', 'is_correct' => false],
                            ['text' => 'Asset compilation', 'description' => 'Handled by Vite or another bundler.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'Why use an API Resource?',
                        'explanation' => 'API Resources provide an explicit serialization boundary for models.',
                        'options' => [
                            ['text' => 'Control JSON serialization', 'description' => 'Selects and transforms public response fields.', 'is_correct' => true],
                            ['text' => 'Run migrations', 'description' => 'Artisan migration commands run migrations.', 'is_correct' => false],
                            ['text' => 'Hash passwords', 'description' => 'Hashing is a separate concern.', 'is_correct' => false],
                            ['text' => 'Schedule commands', 'description' => 'The scheduler handles recurring commands.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'What happens when an exception is thrown inside DB::transaction?',
                        'explanation' => 'Laravel rolls back the transaction and rethrows the exception.',
                        'options' => [
                            ['text' => 'The transaction is rolled back', 'description' => 'Partial writes are not committed.', 'is_correct' => true],
                            ['text' => 'All writes are committed', 'description' => 'Exceptions prevent a successful commit.', 'is_correct' => false],
                            ['text' => 'The database is deleted', 'description' => 'The database remains intact.', 'is_correct' => false],
                            ['text' => 'Validation is disabled', 'description' => 'Transactions do not disable validation.', 'is_correct' => false],
                        ],
                    ],
                    [
                        'text' => 'What does constrained() do after foreignId() in a migration?',
                        'explanation' => 'It creates a foreign key constraint using Laravel naming conventions.',
                        'options' => [
                            ['text' => 'Adds a foreign key constraint', 'description' => 'Connects the column to the related table.', 'is_correct' => true],
                            ['text' => 'Encrypts the column', 'description' => 'Encryption is not implied.', 'is_correct' => false],
                            ['text' => 'Makes the column nullable', 'description' => 'nullable() controls nullability.', 'is_correct' => false],
                            ['text' => 'Creates a controller', 'description' => 'Controllers are separate classes.', 'is_correct' => false],
                        ],
                    ],
                ],
            ],
        ];
    }
}
