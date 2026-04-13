<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExaminationAttempt extends Model
{
    protected $table = 'examination_attempts';

    protected $fillable = [
        'user_id',
        'examination_id',
        'questions_order',  // IMPORTANT: Add this
        'started_at',
        'completed_at',
        'score',
        'percentage',
        'is_passed',
        'answers'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'answers' => 'array',
        'questions_order' => 'array'  // IMPORTANT: Add this
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }
}
