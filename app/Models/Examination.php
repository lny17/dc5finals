<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    protected $fillable = [
        'title', 'description', 'duration_minutes', 'total_questions',
        'passing_score', 'start_date', 'end_date', 'reopened_at', 'max_attempts',
        'is_proctored', 'is_active'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'reopened_at' => 'datetime',
        'is_active' => 'boolean',
        'is_proctored' => 'boolean'
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'examination_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExaminationAttempt::class);
    }

    public function isAvailable(): bool
    {
        $now = now();
        return $this->is_active && $now >= $this->start_date && $now <= $this->end_date;
    }

    public function hasStarted(): bool
    {
        return now()->greaterThanOrEqualTo($this->start_date);
    }

    public function hasEnded(): bool
    {
        return now()->greaterThan($this->end_date);
    }

    public function secondsUntilStart(): int
    {
        return max(0, now()->diffInSeconds($this->start_date, false));
    }

    public function secondsUntilEnd(): int
    {
        return max(0, now()->diffInSeconds($this->end_date, false));
    }

    public function canTakeExam($userId): bool
    {
        $latestAttempt = $this->attempts()
            ->where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->first();

        if (!$latestAttempt) {
            return true;
        }

        return $this->reopened_at !== null
            && $this->reopened_at->gt($latestAttempt->completed_at);
    }

    public function availableAttemptSeconds(): int
    {
        $durationSeconds = max(0, (int) $this->duration_minutes * 60);

        return min($durationSeconds, $this->secondsUntilEnd());
    }

    public function getRandomQuestions($count = null)
    {
        $questionCount = $count ?? $this->total_questions;
        return $this->questions()->inRandomOrder()->limit($questionCount)->get();
    }
}
