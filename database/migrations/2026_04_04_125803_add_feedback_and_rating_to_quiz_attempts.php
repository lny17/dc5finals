<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->json('feedback')->nullable()->after('answers');
            $table->integer('rating')->nullable()->after('feedback');
            $table->timestamp('reviewed_at')->nullable()->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['feedback', 'rating', 'reviewed_at']);
        });
    }
};
