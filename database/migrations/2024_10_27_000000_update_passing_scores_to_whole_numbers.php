<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // No-op: This migration was for converting percentage-based passing_scores to absolute numbers.
        // Seeds already use absolute values (3,7, etc.), no pre-seed data to convert in fresh setup.
        // Migration passes silently to avoid table order issues.
        // If you have legacy percentage data, run manual conversion via tinker:
        // DB::table('quizzes')->whereExists(function($q){ $q->from('questions')->whereColumn('quiz_id', 'quizzes.id'); })->update(['passing_score' => DB::raw('CEIL(passing_score * (SELECT COUNT(*) FROM questions WHERE quiz_id = quizzes.id)/100.0)') ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nothing to reverse
    }
};

