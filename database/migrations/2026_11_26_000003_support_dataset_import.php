<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
        foreach (['users', 'publications', 'hkis', 'aktivitas_dosen', 'teams'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('dataset_key', 64)->nullable()->unique();
                $table->json('dataset_payload')->nullable();
            });
        }
        foreach (['publications', 'hkis'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->json('smartcity_contributors')->nullable();
            });
        }
        Schema::table('hkis', function (Blueprint $table) {
            $table->text('pencipta')->nullable()->change();
            $table->text('file_sertifikat')->nullable()->change();
        });
        Schema::table('publications', function (Blueprint $table) {
            $table->text('pdf_path')->nullable()->change();
        });
        Schema::table('teams', function (Blueprint $table) {
            $table->string('jabatan')->nullable()->change();
            $table->string('foto_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (['publications', 'hkis'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('smartcity_contributors'));
        }
        foreach (['users', 'publications', 'hkis', 'aktivitas_dosen', 'teams'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['dataset_key', 'dataset_payload']));
        }
    }
};
