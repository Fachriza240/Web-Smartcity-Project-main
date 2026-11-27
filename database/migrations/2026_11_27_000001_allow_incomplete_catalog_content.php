<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['programs', 'projects'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->text('deskripsi')->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (['programs', 'projects'] as $name) {
            if (DB::table($name)->whereNull('deskripsi')->exists()) {
                throw new RuntimeException("Lengkapi {$name}.deskripsi sebelum rollback.");
            }
        }
        foreach (['programs', 'projects'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->text('deskripsi')->nullable(false)->change());
        }
    }
};
