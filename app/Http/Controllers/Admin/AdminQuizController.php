<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminQuizController extends Controller
{
    public function index(): Response
    {
        $subjects = $this->getDistinctValues('subject');
        $topics = $this->getDistinctValues('topic');

        return Inertia::render('Admin/Quizzes', [
            'quizzes' => Quiz::withCount(['questions', 'attempts'])
                ->with(['questions:id,quiz_id,examination_id,question_text,question_type,subject,topic,difficulty'])
                ->orderByDesc('created_at')
                ->get(),
            'questionBank' => Question::query()
                ->select('id', 'quiz_id', 'examination_id', 'question_text', 'question_type', 'subject', 'topic', 'difficulty', 'points')
                ->orderBy('subject')
                ->orderBy('topic')
                ->latest('id')
                ->get(),
            'subjects' => $subjects,
            'topics' => $topics,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated = $this->normalizeQuizPayload($validated);
        $selectedQuestionIds = $this->validatedQuestionIds($request);

        if (! empty($selectedQuestionIds)) {
            $validated['total_questions'] = count($selectedQuestionIds);
        }

        if (($validated['passing_score'] ?? 0) > ($validated['total_questions'] ?? 0)) {
            return back()->withErrors([
                'passing_score' => 'Passing score cannot be greater than the selected question count.',
            ])->withInput();
        }

        DB::transaction(function () use ($validated, $selectedQuestionIds): void {
            $quiz = Quiz::create($validated);
            $this->syncQuizQuestions($quiz, $selectedQuestionIds);
            $this->createManualQuestions($quiz, $validated['manual_questions'] ?? []);
        });

        return back()->with('success', 'Quiz created successfully.');
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated = $this->normalizeQuizPayload($validated);
        $selectedQuestionIds = $this->validatedQuestionIds($request);
        $hasSelectedQuestionIds = $request->has('selected_question_ids');

        if (! empty($selectedQuestionIds)) {
            $validated['total_questions'] = count($selectedQuestionIds);
        }

        if (($validated['passing_score'] ?? 0) > ($validated['total_questions'] ?? 0)) {
            return back()->withErrors([
                'passing_score' => 'Passing score cannot be greater than the selected question count.',
            ])->withInput();
        }

        $quiz->update($validated);

        if ($hasSelectedQuestionIds) {
            $this->syncQuizQuestions($quiz, $selectedQuestionIds);
        }

        return back()->with('success', 'Quiz updated successfully.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $quiz->delete();

        return back()->with('success', 'Quiz deleted successfully.');
    }

    public function reopen(Quiz $quiz): RedirectResponse
    {
        if (! $this->allowQuizReopen()) {
            return back()->with('error', 'Quiz reopen is disabled in system settings.');
        }

        $quiz->update(['reopened_at' => now()]);

        return back()->with('success', 'Quiz reopened for retakes.');
    }

    public function resetAttempts(Request $request, Quiz $quiz): RedirectResponse
    {
        if (! $this->allowQuizReopen()) {
            return back()->with('error', 'Quiz reset is disabled in system settings.');
        }

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $attempts = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', $data['user_id']);

        $deletedCount = $attempts->count();

        if ($deletedCount === 0) {
            return back()->with('error', 'No quiz attempts were found for that student.');
        }

        $attempts->delete();

        return back()->with('success', "Removed {$deletedCount} quiz attempt(s). The student can now retake this quiz.");
    }

    private function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255', 'required_without:subject_name'],
            'subject_name' => ['nullable', 'string', 'max:255', 'required_without:title'],
            'description' => ['nullable', 'string'],
            'total_questions' => ['required', 'integer', 'min:1', 'max:200'],
            'passing_score' => ['required', 'integer', 'min:1', 'lte:total_questions'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
            'manual_questions' => ['nullable', 'array'],
            'manual_questions.*.type' => ['required_with:manual_questions', 'in:multiple_choice,true_false,identification'],
            'manual_questions.*.text' => ['required_with:manual_questions', 'string'],
            'manual_questions.*.options' => ['nullable', 'array'],
            'manual_questions.*.correctAnswer' => ['nullable', 'string'],
            'manual_questions.*.points' => ['required_with:manual_questions', 'integer', 'min:1', 'max:20'],
        ];
    }

    private function normalizeQuizPayload(array $validated): array
    {
        $validated['title'] = trim((string) ($validated['title'] ?? $validated['subject_name'] ?? ''));
        $validated['description'] = (string) ($validated['description'] ?? '');
        $validated['duration_minutes'] = max(
            1,
            (int) now()->parse($validated['start_date'])->diffInMinutes(now()->parse($validated['end_date']))
        );
        unset($validated['subject_name']);

        if ($validated['title'] === '') {
            throw ValidationException::withMessages([
                'subject_name' => 'The subject name/title field is required.',
            ]);
        }

        return $validated;
    }

    private function createManualQuestions(Quiz $quiz, array $manualQuestions): void
    {
        foreach ($manualQuestions as $question) {
            $type = $question['type'];
            $options = $question['options'] ?? [];
            $correctAnswer = $question['correctAnswer'] ?? null;

            $payload = [
                'quiz_id' => $quiz->id,
                'examination_id' => null,
                'question_text' => $question['text'],
                'question_type' => $type,
                'points' => $question['points'] ?? 1,
                'option_a' => (string) ($options['a'] ?? ''),
                'option_b' => (string) ($options['b'] ?? ''),
                'option_c' => (string) ($options['c'] ?? ''),
                'option_d' => (string) ($options['d'] ?? ''),
                'correct_answer' => in_array($correctAnswer, ['A', 'B', 'C', 'D'], true) ? $correctAnswer : 'A',
                'correct_text_answer' => null,
            ];

            if ($type === 'true_false') {
                $payload['option_a'] = 'True';
                $payload['option_b'] = 'False';
                $payload['option_c'] = '';
                $payload['option_d'] = '';
                $payload['correct_answer'] = $correctAnswer === 'false' ? 'B' : 'A';
            }

            if ($type === 'identification') {
                $payload['option_a'] = '';
                $payload['option_b'] = '';
                $payload['option_c'] = '';
                $payload['option_d'] = '';
                $payload['correct_answer'] = 'A';
                $payload['correct_text_answer'] = $correctAnswer;
            }

            if (Schema::hasColumn('questions', 'difficulty')) {
                $payload['difficulty'] = 'medium';
            }

            if (Schema::hasColumn('questions', 'subject')) {
                $payload['subject'] = $quiz->title;
            }

            if (Schema::hasColumn('questions', 'topic')) {
                $payload['topic'] = null;
            }

            Question::create($payload);
        }
    }

    private function allowQuizReopen(): bool
    {
        return filter_var(SystemSetting::getValue('allow_quiz_reopen', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    private function validatedQuestionIds(Request $request): array
    {
        return $request->validate([
            'selected_question_ids' => ['nullable', 'array'],
            'selected_question_ids.*' => ['integer', 'exists:questions,id'],
        ])['selected_question_ids'] ?? [];
    }

    private function syncQuizQuestions(Quiz $quiz, array $selectedQuestionIds): void
    {
        Question::query()
            ->where('quiz_id', $quiz->id)
            ->whereNotIn('id', $selectedQuestionIds)
            ->update(['quiz_id' => null]);

        if (empty($selectedQuestionIds)) {
            return;
        }

        Question::query()
            ->whereIn('id', $selectedQuestionIds)
            ->update([
                'quiz_id' => $quiz->id,
                'examination_id' => null,
            ]);
    }

    /**
     * Safely get distinct values from a column
     */
    private function getDistinctValues(string $column): array
    {
        try {
            // Check if column exists
            if (!Schema::hasColumn('questions', $column)) {
                Log::warning("Column '{$column}' does not exist in questions table");
                return [];
            }

            return Question::query()
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->distinct()
                ->pluck($column)
                ->filter()
                ->values()
                ->toArray();
        } catch (\Exception $e) {
            Log::warning("Error getting distinct {$column}: " . $e->getMessage());
            return [];
        }
    }
}
