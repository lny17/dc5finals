<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    protected $fillable = [
        'quiz_id', 'examination_id', 'question_text', 'option_a', 'option_b',
        'option_c', 'option_d', 'correct_answer', 'correct_text_answer',
        'question_type', 'points', 'difficulty', 'subject', 'topic'
    ];

    protected $appends = [
        'answer_label',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function getOptionsAttribute(): array
    {
        return array_filter([
            'A' => $this->option_a,
            'B' => $this->option_b,
            'C' => $this->option_c,
            'D' => $this->option_d,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function getAnswerLabelAttribute(): ?string
    {
        if (!$this->correct_answer) {
            return null;
        }

        $key = 'option_' . strtolower($this->correct_answer);
        $value = $this->{$key} ?? null;

        if (!$value) {
            return $this->correct_answer;
        }

        return $this->correct_answer . '. ' . $value;
    }
}
