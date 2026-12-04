<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::apiResource('quizzes', QuizController::class)->only(['index', 'show', 'store']);
Route::post('quizzes/{quiz}/attemps', [AttemptController::class, 'store'])
    ->name('quizzes.attemps.store');
Route::post('attemps/{attempt}/submit', [AttemptController::class, 'submit'])
    ->name('attemps.submit');
