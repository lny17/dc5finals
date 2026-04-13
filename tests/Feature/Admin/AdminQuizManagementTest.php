<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQuizManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_quiz_with_manual_questions(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'super_admin',
        ]);

        $response = $this->actingAs($admin)->post('/admin/quizzes', [
            'subject_name' => 'Mathematics 101',
            'description' => 'Basic arithmetic quiz',
            'duration_minutes' => 60,
            'total_questions' => 1,
            'passing_score' => 1,
            'start_date' => now()->addHour()->toDateTimeString(),
            'end_date' => now()->addDay()->toDateTimeString(),
            'is_active' => true,
            'manual_questions' => [
                [
                    'type' => 'multiple_choice',
                    'text' => '2 + 2 = ?',
                    'options' => [
                        'a' => '3',
                        'b' => '4',
                        'c' => '5',
                        'd' => '6',
                    ],
                    'correctAnswer' => 'B',
                    'points' => 1,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Quiz created successfully.');

        $this->assertDatabaseHas('quizzes', [
            'title' => 'Mathematics 101',
            'duration_minutes' => 60,
            'total_questions' => 1,
            'passing_score' => 1,
        ]);

        $this->assertDatabaseHas('questions', [
            'question_text' => '2 + 2 = ?',
            'question_type' => 'multiple_choice',
            'correct_answer' => 'B',
        ]);
    }
}
