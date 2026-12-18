<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dateTime('break_starts_at')->nullable();
            $table->dateTime('break_ends_at')->nullable();
        });

        Schema::table('attendances', function (Blueprint $table) {
            foreach (['break', 'resume'] as $action) {
                $table->dateTime($action.'_at')->nullable();
                $table->decimal($action.'_latitude', 10, 7)->nullable();
                $table->decimal($action.'_longitude', 10, 7)->nullable();
                $table->decimal($action.'_accuracy', 12, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            foreach (['break', 'resume'] as $action) {
                $table->dropColumn([$action.'_at', $action.'_latitude', $action.'_longitude', $action.'_accuracy']);
            }
        });

        Schema::table('meetings', fn (Blueprint $table) => $table->dropColumn(['break_starts_at', 'break_ends_at']));
    }
};
