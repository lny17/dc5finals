<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuizApiController extends Controller
{
    public function getActiveQuizzes()
    {
        $quizzes = Quiz::where('is_active', true)
            ->where('end_date', '>=', now())
            ->withCount('questions')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $quizzes
        ]);
    }

    public function getQuizStats($id)
    {
        $quiz = Quiz::withCount(['attempts as total_attempts', 'attempts as passed_attempts' => function ($query) {
            $query->where('is_passed', true);
        }])->findOrFail($id);

        $averageScore = $quiz->attempts()->avg('percentage') ?? 0;

        return response()->json([
            'success' => true,
            'data' => [
                'quiz' => $quiz,
                'average_score' => round($averageScore, 1),
                'completion_rate' => $quiz->total_questions ? ($quiz->total_attempts / $quiz->total_questions) * 100 : 0
            ]
        ]);
    }

    public function getUserAttempts()
    {
        $attempts = QuizAttempt::where('user_id', Auth::id())
            ->with(['quiz', 'user'])
            ->orderBy('completed_at', 'desc')
            ->take(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $attempts->map(function ($attempt) {
                return [
                    'id' => $attempt->id,
                    'quiz_title' => $attempt->quiz->title,
                    'score' => $attempt->score,
                    'percentage' => $attempt->percentage,
                    'is_passed' => $attempt->is_passed,
                    'completed_at' => $attempt->completed_at?->format('Y-m-d H:i'),
                    'passing_score' => $attempt->quiz->passing_score
                ];
            })
        ]);
    }

    public function getUserCertificates()
    {
        // Placeholder - implement based on Certificate model
        $certificates = [];
        return response()->json([
            'success' => true,
            'data' => $certificates
        ]);
    }

    public function getUserStats()
    {
        $userId = Auth::id();
        $totalAttempts = QuizAttempt::where('user_id', $userId)->count();
        $passedAttempts = QuizAttempt::where('user_id', $userId)->where('is_passed', true)->count();
        $averageScore = QuizAttempt::where('user_id', $userId)->avg('percentage') ?? 0;

        // Simple rank calculation (top % of users by avg score)
        $globalAvg = QuizAttempt::avg('percentage') ?? 50;
        $rank = $averageScore > $globalAvg ? 'Top 20%' : 'Average';

        return response()->json([
            'success' => true,
            'data' => [
                'total_attempts' => $totalAttempts,
                'passed_attempts' => $passedAttempts,
                'average_score' => round($averageScore, 1),
                'global_rank' => $rank,
                'passing_rate' => $totalAttempts ? round(($passedAttempts / $totalAttempts) * 100, 1) : 0
            ]
        ]);
    }
}
