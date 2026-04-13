<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\QuizApiController;

// Quiz routes - make these public or use auth
Route::get('/quizzes/active', [QuizApiController::class, 'getActiveQuizzes']);
Route::get('/quizzes/{id}/stats', [QuizApiController::class, 'getQuizStats']);

// User routes - use auth instead of auth:sanctum
Route::middleware('auth')->group(function () {
    Route::get('/user/attempts', [QuizApiController::class, 'getUserAttempts']);
    Route::get('/user/certificates', [QuizApiController::class, 'getUserCertificates']);
    Route::get('/user/stats', [QuizApiController::class, 'getUserStats']);

});
