<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hkis', fn (Blueprint $table) => $table->text('external_contributors')->nullable());
        Schema::table('users', function (Blueprint $table) {
            foreach (['status_keanggotaan', 'jfa', 'bidang_keahlian', 'tanggung_jawab', 'mata_kuliah', 'linkedin_url', 'google_scholar_url'] as $field) {
                $table->text($field)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('hkis', fn (Blueprint $table) => $table->dropColumn('external_contributors'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['status_keanggotaan', 'jfa', 'bidang_keahlian', 'tanggung_jawab', 'mata_kuliah', 'linkedin_url', 'google_scholar_url']));
    }
};
