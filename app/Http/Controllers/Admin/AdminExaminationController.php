<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\SystemSetting;
use Inertia\Inertia;
use Inertia\Response;

class AdminExaminationController extends Controller
{
    public function index(): Response
    {
        $questionColumns = $this->availableQuestionColumns([
            'id',
            'quiz_id',
            'examination_id',
            'question_text',
            'question_type',
            'subject',
            'topic',
            'difficulty',
            'points',
        ]);

        $questionBankQuery = Question::query()
            ->whereNull('quiz_id');

        if (in_array('subject', $questionColumns, true)) {
            $questionBankQuery->orderBy('subject');
        }

        if (in_array('topic', $questionColumns, true)) {
            $questionBankQuery->orderBy('topic');
        }

        return Inertia::render('Admin/Examinations', [
            'examinations' => Examination::withCount(['questions', 'attempts'])
                ->orderByDesc('created_at')
                ->get(),
            'questionBank' => $questionBankQuery
                ->select($questionColumns)
                ->get(),
            'subjects' => $this->getDistinctValues('subject'),
            'topics' => $this->getDistinctValues('topic'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'total_questions' => ['required', 'integer', 'min:1'],
            'passing_score' => ['required', 'integer', 'min:1', 'lte:total_questions'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'is_proctored' => ['boolean'],
            'is_active' => ['boolean'],
            'question_types' => ['required', 'array', 'min:1'],
            'questions_per_type' => ['required', 'array'],
            'selected_question_ids' => ['nullable', 'array'],
            'selected_question_ids.*' => ['integer', 'exists:questions,id'],
            'questions' => ['nullable', 'array'],
            'questions.*.type' => ['required_with:questions', 'in:multiple_choice,true_false,identification'],
            'questions.*.text' => ['required_with:questions', 'string'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.correctAnswer' => ['nullable', 'string'],
            'questions.*.points' => ['required_with:questions', 'integer', 'min:1', 'max:20'],
        ]);

        DB::transaction(function () use ($validated): void {
            $examination = Examination::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'duration_minutes' => max(
                    1,
                    (int) now()->parse($validated['start_date'])->diffInMinutes(now()->parse($validated['end_date']))
                ),
                'total_questions' => $validated['total_questions'],
                'passing_score' => $validated['passing_score'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'max_attempts' => $validated['max_attempts'],
                'is_proctored' => $validated['is_proctored'] ?? false,
                'is_active' => $validated['is_active'] ?? false,
            ]);

            if (! empty($validated['selected_question_ids'])) {
                Question::whereIn('id', $validated['selected_question_ids'])
                    ->update([
                        'examination_id' => $examination->id,
                        'quiz_id' => null,
                    ]);
            }

            foreach ($validated['questions'] ?? [] as $question) {
                $type = $question['type'];
                $options = $question['options'] ?? [];
                $correctAnswer = $question['correctAnswer'] ?? null;

                $payload = [
                    'examination_id' => $examination->id,
                    'quiz_id' => null,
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

                Question::create($this->filterQuestionPayload($payload, $validated['title']));
            }
        });

        return back()->with('success', 'Examination created successfully!');
    }

    public function update(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'total_questions' => ['required', 'integer', 'min:1'],
            'passing_score' => ['required', 'integer', 'min:1', 'lte:total_questions'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'is_proctored' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['description'] = $validated['description'] ?? '';
        $validated['duration_minutes'] = max(
            1,
            (int) now()->parse($validated['start_date'])->diffInMinutes(now()->parse($validated['end_date']))
        );

        $examination->update($validated);

        return back()->with('success', 'Examination updated successfully!');
    }

    public function destroy(Examination $examination): RedirectResponse
    {
        // Unassign questions before deleting
        Question::where('examination_id', $examination->id)
            ->update(['examination_id' => null]);

        $examination->delete();

        return back()->with('success', 'Examination deleted successfully!');
    }

    public function reopen(Examination $examination): RedirectResponse
    {
        if (! $this->allowExamReopen()) {
            return back()->with('error', 'Examination reopen is disabled in system settings.');
        }

        if (! $examination->attempts()->exists()) {
            return back()->with('error', 'No examination attempts were found to reopen.');
        }

        $updates = [
            'reopened_at' => now(),
            'is_active' => true,
        ];

        if ($examination->end_date === null || $examination->end_date->isPast()) {
            $updates['start_date'] = now();
            $updates['end_date'] = now()->copy()->addDays(7);
        }

        $examination->update($updates);

        return back()->with('success', 'Examination reopened for retakes.');
    }

    private function getDistinctValues(string $column): array
    {
        try {
            if (!Schema::hasColumn('questions', $column)) {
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
            return [];
        }
    }

    private function availableQuestionColumns(array $columns): array
    {
        return array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('questions', $column)));
    }

    private function filterQuestionPayload(array $payload, string $title): array
    {
        if (Schema::hasColumn('questions', 'difficulty')) {
            $payload['difficulty'] = 'medium';
        }

        if (Schema::hasColumn('questions', 'subject')) {
            $payload['subject'] = $title;
        }

        if (Schema::hasColumn('questions', 'topic')) {
            $payload['topic'] = null;
        }

        return $payload;
    }

    private function allowExamReopen(): bool
    {
        return filter_var(SystemSetting::getValue('allow_exam_reopen', '1'), FILTER_VALIDATE_BOOLEAN);
    }
}
