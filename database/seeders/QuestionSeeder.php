<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Quiz;
use App\Models\Question;

class QuestionSeederFixed extends Seeder
{
    public function run(): void
    {
        // Find the Laravel Fundamentals quiz
        $laravelQuiz = Quiz::where('title', 'Laravel Fundamentals - Quick Test')->first();

        // Seed 10 questions for Laravel Quiz
        if ($laravelQuiz && $laravelQuiz->questions()->count() === 0) {
            $laravelQuestions = [
                [
                    'question_text' => 'What is Laravel?',
                    'option_a' => 'A JavaScript Framework',
                    'option_b' => 'A PHP Framework',
                    'option_c' => 'A Python Framework',
                    'option_d' => 'A CSS Framework',
                    'correct_answer' => 'B',
                    'points' => 1
                ],
                [
                    'question_text' => 'Which command creates a new Laravel controller?',
                    'option_a' => 'php artisan make:controller',
                    'option_b' => 'php artisan create:controller',
                    'option_c' => 'php artisan new:controller',
                    'option_d' => 'php artisan generate:controller',
                    'correct_answer' => 'A',
                    'points' => 1
                ],
                [
                    'question_text' => 'What does Eloquent ORM provide in Laravel?',
                    'option_a' => 'Database migration system',
                    'option_b' => 'ActiveRecord implementation for database',
                    'option_c' => 'Query builder only',
                    'option_d' => 'Template engine',
                    'correct_answer' => 'B',
                    'points' => 1
                ],
                [
                    'question_text' => 'Which directory contains Laravel views?',
                    'option_a' => '/app',
                    'option_b' => '/config',
                    'option_c' => '/resources/views',
                    'option_d' => '/public',
                    'correct_answer' => 'C',
                    'points' => 1
                ],
                [
                    'question_text' => 'What is the default database system in Laravel?',
                    'option_a' => 'PostgreSQL',
                    'option_b' => 'MongoDB',
                    'option_c' => 'MySQL',
                    'option_d' => 'SQLite',
                    'correct_answer' => 'C',
                    'points' => 1
                ],
                [
                    'question_text' => 'Which command creates a new migration in Laravel?',
                    'option_a' => 'php artisan make:migration',
                    'option_b' => 'php artisan create:migration',
                    'option_c' => 'php artisan new:migration',
                    'option_d' => 'php artisan add:migration',
                    'correct_answer' => 'A',
                    'points' => 1
                ],
                [
                    'question_text' => 'What is the purpose of Laravel Middleware?',
                    'option_a' => 'Filter HTTP requests',
                    'option_b' => 'Handle database queries',
                    'option_c' => 'Manage frontend assets',
                    'option_d' => 'Create PDF files',
                    'correct_answer' => 'A',
                    'points' => 1
                ],
                [
                    'question_text' => 'Which file contains the database configuration in Laravel?',
                    'option_a' => '.env',
                    'option_b' => 'config/app.php',
                    'option_c' => 'config/database.php',
                    'option_d' => 'database/config.php',
                    'correct_answer' => 'C',
                    'points' => 1
                ],
                [
                    'question_text' => 'What is Laravel Blade?',
                    'option_a' => 'A database tool',
                    'option_b' => 'A templating engine',
                    'option_c' => 'A testing framework',
                    'option_d' => 'A package manager',
                    'correct_answer' => 'B',
                    'points' => 1
                ],
                [
                    'question_text' => 'Which artisan command lists all available commands?',
                    'option_a' => 'php artisan list',
                    'option_b' => 'php artisan commands',
                    'option_c' => 'php artisan show',
                    'option_d' => 'php artisan help',
                    'correct_answer' => 'A',
                    'points' => 1
                ]
            ];

            foreach ($laravelQuestions as $question) {
                Question::create(array_merge($question, ['quiz_id' => $laravelQuiz->id]));
            }

            $this->command->info('10 Laravel quiz questions seeded successfully!');
        } else {
            if (!$laravelQuiz) {
                $this->command->error('Laravel quiz not found. Please run QuizSeeder first.');
            } else {
                $this->command->info('Laravel quiz already has questions. Skipping...');
            }
        }
    }
}
