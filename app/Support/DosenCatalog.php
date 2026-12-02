<?php

namespace App\Support;

use App\Http\Controllers\Admin;
use App\Models\{Program, Project, Partner};

class DosenCatalog
{
    public static function definition(string $entity): array
    {
        $definitions = [
            'program' => [Program::class, Admin\ProgramController::class, 'Program', 'judul', [
                'judul'=>['Judul', 'text'], 'deskripsi'=>['Deskripsi', 'textarea'],
                'thumbnail'=>['Thumbnail', 'file'], 'urutan'=>['Urutan', 'number'],
            ], ['thumbnail_path'=>['thumbnail', 'programs/thumbnails']]],
            'proyek' => [Project::class, Admin\ProjectController::class, 'Proyek', 'judul', [
                'judul'=>['Judul', 'text'], 'deskripsi'=>['Deskripsi', 'textarea'],
                'kategori'=>['Kategori', 'text'], 'partner'=>['Mitra', 'text'], 'tahun'=>['Tahun', 'number'],
                'thumbnail'=>['Thumbnail', 'file'], 'gallery'=>['Galeri', 'multiple'], 'dokumen'=>['Dokumen', 'file'],
            ], ['thumbnail_path'=>['thumbnail', 'projects/thumbnails'], 'gallery_paths'=>['gallery', 'projects/gallery'], 'dokumen_path'=>['dokumen', 'projects/documents']]],
            'mitra' => [Partner::class, Admin\PartnerController::class, 'Mitra', 'nama', [
                'nama'=>['Nama mitra', 'text'], 'deskripsi'=>['Deskripsi', 'textarea'],
                'website'=>['Website', 'url'], 'logo'=>['Logo', 'file'], 'urutan'=>['Urutan', 'number'],
            ], ['logo_path'=>['logo', 'partners/logos']]],
        ];
        abort_unless(isset($definitions[$entity]), 404);
        return $definitions[$entity];
    }
}
