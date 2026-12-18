<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_branding', function (Blueprint $table) {
            $table->string('display_name', 60)->default('RuangHadir');
            $table->boolean('show_logo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('site_branding', fn (Blueprint $table) => $table->dropColumn(['display_name', 'show_logo']));
    }
};
