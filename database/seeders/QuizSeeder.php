<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $quizzes = [
            [
                'title' => 'Mixed Quiz 1 to 10',
                'description' => 'A 10-item mixed quiz with multiple choice, true or false, and identification questions.',
                'duration_minutes' => 15,
                'total_questions' => 10,
                'passing_score' => 7,
                'questions' => $this->getQuizQuestions(),
            ],
        ];

        foreach ($quizzes as $quizData) {
            $quiz = Quiz::updateOrCreate(
                ['title' => $quizData['title']],
                [
                    'description' => $quizData['description'],
                    'duration_minutes' => $quizData['duration_minutes'],
                    'total_questions' => $quizData['total_questions'],
                    'passing_score' => $quizData['passing_score'],
                    'start_date' => now()->subDay(),
                    'end_date' => now()->addDays(30),
                    'is_active' => true,
                ]
            );

            $quiz->questions()->delete();

            foreach ($quizData['questions'] as $question) {
                Question::create(array_merge($question, [
                    'quiz_id' => $quiz->id,
                    'points' => 1,
                ]));
            }

            $this->command->info($quiz->title . ' seeded with ' . count($quizData['questions']) . ' questions.');
            $this->command->info('  - 4 Multiple Choice Questions');
            $this->command->info('  - 3 True/False Questions');
            $this->command->info('  - 3 Identification Questions');
        }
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

    private function getQuizQuestions(): array
    {
        return [
            // Multiple Choice Questions (4)
            $this->mcq('What does HTML stand for?', 'Hyper Text Markup Language', 'High Transfer Machine Language', 'Hyperlink Text Management Language', 'Home Tool Markup Language', 'A'),
            $this->mcq('Which CSS property changes text color?', 'font-style', 'color', 'background-color', 'text-transform', 'B'),
            $this->mcq('Which JavaScript keyword declares a block-scoped variable?', 'var', 'const', 'int', 'define', 'B'),
            $this->mcq('Which Laravel command creates a controller?', 'php artisan make:controller', 'php artisan new:controller', 'php artisan build:controller', 'php artisan create:controller', 'A'),

            // True/False Questions (3)
            $this->trueFalse('CSS stands for Cascading Style Sheets.', true),
            $this->trueFalse('Laravel is a Python framework.', false),
            $this->trueFalse('JavaScript can be used to manipulate the DOM.', true),

            // Identification Questions (3)
            $this->identification('What language is primarily used to style web pages?', 'CSS'),
            $this->identification('What markup language structures web pages?', 'HTML'),
            $this->identification('What command starts the Laravel development server?', 'php artisan serve'),
        ];
    }
}
