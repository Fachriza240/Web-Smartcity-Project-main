<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', fn (Blueprint $table) => $table->longText('konten')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('news')->whereNull('konten')->exists()) {
            throw new RuntimeException('Lengkapi isi berita sebelum rollback.');
        }
        Schema::table('news', fn (Blueprint $table) => $table->longText('konten')->nullable(false)->change());
    }
};
