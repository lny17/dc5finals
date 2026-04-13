<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExaminationAttempt;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminAnalyticsController extends Controller
{
    public function index(): Response
    {
        $recentExamAttempts = ExaminationAttempt::with(['user:id,name', 'examination:id,title'])
            ->latest('completed_at')
            ->take(20)
            ->get();

        $leaderboard = User::query()
            ->where('is_active', true)
            ->withAvg('quizAttempts as quiz_average_percentage', 'percentage')
            ->withCount('quizAttempts')
            ->orderByDesc('quiz_average_percentage')
            ->take(10)
            ->get(['id', 'name', 'email']);

        return Inertia::render('Admin/Analytics', [
            'leaderboard' => $leaderboard,
            'metrics' => [
                'quizAverageScore' => round(QuizAttempt::avg('percentage') ?? 0, 1),
                'examAverageScore' => round(ExaminationAttempt::avg('percentage') ?? 0, 1),
                'quizCompletionRate' => round(QuizAttempt::whereNotNull('completed_at')->count() / max(QuizAttempt::count(), 1) * 100, 1),
                'examCompletionRate' => round(ExaminationAttempt::whereNotNull('completed_at')->count() / max(ExaminationAttempt::count(), 1) * 100, 1),
            ],
            'recentQuizAttempts' => QuizAttempt::with(['user:id,name', 'quiz:id,title'])
                ->latest('completed_at')
                ->take(12)
                ->get(),
            'recentExamAttempts' => $recentExamAttempts,
            'examAttemptHistory' => $this->buildExamAttemptHistory(),
        ]);
    }

    private function buildExamAttemptHistory(): Collection
    {
        return ExaminationAttempt::with(['user:id,name,email', 'examination:id,title'])
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->get()
            ->groupBy(fn (ExaminationAttempt $attempt) => $attempt->user_id.'-'.$attempt->examination_id)
            ->map(function (Collection $attempts) {
                $latestAttempt = $attempts->first();

                return [
                    'user_id' => $latestAttempt?->user_id,
                    'examination_id' => $latestAttempt?->examination_id,
                    'student_name' => $latestAttempt?->user?->name ?? 'Unknown user',
                    'student_email' => $latestAttempt?->user?->email ?? '',
                    'exam_title' => $latestAttempt?->examination?->title ?? 'Untitled examination',
                    'attempt_count' => $attempts->count(),
                    'attempts' => $attempts->map(fn (ExaminationAttempt $attempt) => [
                        'id' => $attempt->id,
                        'score' => $attempt->score,
                        'percentage' => $attempt->percentage,
                        'is_passed' => $attempt->is_passed,
                        'completed_at' => optional($attempt->completed_at)?->toIso8601String(),
                    ])->values(),
                ];
            })
            ->sortByDesc(fn (array $history) => data_get($history, 'attempts.0.completed_at'))
            ->values();
    }

    public function export(): StreamedResponse
    {
        $rows = QuizAttempt::with(['user:id,name,email', 'quiz:id,title'])
            ->latest('completed_at')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Attempt ID', 'User', 'Email', 'Quiz', 'Score', 'Percentage', 'Passed', 'Completed At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->user?->name,
                    $row->user?->email,
                    $row->quiz?->title,
                    $row->score,
                    $row->percentage,
                    $row->is_passed ? 'Yes' : 'No',
                    optional($row->completed_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'quiz-analytics-export.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
