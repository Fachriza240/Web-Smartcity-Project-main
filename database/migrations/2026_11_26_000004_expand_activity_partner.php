<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aktivitas_dosen', fn (Blueprint $table) => $table->text('mitra')->nullable()->change());
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('aktivitas_dosen')->whereRaw('LENGTH(mitra) > 150')->exists()) {
            throw new RuntimeException('Pendekkan nama mitra sebelum rollback.');
        }
        Schema::table('aktivitas_dosen', fn (Blueprint $table) => $table->string('mitra', 150)->nullable()->change());
    }
};
