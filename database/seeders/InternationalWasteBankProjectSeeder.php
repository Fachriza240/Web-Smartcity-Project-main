<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\StatistikProyek;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InternationalWasteBankProjectSeeder extends Seeder
{
    public const TITLE = 'Digital Transformation of Community Waste Banks: Implementing Web-based System for Smart Recycling and Local Economic Empowerment';
    public const IMAGE = 'img/projects/simbasa-international-2026/workshop-youtube.jpg';

    public function run(): void
    {
        DB::transaction(function () {
            Project::firstOrCreate(['judul' => self::TITLE], [
                'deskripsi' => "Kolaborasi internasional Telkom University dan Coimbatore Institute of Technology (CIT), India, untuk mengembangkan SIMBASA, sistem bank sampah berbasis web yang mendukung smart recycling dan pemberdayaan ekonomi masyarakat. Program tahun 2026 ini menyasar Bank Sampah Al Hidayah di RW 02 Desa Sukapura, Dayeuhkolot, serta Bank Sampah Berseri di Baleendah, Kabupaten Bandung.\n\nTelkom University mengembangkan pengelolaan jadwal penimbangan, pencatatan setoran sampah dan konversinya menjadi nilai uang, informasi saldo individual, serta penarikan dana. CIT India berkolaborasi dalam pengujian aplikasi dan pengembangan modul AI untuk deteksi kecurangan dan anomali. Kegiatan yang diusulkan meliputi pengembangan sistem, pengujian, sosialisasi, dan pelatihan pengguna.\n\nDigitalisasi ini ditujukan untuk meningkatkan transparansi, efisiensi pencatatan, dan partisipasi masyarakat dalam ekonomi sirkular, sejalan dengan SDG 8, SDG 11, dan SDG 12.",
                'kategori' => 'Proyek Internasional',
                'partner' => 'Coimbatore Institute of Technology (CIT), India; Bank Sampah Al Hidayah; Bank Sampah Berseri',
                'tahun' => 2026,
                'thumbnail_path' => self::IMAGE,
                'gallery_paths' => [self::IMAGE],
                'status' => Project::STATUS_PUBLISH,
            ]);
            StatistikProyek::firstOrCreate([
                'tipe' => StatistikProyek::TIPE_INTERNASIONAL,
                'nama' => self::TITLE,
            ], ['urutan' => (int) StatistikProyek::where('tipe', StatistikProyek::TIPE_INTERNASIONAL)->max('urutan') + 1]);
        });
    }
}
