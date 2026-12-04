<?php

namespace App\Providers;

use App\Contracts\AttemptNotificationService;
use App\Services\MockAttemptNotificationService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            AttemptNotificationService::class,
            MockAttemptNotificationService::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
