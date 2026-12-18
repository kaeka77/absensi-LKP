<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->json('weekly_schedule')->nullable();
            $table->date('weekly_schedule_through')->nullable();
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->date('recurring_date')->nullable();
            $table->boolean('recurring_override')->default(false);
            $table->unique(['course_id', 'recurring_date']);
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'recurring_date']);
            $table->dropColumn(['recurring_date', 'recurring_override']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['weekly_schedule', 'weekly_schedule_through']);
        });
    }
};
