<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\UserProgressController;
use Illuminate\Support\Facades\Route;

Route::apiResource('quizzes', QuizController::class)->only(['index', 'show', 'store']);
Route::post('quizzes/{quiz}/attemps', [AttemptController::class, 'store'])
    ->name('quizzes.attemps.store');
Route::post('attemps/{attempt}/submit', [AttemptController::class, 'submit'])
    ->name('attemps.submit');
Route::get('attempts/{attempt}', [AttemptController::class, 'show'])
    ->name('attempts.show');
Route::get('users/{user}/attempts', [UserProgressController::class, 'index'])
    ->name('users.attempts.index');
Route::get('users/{user}/statistics', [UserProgressController::class, 'statistics'])
    ->name('users.statistics.show');
