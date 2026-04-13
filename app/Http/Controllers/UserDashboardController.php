<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserDashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $recentAttempts = $user->quizAttempts()
            ->with('quiz')
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->take(5)
            ->get()
            ->map(fn ($attempt) => [
                'id' => $attempt->id,
                'quiz_title' => $attempt->quiz?->title,
                'score' => $attempt->score,
                'percentage' => $attempt->percentage,
                'is_passed' => $attempt->is_passed,
                'completed_at' => $attempt->completed_at?->format('Y-m-d H:i'),
                'created_at' => $attempt->created_at?->format('Y-m-d H:i'),
                'duration' => $attempt->started_at && $attempt->completed_at
                    ? $attempt->started_at->diffForHumans($attempt->completed_at, true)
                    : null,
                'passing_score' => $attempt->quiz?->passing_score ?? 70,
            ])
            ->values();

        $activeQuizzes = Quiz::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->withCount('questions')
            ->latest()
            ->get();

        $averageScore = (float) $user->quizAttempts()->avg('percentage');
        $totalAttempts = $user->quizAttempts()->count();
        $passedAttempts = $user->quizAttempts()->where('is_passed', true)->count();
        $globalAverage = (float) QuizAttempt::avg('percentage');
        $globalRank = $totalAttempts === 0
            ? null
            : ($averageScore > ($globalAverage ?: 0) ? 'Top 20%' : 'Average');

        return Inertia::render('Dashboard', [
            'recentAttempts' => $recentAttempts,
            'recommendedQuizzes' => $activeQuizzes->take(3)->map(fn ($quiz) => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'total_questions' => $quiz->total_questions,
                'questions_count' => $quiz->questions_count,
            ])->values(),
            'stats' => [
                'total_quizzes' => $activeQuizzes->count(),
                'average_score' => (int) round($averageScore),
                'passing_rate' => $passedAttempts,
                'global_rank' => $globalRank,
                'total_points' => 0,
                'streak_days' => $recentAttempts->isNotEmpty() ? 1 : 0,
                'total_attempts' => $totalAttempts,
            ],
        ]);
    }
}
