<?php

namespace Tests\Feature\Admin;

use App\Models\Examination;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shares_recent_quizzes_and_examinations(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'content_admin',
        ]);

        $quiz = Quiz::create([
            'title' => 'Newest Quiz',
            'description' => 'Dashboard quiz',
            'duration_minutes' => 45,
            'total_questions' => 10,
            'passing_score' => 6,
            'start_date' => now()->addHour(),
            'end_date' => now()->addDay(),
            'is_active' => true,
        ]);

        $exam = Examination::create([
            'title' => 'Newest Examination',
            'description' => 'Dashboard examination',
            'duration_minutes' => 60,
            'total_questions' => 20,
            'passing_score' => 12,
            'start_date' => now()->addHour(),
            'end_date' => now()->addDay(),
            'max_attempts' => 1,
            'is_proctored' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->has('recentQuizzes', 1)
            ->where('recentQuizzes.0.id', $quiz->id)
            ->where('recentQuizzes.0.title', 'Newest Quiz')
            ->has('recentExaminations', 1)
            ->where('recentExaminations.0.id', $exam->id)
            ->where('recentExaminations.0.title', 'Newest Examination'));
    }
}
