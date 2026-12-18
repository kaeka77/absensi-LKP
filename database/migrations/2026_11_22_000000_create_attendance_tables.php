<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('student')->index();
            $table->boolean('active')->default(true);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 24)->unique();
            $table->timestamps();
        });

        Schema::create('course_user', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->primary(['course_id', 'user_id']);
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->unique(['course_id', 'starts_at']);
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->unique(['meeting_id', 'user_id']);
            foreach (['in', 'out'] as $action) {
                $table->dateTime($action.'_at')->nullable();
                $table->decimal($action.'_latitude', 10, 7)->nullable();
                $table->decimal($action.'_longitude', 10, 7)->nullable();
                $table->decimal($action.'_accuracy', 12, 2)->nullable();
                $table->dateTime('corrected_'.$action.'_at')->nullable();
            }
            $table->string('excused_as', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained();
            $table->string('kind', 16);
            $table->text('reason');
            $table->dateTime('proposed_in_at')->nullable();
            $table->dateTime('proposed_out_at')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->dateTime('reviewed_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_requests');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('course_user');
        Schema::dropIfExists('courses');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};
