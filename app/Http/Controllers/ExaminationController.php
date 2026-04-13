<?php

namespace App\Http\Controllers;

use App\Models\Examination;
use App\Models\ExaminationAttempt;
use App\Models\Question;
use App\Support\QuestionAnswerEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ExaminationController extends Controller
{
    public function index()
    {
        try {
            $examinations = Examination::where('is_active', true)
                ->where('end_date', '>=', now())
                ->withCount('questions')
                ->get();

            $attempts = ExaminationAttempt::where('user_id', Auth::id())
                ->with('examination')
                ->get();

            return inertia('Examinations/Index', [
                'examinations' => $examinations,
                'attempts' => $attempts,
                'serverNow' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('Examination index error: ' . $e->getMessage());
            return inertia('Examinations/Index', [
                'examinations' => [],
                'attempts' => [],
                'serverNow' => now()->toIso8601String(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $examination = Examination::with('questions')->findOrFail($id);
            $latestCompletedAttempt = $examination->attempts()
                ->where('user_id', Auth::id())
                ->whereNotNull('completed_at')
                ->latest('completed_at')
                ->first();

            if ($examination->questions->count() === 0) {
                return redirect()->route('examinations.index')
                    ->with('error', 'This examination has no questions yet.');
            }

            if ($latestCompletedAttempt && !$examination->canTakeExam(Auth::id())) {
                return redirect()->route('examination.results', $latestCompletedAttempt->id);
            }

            $existingAttempt = ExaminationAttempt::where('user_id', Auth::id())
                ->where('examination_id', $id)
                ->whereNull('completed_at')
                ->first();

            if ($existingAttempt) {
                return redirect()->route('examination.attempt', $existingAttempt->id);
            }

            return inertia('Examinations/Show', [
                'examination' => $examination,
                'serverNow' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('Examination show error: ' . $e->getMessage());
            return redirect()->route('examinations.index')
                ->with('error', 'Examination not found.');
        }
    }

    // FIXED START METHOD - Use redirect() instead of Inertia::location()
    public function start($id)
    {
        Log::info('Start examination called', ['id' => $id, 'user_id' => Auth::id()]);

        try {
            $examination = Examination::findOrFail($id);
            Log::info('Exam found', ['exam_id' => $id, 'questions_count' => $examination->questions()->count()]);

            if (! $examination->is_active) {
                Log::warning('Exam inactive', ['exam_id' => $id]);
                return redirect()->back()->with('error', 'Examination is currently inactive.');
            }

            if (! $examination->hasStarted()) {
                Log::warning('Exam before start time', ['exam_id' => $id]);
                return redirect()->back()->with('error', 'Examination will be available at '.$examination->start_date->format('M j, Y g:i A').'.');
            }

            if ($examination->hasEnded()) {
                Log::warning('Exam ended', ['exam_id' => $id]);
                return redirect()->back()->with('error', 'Examination schedule has already ended.');
            }

            if ($examination->availableAttemptSeconds() <= 0) {
                Log::warning('Exam no remaining schedule time', ['exam_id' => $id]);
                return redirect()->back()->with('error', 'There is no remaining time left in this examination schedule.');
            }

            $latestCompletedAttempt = $examination->attempts()
                ->where('user_id', Auth::id())
                ->whereNotNull('completed_at')
                ->latest('completed_at')
                ->first();

            if ($latestCompletedAttempt && !$examination->canTakeExam(Auth::id())) {
                return redirect()->route('examination.results', $latestCompletedAttempt->id)
                    ->with('error', 'You already completed this examination. You can only review your answers unless your teacher reopens it.');
            }

            $questions = $examination->getRandomQuestions($examination->total_questions);
            Log::info('Random questions selected', ['count' => $questions->count(), 'ids' => $questions->pluck('id')->toArray()]);

            if ($questions->count() === 0) {
                Log::error('No questions available', ['exam_id' => $id]);
                return redirect()->back()->with('error', 'No questions available for this examination.');
            }

            $attempt = ExaminationAttempt::create([
                'user_id' => Auth::id(),
                'examination_id' => $id,
                'started_at' => now(),
                'questions_order' => $questions->pluck('id')->toArray(),
                'answers' => []
            ]);

            Log::info('Examination attempt created', [
                'attempt_id' => $attempt->id,
                'questions_count' => $questions->count()
            ]);

            // Use redirect() instead of Inertia::location()
            return redirect()->route('examination.attempt', $attempt->id);

        } catch (\Exception $e) {
            Log::error('Examination start error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to start examination: ' . $e->getMessage());
        }
    }

    public function attempt($id)
    {
        try {
            $attempt = ExaminationAttempt::with('examination')->findOrFail($id);

            if ($attempt->user_id !== Auth::id()) {
                abort(403);
            }

            // If already completed, go to results
            if ($attempt->completed_at) {
                return redirect()->route('examination.results', $attempt->id);
            }

            // Check if questions_order exists
            if (empty($attempt->questions_order)) {
                Log::error('No questions_order for attempt: ' . $id);
                return redirect()->route('examinations.index')
                    ->with('error', 'No questions found for this attempt. Please start a new examination.');
            }

            // Get questions
            $questions = Question::whereIn('id', $attempt->questions_order)->get();

            if ($questions->isEmpty()) {
                Log::error('No questions found for attempt: ' . $id);
                return redirect()->route('examinations.index')
                    ->with('error', 'No questions available for this attempt. Please start a new examination.');
            }

            // Calculate time remaining
            $durationEndsAt = $attempt->started_at->copy()->addMinutes($attempt->examination->duration_minutes);
            $scheduledEndsAt = $attempt->examination->end_date;
            $timeRemaining = $durationEndsAt->lessThan($scheduledEndsAt) ? $durationEndsAt : $scheduledEndsAt;
            $timeRemainingSeconds = max(0, $timeRemaining->timestamp - now()->timestamp);

            // If time is up, auto-submit
            if ($timeRemainingSeconds <= 0) {
                Log::info('Time expired for attempt: ' . $id . ', auto-submitting');
                return $this->autoSubmit($attempt);
            }

            // Get saved answers
            $savedAnswers = $attempt->answers ?? [];

            Log::info('Loading examination attempt', [
                'attempt_id' => $id,
                'questions_count' => $questions->count(),
                'time_remaining' => $timeRemainingSeconds
            ]);

            return inertia('Examinations/Attempt', [
                'attempt' => $attempt,
                'questions' => $questions,
                'timeRemaining' => $timeRemainingSeconds,
                'duration' => $attempt->examination->duration_minutes,
                'isProctored' => $attempt->examination->is_proctored ?? false,
                'savedAnswers' => $savedAnswers,
                'scheduledEnd' => $attempt->examination->end_date?->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('Examination attempt error: ' . $e->getMessage());
            return redirect()->route('examinations.index')
                ->with('error', 'Unable to load examination attempt.');
        }
    }

    public function submit(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $attempt = ExaminationAttempt::with('examination')->findOrFail($id);

            if ($attempt->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if ($attempt->completed_at) {
                return response()->json(['error' => 'Examination already submitted'], 400);
            }

            $submittedAnswers = $request->input('answers', []);
            $questions = Question::whereIn('id', $attempt->questions_order)->get();

            Log::info('=== EXAMINATION SUBMISSION ===');
            Log::info('Attempt ID: ' . $id);
            Log::info('Submitted answers:', $submittedAnswers);

            $correctCount = 0;
            $totalQuestions = count($questions);

            foreach ($questions as $question) {
                $userAnswer = $submittedAnswers[$question->id] ?? null;
                if (QuestionAnswerEvaluator::isCorrect($question, $userAnswer)) {
                    $correctCount++;
                }
            }

            $score = $correctCount;
            $percentage = ($totalQuestions > 0) ? round(($score / $totalQuestions) * 100) : 0;
            $isPassed = $score >= $attempt->examination->passing_score;

            Log::info('Score: ' . $correctCount . '/' . $totalQuestions . ' = ' . $percentage . '%');

            $attempt->update([
                'completed_at' => now(),
                'answers' => $submittedAnswers,
                'score' => $score,
                'percentage' => $percentage,
                'is_passed' => $isPassed
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'redirect' => route('examination.results', $attempt->id, false),
                'score' => $score,
                'total_questions' => $totalQuestions,
                'percentage' => $percentage
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Examination submission error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function autoSave(Request $request, $id)
    {
        try {
            $attempt = ExaminationAttempt::findOrFail($id);

            if ($attempt->user_id !== Auth::id() || $attempt->completed_at) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $newAnswers = $request->input('answers', []);
            $existingAnswers = $attempt->answers ?? [];
            $mergedAnswers = array_merge($existingAnswers, $newAnswers);

            $attempt->update([
                'answers' => $mergedAnswers
            ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Auto-save error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function saveProctoringLog(Request $request, $id)
    {
        try {
            $attempt = ExaminationAttempt::findOrFail($id);

            if ($attempt->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $answers = $attempt->answers ?? [];
            $answers['proctoring_logs'] = $request->input('logs', []);

            $attempt->update([
                'answers' => $answers
            ]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Proctoring log error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function autoSubmit($attempt)
    {
        try {
            $questions = Question::whereIn('id', $attempt->questions_order)->get();
            $answers = $attempt->answers ?? [];
            $correctCount = 0;
            $totalQuestions = count($questions);

            foreach ($questions as $question) {
                $userAnswer = $answers[$question->id] ?? null;
                if (QuestionAnswerEvaluator::isCorrect($question, $userAnswer)) {
                    $correctCount++;
                }
            }

            $score = $correctCount;
            $percentage = ($totalQuestions > 0) ? round(($score / $totalQuestions) * 100) : 0;
            $isPassed = $score >= $attempt->examination->passing_score;

            $attempt->update([
                'completed_at' => now(),
                'score' => $score,
                'percentage' => $percentage,
                'is_passed' => $isPassed
            ]);

            return redirect()->route('examination.results', $attempt->id);
        } catch (\Exception $e) {
            Log::error('Auto-submit error: ' . $e->getMessage());
            return redirect()->route('examinations.index')->with('error', 'Auto-submission failed.');
        }
    }

    public function results($id)
    {
        try {
            $attempt = ExaminationAttempt::with('examination')->findOrFail($id);

            if ($attempt->user_id !== Auth::id()) {
                abort(403);
            }

            $questions = Question::whereIn('id', $attempt->questions_order)->get();
            $userAnswers = $attempt->answers ?? [];
            $questionsWithAnswers = [];
            $correctCount = 0;

            foreach ($questions as $question) {
                $userAnswer = $userAnswers[$question->id] ?? null;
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

            return inertia('Examinations/Results', [
                'attempt' => $attempt,
                'questionsWithAnswers' => $questionsWithAnswers,
                'maxScore' => $questions->count(),
                'correctCount' => $correctCount,
                'totalQuestions' => $questions->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Examination results error: ' . $e->getMessage());
            return redirect()->route('examinations.index')->with('error', 'Unable to load results.');
        }
    }
}
