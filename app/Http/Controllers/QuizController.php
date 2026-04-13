<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Support\QuestionAnswerEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\QuizStoreRequest;

class QuizController extends Controller
{
    public function index()
    {
        $quizzes = Quiz::where('is_active', true)
            ->where('end_date', '>=', now())
            ->withCount('questions')
            ->get();

        $attempts = QuizAttempt::where('user_id', Auth::id())
            ->with('quiz')
            ->get();

        return inertia('Quizzes/Index', [
            'quizzes' => $quizzes,
            'attempts' => $attempts,
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    /**
     * Show the form for creating a new quiz.
     */
    public function create()
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        return inertia('Quizzes/Index', [
            'creatingQuiz' => true
        ]);
    }

    /**
     * Store a newly created quiz in storage.
     */
    public function store(QuizStoreRequest $request)
    {
        $validated = $request->validated();
        $validated['duration_minutes'] = max(
            1,
            (int) now()->parse($validated['start_date'])->diffInMinutes(now()->parse($validated['end_date']))
        );

        $quiz = Quiz::create($validated);

        return redirect()->route('quizzes.index')
            ->with('success', 'Quiz created successfully!');
    }

    public function show($id)
    {
        $quiz = Quiz::with('questions')->findOrFail($id);

        if ($quiz->questions->count() === 0) {
            return redirect()->route('quizzes.index')
                ->with('error', 'This quiz has no questions yet.');
        }

        $latestCompletedAttempt = $quiz->latestCompletedAttemptFor(Auth::id());

        if ($latestCompletedAttempt && !$quiz->canBeTakenBy(Auth::id())) {
            return redirect()->route('quiz.results', $latestCompletedAttempt->id);
        }

        $existingAttempt = QuizAttempt::where('user_id', Auth::id())
            ->where('quiz_id', $id)
            ->whereNull('completed_at')
            ->first();

        if ($existingAttempt) {
            return redirect()->route('quiz.attempt', $existingAttempt->id);
        }

        return inertia('Quizzes/Show', [
            'quiz' => $quiz,
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    public function start($id)
    {
        $quiz = Quiz::withCount('questions')->findOrFail($id);

        if ($quiz->questions_count === 0) {
            return redirect()->back()->with('error', 'This quiz has no questions yet.');
        }

        $latestCompletedAttempt = $quiz->latestCompletedAttemptFor(Auth::id());

        if ($latestCompletedAttempt && !$quiz->canBeTakenBy(Auth::id())) {
            return redirect()->route('quiz.results', $latestCompletedAttempt->id)
                ->with('error', 'You already completed this quiz. You can only review your answers unless your teacher reopens it.');
        }

        if (! $quiz->is_active) {
            return redirect()->back()->with('error', 'Quiz is currently inactive.');
        }

        if (! $quiz->hasStarted()) {
            return redirect()->back()->with('error', 'Quiz will be available at '.$quiz->start_date->format('M j, Y g:i A').'.');
        }

        if ($quiz->hasEnded()) {
            return redirect()->back()->with('error', 'Quiz schedule has already ended.');
        }

        if ($quiz->availableAttemptSeconds() <= 0) {
            return redirect()->back()->with('error', 'There is no remaining time left in this quiz schedule.');
        }

        $attempt = QuizAttempt::create([
            'user_id' => Auth::id(),
            'quiz_id' => $id,
            'started_at' => now(),
            'answers' => []
        ]);

        return redirect()->route('quiz.attempt', $attempt->id);
    }

    public function attempt($id)
    {
        $attempt = QuizAttempt::with('quiz.questions')->findOrFail($id);

        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        if ($attempt->completed_at) {
            return redirect()->route('quiz.results', $attempt->id);
        }

        $scheduledEndsAt = $attempt->quiz->end_date;
        $timeRemainingSeconds = max(0, $scheduledEndsAt->timestamp - now()->timestamp);

        if ($timeRemainingSeconds <= 0) {
            return $this->autoSubmit($attempt);
        }

        $savedAnswers = $attempt->answers ?? [];

        return inertia('Quizzes/Attempt', [
            'attempt' => $attempt,
            'questions' => $attempt->quiz->questions,
            'timeRemaining' => $timeRemainingSeconds,
            'savedAnswers' => $savedAnswers,
            'scheduledEnd' => $attempt->quiz->end_date?->toIso8601String(),
        ]);
    }

    public function submit(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $attempt = QuizAttempt::with('quiz.questions')->findOrFail($id);

            if ($attempt->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if ($attempt->completed_at) {
                return response()->json(['error' => 'Already submitted'], 400);
            }

            $submittedAnswers = $request->input('answers', []);
            $questions = $attempt->quiz->questions;

            $correctCount = 0;
            $totalQuestions = $questions->count();

            foreach ($questions as $index => $question) {
                $userAnswer = $submittedAnswers[$index] ?? null;
                if (QuestionAnswerEvaluator::isCorrect($question, $userAnswer)) {
                    $correctCount++;
                }
            }

            $percentage = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;
            $isPassed = $correctCount >= $attempt->quiz->passing_score;

            $attempt->update([
                'completed_at' => now(),
                'answers' => $submittedAnswers,
                'score' => $correctCount,
                'percentage' => $percentage,
                'is_passed' => $isPassed
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'redirect' => route('quiz.results', $attempt->id, false)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function autoSave(Request $request, $id)
    {
        try {
            $attempt = QuizAttempt::findOrFail($id);

            if ($attempt->user_id !== Auth::id() || $attempt->completed_at) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $newAnswers = $request->input('answers', []);
            $existingAnswers = $attempt->answers ?? [];
            $mergedAnswers = array_merge($existingAnswers, $newAnswers);

            $attempt->update(['answers' => $mergedAnswers]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function autoSubmit($attempt)
    {
        $attempt->update([
            'completed_at' => now(),
            'score' => 0,
            'percentage' => 0,
            'is_passed' => false
        ]);

        return redirect()->route('quiz.results', $attempt->id);
    }

    public function results($id)
    {
        $attempt = QuizAttempt::with('quiz.questions')->findOrFail($id);

        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        $questions = $attempt->quiz->questions;
        $answers = $attempt->answers ?? [];

        $questionsWithAnswers = [];
        $correctCount = 0;

        foreach ($questions as $index => $question) {
            $userAnswer = $answers[$index] ?? null;
            $isCorrect = QuestionAnswerEvaluator::isCorrect($question, $userAnswer);

            if ($isCorrect) {
                $correctCount++;
            }

            $questionsWithAnswers[] = [
                'question' => $question,
                'user_answer' => QuestionAnswerEvaluator::displayUserAnswer($question, $userAnswer),
                'is_correct' => $isCorrect,
                'correct_answer' => QuestionAnswerEvaluator::displayCorrectAnswer($question),
            ];
        }

        return inertia('Quizzes/Results', [
            'attempt' => $attempt,
            'questionsWithAnswers' => $questionsWithAnswers,
            'maxScore' => $questions->count(),
            'correctCount' => $correctCount,
            'incorrectCount' => $questions->count() - $correctCount
        ]);
    }

    public function analytics()
    {
        $user = Auth::user();
        $attempts = QuizAttempt::where('user_id', $user->id)
            ->with('quiz')
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'total_quizzes' => $attempts->count(),
            'average_score' => $attempts->avg('percentage') ?? 0,
            'passing_rate' => $attempts->filter(fn($a) => $a->is_passed)->count(),
            'total_time_spent' => $attempts->sum(function($a) {
                if ($a->completed_at) {
                    return $a->started_at->diffInMinutes($a->completed_at);
                }
                return 0;
            })
        ];

        $performanceData = $attempts->map(function($attempt) {
            return [
                'quiz_title' => $attempt->quiz->title,
                'score' => $attempt->score,
                'max_score' => $attempt->quiz->questions->count(),
                'percentage' => $attempt->percentage,
                'completed_at' => $attempt->completed_at ? $attempt->completed_at->format('Y-m-d') : null
            ];
        });

        return inertia('Quizzes/Analytics', [
            'stats' => $stats,
            'attempts' => $attempts,
            'performanceData' => $performanceData
        ]);
    }

    public function downloadCertificate($id)
    {
        // Simple PDF generation placeholder - implement with DomPDF or similar
        $attempt = QuizAttempt::with('quiz', 'user')->findOrFail($id);

        if (!$attempt->is_passed || $attempt->user_id !== Auth::id()) {
            abort(403, 'Certificate not available');
        }

        // Generate certificate number
        $certificateNumber = 'QC-' . str_pad($attempt->id, 6, '0', STR_PAD_LEFT) . '-' . date('Y');

        return response()->json([
            'success' => true,
            'message' => 'Certificate ready for download',
            'certificate_number' => $certificateNumber,
            'download_url' => route('certificate.download', $id, false)
        ]);
    }

    public function addRating(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:500'
        ]);

        $attempt = QuizAttempt::findOrFail($id);

        if ($attempt->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $attempt->update([
            'rating' => $request->rating,
            'feedback' => $request->feedback,
            'reviewed_at' => now()
        ]);

        return response()->json(['success' => true, 'message' => 'Rating submitted']);
    }
}
