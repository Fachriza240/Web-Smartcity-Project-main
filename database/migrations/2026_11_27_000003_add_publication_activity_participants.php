<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aktivitas_dosen', fn (Blueprint $table) => $table->json('smartcity_contributors')->nullable());
        foreach (['publications', 'aktivitas_dosen'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->text('external_contributors')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['publications', 'aktivitas_dosen'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('external_contributors'));
        }
        Schema::table('aktivitas_dosen', fn (Blueprint $table) => $table->dropColumn('smartcity_contributors'));
    }
};
