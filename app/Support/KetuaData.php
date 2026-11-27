<?php

namespace App\Support;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\News;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Models\StatistikProyek;
use App\Models\Team;
use App\Models\User;

class KetuaData
{
    public static function definitions(): array
    {
        return [
            'dosen' => [User::class, 'Dosen Smart City', 'fullname', ['fullname'=>'Nama', 'email'=>'Email', 'nip'=>'NIP', 'prodi'=>'Program studi', 'fakultas'=>'Fakultas', 'bidang_penelitian'=>'Bidang penelitian', 'bio'=>'Biografi', 'status_keanggotaan'=>'Status keanggotaan', 'jfa'=>'JFA', 'bidang_keahlian'=>'Bidang keahlian', 'tanggung_jawab'=>'Tanggung jawab', 'mata_kuliah'=>'Mata kuliah', 'linkedin_url'=>'LinkedIn', 'google_scholar_url'=>'Google Scholar', 'foto'=>'Foto']],
            'program' => [Program::class, 'Program', 'judul', ['judul'=>'Judul', 'status'=>'Status', 'urutan'=>'Urutan', 'deskripsi'=>'Deskripsi', 'thumbnail_path'=>'Thumbnail']],
            'proyek' => [Project::class, 'Proyek', 'judul', ['judul'=>'Judul', 'status'=>'Status', 'tahun'=>'Tahun', 'kategori'=>'Kategori', 'partner'=>'Mitra', 'deskripsi'=>'Deskripsi', 'thumbnail_path'=>'Thumbnail', 'gallery_paths'=>'Galeri', 'dokumen_path'=>'Dokumen']],
            'publikasi' => [Publication::class, 'Publikasi', 'judul', ['judul'=>'Judul', 'status'=>'Status', 'tahun'=>'Tahun', 'kategori'=>'Kategori', 'penulis'=>'Penulis', 'penerbit'=>'Penerbit', 'doi'=>'DOI', 'abstrak'=>'Abstrak', 'sdgs'=>'SDG', 'smart_city_pillars'=>'Pilar Smart City', 'pdf_path'=>'Dokumen', 'thumbnail_path'=>'Thumbnail']],
            'hki' => [Hki::class, 'HKI', 'judul_sertifikat', ['judul_sertifikat'=>'Judul', 'status'=>'Status', 'nomor_sertifikat'=>'Nomor sertifikat', 'tgl_terbit'=>'Tanggal terbit', 'jenis_sertifikat'=>'Jenis', 'pencipta'=>'Pencipta / pemegang hak', 'sdgs'=>'SDG', 'smart_city_pillars'=>'Pilar Smart City', 'file_sertifikat'=>'Sertifikat']],
            'aktivitas' => [AktivitasDosen::class, 'Aktivitas Dosen', 'judul', ['judul'=>'Judul', 'status'=>'Status', 'tahun'=>'Tahun', 'label_jenis'=>'Jenis', 'skala'=>'Skala', 'peran'=>'Peran', 'sub_jenis'=>'Subjenis', 'mitra'=>'Mitra', 'berkelanjutan'=>'Berkelanjutan', 'keterangan'=>'Keterangan', 'sdgs'=>'SDG', 'smart_city_pillars'=>'Pilar Smart City']],
            'berita' => [News::class, 'Berita', 'judul', ['judul'=>'Judul', 'status'=>'Status', 'kategori'=>'Kategori', 'published_at'=>'Tanggal publikasi', 'konten'=>'Isi berita', 'thumbnail_path'=>'Thumbnail']],
            'tim' => [Team::class, 'Tim', 'nama', ['nama'=>'Nama', 'tipe'=>'Tipe', 'status'=>'Status', 'jabatan'=>'Jabatan', 'bidang'=>'Bidang', 'email'=>'Email', 'telepon'=>'Telepon', 'linkedin'=>'LinkedIn', 'instagram'=>'Instagram', 'github'=>'GitHub', 'foto_path'=>'Foto']],
            'mitra' => [Partner::class, 'Mitra', 'nama', ['nama'=>'Nama', 'status'=>'Status', 'website'=>'Website', 'deskripsi'=>'Deskripsi', 'logo_path'=>'Logo']],
            'statistik-proyek' => [StatistikProyek::class, 'Statistik Proyek', 'nama', ['nama'=>'Nama', 'tipe'=>'Tipe', 'urutan'=>'Urutan']],
        ];
    }

    public static function definition(string $entity): array
    {
        abort_unless(isset(self::definitions()[$entity]), 404);
        return self::definitions()[$entity];
    }

    public static function query(string $entity)
    {
        [$model] = self::definition($entity);
        return $model::query()->when($entity === 'dosen', fn ($query) => $query->where('role', 'dosen'));
    }

    public static function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') { return '-'; }
        if ($value instanceof \DateTimeInterface) { return $value->format('d M Y'); }
        if (is_bool($value)) { return $value ? 'Ya' : 'Tidak'; }
        if (is_array($value)) {
            return collect($value)->map(fn ($item) => match ($field) {
                'sdgs' => 'SDG ' . $item . ' · ' . config('sdg.' . $item),
                'smart_city_pillars' => config('dss.bidang_smart_city.' . $item . '.label', $item),
                default => (string) $item,
            })->implode(', ') ?: '-';
        }
        return (string) $value;
    }
}
