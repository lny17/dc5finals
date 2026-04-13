<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('examination_id')->nullable()->after('quiz_id')->constrained()->onDelete('cascade');
            $table->foreignId('examination_attempt_id')->nullable()->after('quiz_attempt_id')->constrained()->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropForeign(['examination_id']);
            $table->dropForeign(['examination_attempt_id']);
            $table->dropColumn(['examination_id', 'examination_attempt_id']);
        });
    }
};
