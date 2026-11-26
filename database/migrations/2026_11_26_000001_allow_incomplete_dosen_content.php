<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->string('penulis')->nullable()->change();
            $table->unsignedSmallInteger('tahun')->nullable()->change();
            $table->text('abstrak')->nullable()->change();
            $table->enum('kategori', ['Jurnal', 'Conference', 'Buku', 'Paten', 'Laporan Penelitian'])->nullable()->change();
            $table->string('pdf_path')->nullable()->change();
        });
        Schema::table('hkis', function (Blueprint $table) {
            $table->string('nomor_sertifikat')->nullable()->change();
            $table->date('tgl_terbit')->nullable()->change();
            $table->enum('jenis_sertifikat', [
                'Hak Cipta',
                'Paten',
                'Paten Sederhana',
                'Merek',
                'Desain Industri',
                'Desain Tata Letak Sirkuit Terpadu',
                'Rahasia Dagang',
                'Varietas Tanaman',
            ])->nullable()->change();
            $table->string('pencipta')->nullable()->change();
        });
        Schema::table('aktivitas_dosen', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('jenis', 20)->nullable()->change();
            $table->unsignedSmallInteger('tahun')->nullable()->change();
            $table->string('peran', 20)->nullable()->change();
        });
    }
    public function down(): void
    {
        $columns = [
            'publications' => ['penulis', 'tahun', 'abstrak', 'kategori', 'pdf_path'],
            'hkis' => ['nomor_sertifikat', 'tgl_terbit', 'jenis_sertifikat', 'pencipta'],
            'aktivitas_dosen' => ['user_id', 'jenis', 'tahun', 'peran'],
        ];
        foreach ($columns as $name => $fields) {
            foreach ($fields as $field) {
                if (DB::table($name)->whereNull($field)->exists()) {
                    throw new RuntimeException("Lengkapi {$name}.{$field} sebelum rollback.");
                }
            }
        }
        Schema::table('publications', function (Blueprint $table) {
            $table->string('penulis')->nullable(false)->change();
            $table->unsignedSmallInteger('tahun')->nullable(false)->change();
            $table->text('abstrak')->nullable(false)->change();
            $table->enum('kategori', ['Jurnal', 'Conference', 'Buku', 'Paten', 'Laporan Penelitian'])->nullable(false)->change();
            $table->string('pdf_path')->nullable(false)->change();
        });
        Schema::table('hkis', function (Blueprint $table) {
            $table->string('nomor_sertifikat')->nullable(false)->change();
            $table->date('tgl_terbit')->nullable(false)->change();
            $table->enum('jenis_sertifikat', [
                'Hak Cipta',
                'Paten',
                'Paten Sederhana',
                'Merek',
                'Desain Industri',
                'Desain Tata Letak Sirkuit Terpadu',
                'Rahasia Dagang',
                'Varietas Tanaman',
            ])->nullable(false)->change();
            $table->string('pencipta')->nullable(false)->change();
        });
        Schema::table('aktivitas_dosen', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->string('jenis', 20)->nullable(false)->change();
            $table->unsignedSmallInteger('tahun')->nullable(false)->change();
            $table->string('peran', 20)->nullable(false)->change();
        });

    }
};
