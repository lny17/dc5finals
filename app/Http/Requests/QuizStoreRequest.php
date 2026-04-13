<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuizStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'duration_minutes' => 'required|integer|min:1|max:300',
            'total_questions' => 'required|integer|min:1|max:200',
            'passing_score' => 'required|integer|min:1|lte:total_questions',
            'start_date' => 'nullable|date|after_or_equal:today',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Quiz title is required.',
            'duration_minutes.min' => 'Duration must be at least 1 minute.',
            'passing_score.required' => 'Passing score is required.',
            'passing_score.integer' => 'Passing score must be a whole number.',
            'passing_score.lte' => 'Passing score cannot be greater than the total number of questions.',
        ];
    }
}
