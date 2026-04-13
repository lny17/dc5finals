<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\ExaminationAttempt;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $totalQuizAttempts = QuizAttempt::count();
        $totalExamAttempts = ExaminationAttempt::count();
        $totalAssessmentAttempts = $totalQuizAttempts + $totalExamAttempts;
        $activeUsers = User::where('is_active', true)->count();
        $averageQuizScore = round(QuizAttempt::avg('percentage') ?? 0, 1);
        $averageExamScore = round(ExaminationAttempt::avg('percentage') ?? 0, 1);
        $averageScore = $totalAssessmentAttempts > 0
            ? round(((QuizAttempt::sum('percentage') ?? 0) + (ExaminationAttempt::sum('percentage') ?? 0)) / $totalAssessmentAttempts, 1)
            : 0;

        $pendingItems = [
            'inactive_quizzes' => Quiz::where('is_active', false)->count(),
            'inactive_examinations' => Examination::where('is_active', false)->count(),
            'users_needing_review' => User::where('is_active', false)->count(),
        ];

        $recentQuizActivity = QuizAttempt::with(['user:id,name', 'quiz:id,title'])
            ->latest('updated_at')
            ->take(5)
            ->get()
            ->map(fn (QuizAttempt $attempt) => [
                'id' => $attempt->id,
                'type' => 'Quiz Attempt',
                'user' => $attempt->user?->name,
                'title' => $attempt->quiz?->title,
                'score' => $attempt->percentage,
                'status' => $attempt->completed_at ? 'Completed' : 'In Progress',
                'timestamp' => optional($attempt->completed_at ?? $attempt->updated_at)->timestamp,
                'completed_at' => optional($attempt->completed_at)->format('Y-m-d H:i'),
            ]);

        $recentExamActivity = ExaminationAttempt::with(['user:id,name', 'examination:id,title'])
            ->latest('updated_at')
            ->take(5)
            ->get()
            ->map(fn (ExaminationAttempt $attempt) => [
                'id' => $attempt->id,
                'type' => 'Examination Attempt',
                'user' => $attempt->user?->name,
                'title' => $attempt->examination?->title,
                'score' => $attempt->percentage,
                'status' => $attempt->completed_at ? 'Completed' : 'In Progress',
                'timestamp' => optional($attempt->completed_at ?? $attempt->updated_at)->timestamp,
                'completed_at' => optional($attempt->completed_at)->format('Y-m-d H:i'),
            ]);

        $recentActivity = $recentQuizActivity
            ->concat($recentExamActivity)
            ->sortByDesc('timestamp')
            ->take(8)
            ->values()
            ->map(function (array $activity) {
                unset($activity['timestamp']);

                return $activity;
            });

        $studentOptions = User::query()
            ->whereHas('quizAttempts')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'label' => "{$user->name} ({$user->email})",
            ]);

        $quizOptions = Quiz::query()
            ->withCount('attempts')
            ->orderBy('title')
            ->get()
            ->map(fn (Quiz $quiz) => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'attempts_count' => $quiz->attempts_count,
                'is_active' => $quiz->is_active,
            ]);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalQuizAttempts' => $totalQuizAttempts,
                'totalExamAttempts' => $totalExamAttempts,
                'totalAssessmentAttempts' => $totalAssessmentAttempts,
                'activeUsers' => $activeUsers,
                'averageScore' => $averageScore,
                'averageQuizScore' => $averageQuizScore,
                'averageExamScore' => $averageExamScore,
                'pendingActionsCount' => array_sum($pendingItems),
            ],
            'pendingItems' => $pendingItems,
            'recentQuizzes' => Quiz::withCount(['attempts', 'questions'])
                ->orderByDesc('created_at')
                ->take(6)
                ->get()
                ->map(fn (Quiz $quiz) => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'duration_minutes' => $quiz->duration_minutes,
                    'total_questions' => $quiz->total_questions,
                    'passing_score' => $quiz->passing_score,
                    'is_active' => $quiz->is_active,
                    'attempts_count' => $quiz->attempts_count,
                    'questions_count' => $quiz->questions_count,
                    'created_at' => optional($quiz->created_at)?->toIso8601String(),
                ]),
            'recentExaminations' => Examination::withCount(['attempts', 'questions'])
                ->orderByDesc('created_at')
                ->take(6)
                ->get()
                ->map(fn (Examination $examination) => [
                    'id' => $examination->id,
                    'title' => $examination->title,
                    'description' => $examination->description,
                    'duration_minutes' => $examination->duration_minutes,
                    'total_questions' => $examination->total_questions,
                    'passing_score' => $examination->passing_score,
                    'is_active' => $examination->is_active,
                    'attempts_count' => $examination->attempts_count,
                    'questions_count' => $examination->questions_count,
                    'created_at' => optional($examination->created_at)?->toIso8601String(),
                ]),
            'reopenableQuizzes' => Quiz::withCount(['attempts', 'questions'])
                ->orderByDesc('updated_at')
                ->take(6)
                ->get(),
            'reopenableExaminations' => Examination::withCount(['attempts', 'questions'])
                ->orderByDesc('updated_at')
                ->take(6)
                ->get(),
            'recentActivity' => $recentActivity,
            'studentOptions' => $studentOptions,
            'quizOptions' => $quizOptions,
            'settings' => [
                'allowQuizReopen' => $this->settingIsEnabled('allow_quiz_reopen'),
                'allowExamReopen' => $this->settingIsEnabled('allow_exam_reopen'),
            ],
        ]);
    }

    private function settingIsEnabled(string $key): bool
    {
        return filter_var(SystemSetting::getValue($key, '1'), FILTER_VALIDATE_BOOLEAN);
    }
}
