<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminQuestionBankController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['subject', 'topic', 'type']);

        $questions = Question::query()
            ->with(['quiz:id,title', 'examination:id,title'])
            ->when($filters['subject'] ?? null, fn ($query, $subject) => $query->where('subject', $subject))
            ->when($filters['topic'] ?? null, fn ($query, $topic) => $query->where('topic', $topic))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('question_type', $type))
            ->latest()
            ->get();

        return Inertia::render('Admin/QuestionBank', [
            'questions' => $questions,
            'filters' => $filters,
            'subjects' => Question::query()->whereNotNull('subject')->distinct()->pluck('subject')->values(),
            'topics' => Question::query()->whereNotNull('topic')->distinct()->pluck('topic')->values(),
            'quizzes' => Quiz::select('id', 'title')->orderBy('title')->get(),
            'examinations' => Examination::select('id', 'title')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        Question::create($data);

        return back()->with('success', 'Question added to the bank.');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $data = $this->validatedData($request);
        $question->update($data);

        return back()->with('success', 'Question updated successfully.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $question->delete();

        return back()->with('success', 'Question removed from the bank.');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $rows = array_map('str_getcsv', file($request->file('csv_file')->getRealPath()));
        $header = array_map(fn ($value) => trim((string) $value), array_shift($rows) ?? []);

        foreach ($rows as $row) {
            if (count(array_filter($row, fn ($value) => $value !== null && $value !== '')) === 0) {
                continue;
            }

            $data = array_combine($header, $row);

            Question::create([
                'quiz_id' => $data['quiz_id'] ?: null,
                'examination_id' => $data['examination_id'] ?: null,
                'question_text' => $data['question_text'] ?? '',
                'option_a' => $data['option_a'] ?? null,
                'option_b' => $data['option_b'] ?? null,
                'option_c' => $data['option_c'] ?? null,
                'option_d' => $data['option_d'] ?? null,
                'correct_answer' => $data['correct_answer'] ?: null,
                'correct_text_answer' => $data['correct_text_answer'] ?: null,
                'question_type' => $data['question_type'] ?? 'multiple_choice',
                'points' => (int) ($data['points'] ?? 1),
                'difficulty' => $data['difficulty'] ?? 'medium',
                'subject' => $data['subject'] ?: null,
                'topic' => $data['topic'] ?: null,
            ]);
        }

        return back()->with('success', 'CSV import completed successfully.');
    }

    private function rules(): array
    {
        return [
            'quiz_id' => ['nullable', 'exists:quizzes,id'],
            'examination_id' => ['nullable', 'exists:examinations,id'],
            'question_text' => ['required', 'string'],
            'option_a' => ['nullable', 'string', 'max:255'],
            'option_b' => ['nullable', 'string', 'max:255'],
            'option_c' => ['nullable', 'string', 'max:255'],
            'option_d' => ['nullable', 'string', 'max:255'],
            'correct_answer' => ['nullable', 'in:A,B,C,D'],
            'correct_text_answer' => ['nullable', 'string', 'max:255'],
            'question_type' => ['required', 'in:multiple_choice,true_false,identification'],
            'points' => ['required', 'integer', 'min:1', 'max:20'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'subject' => ['nullable', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate($this->rules());

        if (! empty($data['quiz_id'])) {
            $data['examination_id'] = null;
        }

        if (! empty($data['examination_id'])) {
            $data['quiz_id'] = null;
        }

        if (($data['question_type'] ?? null) === 'true_false') {
            $data['option_a'] = 'True';
            $data['option_b'] = 'False';
            $data['option_c'] = null;
            $data['option_d'] = null;
            $data['correct_text_answer'] = null;
        }

        if (($data['question_type'] ?? null) === 'identification') {
            $data['option_a'] = null;
            $data['option_b'] = null;
            $data['option_c'] = null;
            $data['option_d'] = null;
            $data['correct_answer'] = null;
        }

        if (($data['question_type'] ?? null) === 'multiple_choice') {
            $data['correct_text_answer'] = null;
        }

        return $data;
    }
}
