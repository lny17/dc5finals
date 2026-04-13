<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->timestamp('reopened_at')->nullable()->after('end_date');
        });

        Schema::table('examinations', function (Blueprint $table) {
            $table->timestamp('reopened_at')->nullable()->after('end_date');
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('reopened_at');
        });

        Schema::table('examinations', function (Blueprint $table) {
            $table->dropColumn('reopened_at');
        });
    }
};
