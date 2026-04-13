<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('=== CLEAN SEEDING START ===');

        $this->call(AdminUserSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(QuizSeeder::class);
        $this->call([
            ExaminationSeeder::class,
        ]);

        $this->command->info('=== SEEDING COMPLETE ===');
        $this->command->info('Users: OK | Quizzes: OK | Questions: OK | Examinations: OK');
    }
}
