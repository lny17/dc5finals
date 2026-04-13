<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExaminationController;
use App\Http\Controllers\Admin\AdminQuestionBankController;
use App\Http\Controllers\Admin\AdminQuizController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminUserController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

Route::get('/dashboard', UserDashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Quiz routes - MAKE SURE THIS IS CORRECT
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
    Route::get('/quizzes/{id}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::post('/quizzes/{id}/start', [QuizController::class, 'start'])->name('quiz.start');
    Route::get('/quiz/attempt/{id}', [QuizController::class, 'attempt'])->name('quiz.attempt');
    Route::post('/quiz/attempt/{id}/submit', [QuizController::class, 'submit'])->name('quiz.submit');
    Route::post('/quiz/attempt/{id}/auto-save', [QuizController::class, 'autoSave'])->name('quiz.auto-save');
    Route::get('/quiz/results/{id}', [QuizController::class, 'results'])->name('quiz.results');
    Route::get('/analytics', [QuizController::class, 'analytics'])->name('analytics');

    // Quiz management
    Route::get('/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');

    Route::get('/certificate/download/{id}', [QuizController::class, 'downloadCertificate'])->name('certificate.download');
    Route::post('/quiz/attempt/{id}/rating', [QuizController::class, 'addRating'])->name('quiz.rating');
});

// Examination Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/examinations', [ExaminationController::class, 'index'])->name('examinations.index');
    Route::get('/examinations/{id}', [ExaminationController::class, 'show'])->name('examinations.show');
    Route::post('/examinations/{id}/start', [ExaminationController::class, 'start'])->name('examination.start');
    Route::get('/examination/attempt/{id}', [ExaminationController::class, 'attempt'])->name('examination.attempt');
    Route::post('/examination/attempt/{id}/submit', [ExaminationController::class, 'submit'])->name('examination.submit');
    Route::post('/examination/attempt/{id}/auto-save', [ExaminationController::class, 'autoSave'])->name('examination.auto-save');
    Route::post('/examination/attempt/{id}/proctoring-log', [ExaminationController::class, 'saveProctoringLog'])->name('examination.proctoring-log');
    Route::get('/examination/results/{id}', [ExaminationController::class, 'results'])->name('examination.results');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/quizzes', [AdminQuizController::class, 'index'])->name('quizzes.index');
        Route::post('/quizzes', [AdminQuizController::class, 'store'])->name('quizzes.store');
        Route::put('/quizzes/{quiz}', [AdminQuizController::class, 'update'])->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', [AdminQuizController::class, 'destroy'])->name('quizzes.destroy');
        Route::post('/quizzes/{quiz}/reopen', [AdminQuizController::class, 'reopen'])->name('quizzes.reopen');
        Route::post('/quizzes/{quiz}/reset-attempts', [AdminQuizController::class, 'resetAttempts'])->name('quizzes.reset-attempts');

        Route::get('/examinations', [AdminExaminationController::class, 'index'])->name('examinations.index');
        Route::post('/examinations', [AdminExaminationController::class, 'store'])->name('examinations.store');
        Route::put('/examinations/{examination}', [AdminExaminationController::class, 'update'])->name('examinations.update');
        Route::delete('/examinations/{examination}', [AdminExaminationController::class, 'destroy'])->name('examinations.destroy');
        Route::post('/examinations/{examination}/reopen', [AdminExaminationController::class, 'reopen'])->name('examinations.reopen');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [AdminAnalyticsController::class, 'export'])->name('analytics.export');

        Route::get('/question-bank', [AdminQuestionBankController::class, 'index'])->name('question-bank.index');
        Route::post('/question-bank', [AdminQuestionBankController::class, 'store'])->name('question-bank.store');
        Route::put('/question-bank/{question}', [AdminQuestionBankController::class, 'update'])->name('question-bank.update');
        Route::delete('/question-bank/{question}', [AdminQuestionBankController::class, 'destroy'])->name('question-bank.destroy');
        Route::post('/question-bank/import', [AdminQuestionBankController::class, 'import'])->name('question-bank.import');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });

require __DIR__.'/auth.php';
