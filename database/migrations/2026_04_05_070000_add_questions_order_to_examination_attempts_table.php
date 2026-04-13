<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('examination_attempts', function (Blueprint $table) {
            $table->json('questions_order')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('examination_attempts', function (Blueprint $table) {
            $table->dropColumn('questions_order');
        });
    }
};
?>

