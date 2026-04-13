<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For SQLite, we need to recreate the table
        // But since you're using SQLite, let's do it manually

        // First, check if we're using SQLite
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        if ($driver === 'sqlite') {
            // Backup existing data
            DB::statement('CREATE TABLE IF NOT EXISTS questions_backup AS SELECT * FROM questions;');
            Schema::dropIfExists('questions');

            // Recreate with nullable quiz_id
            Schema::create('questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('examination_id')->nullable()->constrained()->nullOnDelete();
                $table->text('question_text');
                $table->text('option_a');
                $table->text('option_b');
                $table->text('option_c');
                $table->text('option_d');
                $table->enum('correct_answer', ['A', 'B', 'C', 'D']);
                $table->integer('points')->default(1);
                $table->timestamps();
            });

// Skip restore - seeders will repopulate quiz/exam questions after fresh migrations
            // DB::statement('INSERT INTO questions SELECT * FROM questions_backup WHERE examination_id IS NULL OR examination_id = 0;');
            // DB::statement('DROP TABLE questions_backup;');
        } else {
            Schema::table('questions', function (Blueprint $table) {
                $table->foreignId('quiz_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('quiz_id')->nullable(false)->change();
        });
    }
};
