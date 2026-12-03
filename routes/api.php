<?php

use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::apiResource('quizzes', QuizController::class)->only(['index', 'show', 'store']);
