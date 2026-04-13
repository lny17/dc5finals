<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'subject')) {
                $table->string('subject')->nullable()->after('difficulty');
            }
            if (!Schema::hasColumn('questions', 'topic')) {
                $table->string('topic')->nullable()->after('subject');
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'topic')) {
                $table->dropColumn('topic');
            }
            if (Schema::hasColumn('questions', 'subject')) {
                $table->dropColumn('subject');
            }
        });
    }
};
