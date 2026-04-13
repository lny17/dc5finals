<?php

namespace Database\Seeders;

use App\Models\Examination;
use App\Models\Question;
use Illuminate\Database\Seeder;

class ExaminationSeeder extends Seeder
{
    public function run(): void
    {
        $exam = Examination::updateOrCreate([
            'title' => 'Mixed Format Sample Examination',
        ], [
            'description' => 'A sample examination with multiple choice, true or false, and identification questions.',
            'duration_minutes' => 30,
            'total_questions' => 10,
            'passing_score' => 7,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(30),
            'max_attempts' => 3,
            'is_proctored' => false,
            'is_active' => true,
        ]);

        $questions = [
            // Multiple Choice Questions (4)
            $this->mcq('Which PHP framework powers this project?', 'Django', 'Laravel', 'Rails', 'Spring', 'B'),
            $this->mcq('Which file usually stores environment variables?', 'package.json', '.env', 'vite.config.js', 'README.md', 'B'),
            $this->mcq('Which SQL command reads records from a table?', 'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'A'),
            $this->mcq('What does MVC stand for?', 'Model View Controller', 'Multiple View Container', 'Main View Component', 'Model Variable Class', 'A'),

            // True/False Questions (3)
            $this->trueFalse('Vue can be used to build interactive frontend pages.', true),
            $this->trueFalse('CSS is primarily used to query databases.', false),
            $this->trueFalse('A primary key should uniquely identify a row.', true),

            // Identification Questions (3)
            $this->identification('What command starts the Laravel development server?', 'php artisan serve'),
            $this->identification('What markup language structures web pages?', 'HTML'),
            $this->identification('What database system is commonly paired with Laravel in many beginner projects?', 'MySQL'),
        ];

        $exam->questions()->delete();

        foreach ($questions as $question) {
            Question::create(array_merge($question, [
                'examination_id' => $exam->id,
                'points' => 1,
            ]));
        }

        $this->command->info('Examination created with ID: ' . $exam->id);
        $this->command->info('Added ' . count($questions) . ' mixed-format questions (10 total)');
        $this->command->info('  - 4 Multiple Choice Questions');
        $this->command->info('  - 3 True/False Questions');
        $this->command->info('  - 3 Identification Questions');
    }

    private function mcq(string $question, string $a, string $b, string $c, string $d, string $correct): array
    {
        return [
            'question_type' => 'multiple_choice',
            'question_text' => $question,
            'option_a' => $a,
            'option_b' => $b,
            'option_c' => $c,
            'option_d' => $d,
            'correct_answer' => $correct,
            'correct_text_answer' => null,
        ];
    }

    private function trueFalse(string $question, bool $answer): array
    {
        return [
            'question_type' => 'true_false',
            'question_text' => $question,
            'option_a' => 'True',
            'option_b' => 'False',
            'option_c' => '',
            'option_d' => '',
            'correct_answer' => $answer ? 'A' : 'B',
            'correct_text_answer' => null,
        ];
    }

    private function identification(string $question, string $answer): array
    {
        return [
            'question_type' => 'identification',
            'question_text' => $question,
            'option_a' => '',
            'option_b' => '',
            'option_c' => '',
            'option_d' => '',
            'correct_answer' => 'A',
            'correct_text_answer' => $answer,
        ];
    }
}
