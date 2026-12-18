<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_branding', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('logo_path')->nullable();
        });

        DB::table('site_branding')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_branding');
    }
};
