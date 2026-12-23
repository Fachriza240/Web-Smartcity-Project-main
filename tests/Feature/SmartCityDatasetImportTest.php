<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\News;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Project;
use App\Models\StatistikProyek;
use App\Models\Publication;
use App\Models\Team;
use App\Models\User;
use App\Services\DssHitungService;
use App\Services\SmartCityDatasetImporter;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartCityDatasetImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_catatan_administratif_dihapus_tanpa_menghapus_anggota(): void
    {
        $row = \App\Support\DatasetNotes::cleanRow('Aktivitas', [
            'K' => 'Periode sumber 2026 · Skema di CV: PKDN · Ketua tim Dr. Budi Santoso · Sumber: CV.pdf',
            'Q' => 'Anggota tim sesuai sumber: Sari Dewi; Bima Pratama; Sumber: CV.pdf',
        ]);
        $this->assertNull($row['K']);
        $this->assertStringContainsString('Sari Dewi', $row['Q']);
        $this->assertStringContainsString('Bima Pratama', $row['Q']);
        $this->assertStringContainsString('Dr. Budi Santoso', $row['Q']);
        $this->assertStringNotContainsString('CV', $row['Q']);
        $this->assertNull(\App\Support\DatasetNotes::participants('Sumber SINTA Garuda; Prosiding Internasional; Penulis pendamping.'));
        $this->assertSame('Yasinta Rizki Amalia', \App\Support\DatasetNotes::participants('Yasinta Rizki Amalia'));
        $this->assertSame('Sari Dewi, Bima Pratama', \App\Support\DatasetNotes::participants('No. permohonan EC00202248259 · Daftar inventor pada gambar terpotong: Sari Dewi, Bima Pratama. Perlu daftar lengkap.'));
        $this->assertSame('Topik: literasi digital.', \App\Support\DatasetNotes::description('Skema dana internal; Topik: literasi digital.'));
    }

    public function test_impor_tambahan_mempertahankan_data_manual_dan_melengkapi_kolom_kosong(): void
    {
        Notification::fake();
        $data = [
            'Dosen' => [['_row' => 6, 'A' => 'Dosen Satu', 'B' => null, 'F' => 'Bio sumber']],
            'Aktivitas' => [['_row' => 6, 'A' => 'Dosen Satu', 'C' => 'Riset awal', 'D' => 'Penelitian', 'E' => '2026', 'K' => 'Sumber: CV.pdf', 'Q' => 'Anggota Sumber']],
        ];
        $importer = app(SmartCityDatasetImporter::class);
        $importer->import($data);
        $user = User::firstOrFail();
        $user->update(['bio' => 'Bio manual']);
        $passwordBefore = $user->getRawOriginal('password');
        $loginBefore = $user->skip_login_confirmation;
        $data['Dosen'][0]['B'] = 'satu@telkomuniversity.ac.id';
        $activity = AktivitasDosen::firstOrFail();
        $activity->update(['judul' => 'Judul manual', 'status' => 'Draft', 'external_contributors' => 'Anggota Lama', 'keterangan' => 'Skema di CV: PKDN']);
        $data['Aktivitas'][0]['I'] = 'Mitra Baru';
        $data['Aktivitas'][0]['Q'] = 'Bima Pratama';
        $data['Aktivitas'][] = ['_row' => 7, 'A' => 'Dosen Satu', 'C' => 'Riset tambahan', 'D' => 'Penelitian', 'E' => '2026'];
        $importer->import($data, preserveExisting: true);
        $importer->import($data, preserveExisting: true);
        $this->assertSame('Bio manual', $user->fresh()->bio);
        $this->assertSame('satu@telkomuniversity.ac.id', $user->fresh()->email);
        $this->assertSame($passwordBefore, $user->fresh()->getRawOriginal('password'));
        $this->assertSame($loginBefore, $user->fresh()->skip_login_confirmation);
        $this->assertSame('Judul manual', $activity->fresh()->judul);
        $this->assertSame('Draft', $activity->fresh()->status);
        $this->assertSame('Mitra Baru', $activity->fresh()->mitra);
        $this->assertNull($activity->fresh()->keterangan);
        $this->assertStringContainsString('Anggota Lama', $activity->fresh()->external_contributors);
        $this->assertSame(1, substr_count($activity->fresh()->external_contributors, 'Bima Pratama'));
        $this->assertSame(2, AktivitasDosen::count());
        $this->assertStringNotContainsString('CV.pdf', json_encode($activity->fresh()->dataset_payload));
    }

    public function test_cleanup_hanya_menghapus_tim_contoh_yang_cocok_dengan_seeder(): void
    {
        Notification::fake();
        $this->seed(DssKriteriaSeeder::class);
        $example = Team::create(['nama' => 'Budi Santoso', 'jabatan' => 'Ketua Tim Riset', 'bidang' => 'Internet of Things', 'tipe' => 'Staff', 'status' => 'Publish', 'email' => 'budi.santoso@smartcity.ac.id', 'urutan' => 1]);
        $real = Team::create(['nama' => 'Budi Santoso', 'jabatan' => 'Staf asli', 'tipe' => 'Staff', 'status' => 'Publish', 'urutan' => 2]);
        $publication = Publication::create(['judul' => 'Dokumen asli', 'pdf_path' => 'publications/pdf/contoh-dokumen-asli.pdf', 'status' => 'Publish']);
        $this->artisan('smartcity:import-dataset', ['--apply' => true, '--cleanup-demo' => true])->assertSuccessful();
        $this->assertModelMissing($example);
        $this->assertModelExists($real);
        $this->assertModelExists($publication);
    }

    public function test_dataset_lengkap_tersimpan_dan_impor_ulang_tidak_menggandakan(): void
    {
        Notification::fake();
        $data = json_decode(file_get_contents(database_path('seeders/data/smartcity_dataset.json')), true);
        $importer = app(SmartCityDatasetImporter::class);
        $counts = $importer->import($data);
        $this->assertSame(41, $counts['Dosen']);
        $this->assertSame(81, $counts['HKI']);
        $this->assertSame(133, $counts['Aktivitas']);
        $this->assertSame(13, $counts['Tim']);
        $this->assertSame(247, Publication::all()->sum(fn ($p) => count($p->dataset_payload['rows'])));
        $this->assertSame(15, User::whereNull('email')->count());
        $this->assertSame(2, $counts['Berita']);
        $this->assertSame(1, $counts['Program']);
        $this->assertSame(3, $counts['Proyek']);
        $this->assertSame(4, $counts['Mitra']);
        $this->assertSame(3, $counts['Statistik Proyek']);
        $this->assertSame($counts, $importer->import($data));
        $this->assertSame(41, User::count());
        $this->assertTrue(Team::whereNull('foto_path')->exists());
        $this->assertTrue(Hki::whereNull('nomor_sertifikat')->exists());
        $this->assertTrue(AktivitasDosen::whereNull('peran')->exists());
        Notification::assertNothingSent();
        $this->seed(DssKriteriaSeeder::class);
        $this->assertSame(41, app(DssHitungService::class)->hitungSemua()['jumlah']);
        $before = app(DssHitungService::class)->dosenYangDinilai()->count();
        Publication::create(['judul' => 'Karya mahasiswa luar Smart City', 'submission_type' => 'non_member', 'recommended_by' => 'Mahasiswa Luar', 'status' => 'Publish']);
        $this->assertSame($before, app(DssHitungService::class)->dosenYangDinilai()->count());
        $admin = User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']);
        foreach (['/admin/publications', '/admin/hki', '/admin/aktivitas-dosen', '/admin/teams', '/admin/dss/peta-kompetensi'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->get('/publications/' . Publication::first()->id)->assertOk();
        $this->get('/team-user')->assertOk();
        $this->get('/biografi-user/' . User::where('role', 'dosen')->first()->id)->assertOk();
    }

    public function test_pelengkapan_email_tidak_membuat_akun_ganda_atau_mereset_password_aktif(): void
    {
        $importer = app(SmartCityDatasetImporter::class);
        $old = ['Dosen' => [['_row'=>6, 'A'=>'Dosen Baru', 'B'=>null], ['_row'=>7, 'A'=>'Dosen Aktif', 'B'=>'aktif@telkomuniversity.ac.id']]];
        $importer->import($old);
        $existing = User::where('email', 'aktif@telkomuniversity.ac.id')->firstOrFail();
        $existing->password = 'PasswordPribadi123!!';
        $existing->save();
        $hash = $existing->password;
        $old['Dosen'][0]['B'] = 'baru@telkomuniversity.ac.id';
        $importer->import($old);
        $this->assertSame(2, User::count());
        $new = User::where('email', 'baru@telkomuniversity.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('Aa123456!!', $new->password));
        $this->assertTrue($new->skip_login_confirmation);
        $this->assertSame($hash, $existing->fresh()->password);
        $new->password = 'PasswordBaruPribadi123!!';
        $new->save();
        $hash = $new->password;
        $importer->import($old);
        $this->assertSame($hash, $new->fresh()->password);
    }

    public function test_statistik_dan_produk_baru_tidak_ganda_dan_tidak_mengubah_data_manual(): void
    {
        $existing = StatistikProyek::create(['tipe'=>'produk', 'nama'=>'Produk Inti', 'urutan'=>9]);
        $manual = StatistikProyek::create(['tipe'=>'nasional', 'nama'=>'Proyek Manual', 'urutan'=>7]);
        $data = ['Statistik Proyek'=>[['_row'=>7, 'A'=>'Produk Unggulan', 'B'=>'Produk Inti', 'C'=>'1']]];
        $importer = app(SmartCityDatasetImporter::class);
        $importer->import($data);
        $importer->import($data);
        $this->assertSame(2, StatistikProyek::count());
        $this->assertSame(1, $existing->fresh()->urutan);
        $this->assertSame(7, $manual->fresh()->urutan);
        $this->assertSame(sha1('Statistik Proyek:7'), $existing->fresh()->dataset_key);
        $snapshot = json_decode(file_get_contents(database_path('seeders/data/smartcity_dataset.json')), true);
        $importer->import(['Dosen'=>$snapshot['Dosen'], 'Proyek'=>$snapshot['Proyek']]);
        $this->assertTrue(Project::where('judul', 'PranataPraja Inti - Platform Tata Kelola Data Instansi')->where('status', 'Publish')->exists());
        $this->assertTrue(Project::where('judul', 'PranataPraja Waspada - Portal GRC dan SPIP')->where('status', 'Publish')->exists());
        $dosen = User::where('email', 'prambudia@telkomuniversity.ac.id')->firstOrFail();
        $this->assertSame('22750002', $dosen->nip);
        $this->assertNotNull($dosen->foto);
    }

    public function test_konten_baru_dan_aset_tersedia_tanpa_catatan_internal(): void
    {
        Storage::fake('public');
        $manual = Program::create(['judul'=>'Program manual tetap ada', 'status'=>'Draft']);
        $data = json_decode(file_get_contents(database_path('seeders/data/smartcity_dataset.json')), true);
        $data['Berita'][0]['F'] = 'Catatan internal rahasia';
        $data['Program'][0]['F'] = 'Sumber dan catatan internal';
        $data['Proyek'][0]['J'] = 'Catatan tim internal';
        $data['Publikasi'][0]['R'] = 'Sumber profil publik SINTA, perlu konfirmasi';
        $data['HKI'][0]['O'] = 'Sumber: CV, catatan verifikasi';
        $data['Aktivitas'][0]['Q'] = 'Sumber: CV';
        $data['Aktivitas'][0]['K'] = 'Sumber: CV, perlu konfirmasi';
        $importer = app(SmartCityDatasetImporter::class);
        $counts = $importer->import($data);
        $this->assertSame($counts, $importer->import($data));
        $this->assertModelExists($manual);
        $this->assertSame('Draft', $manual->fresh()->status);
        $news = News::whereNotNull('dataset_key')->firstOrFail();
        $this->assertSame('Publish', $news->status);
        $this->assertNotEmpty($news->slug);
        $this->assertArrayNotHasKey('F', $news->dataset_payload['rows']['6']);
        $this->assertArrayNotHasKey('F', Program::whereNotNull('dataset_key')->firstOrFail()->dataset_payload['rows']['6']);
        $project = Project::whereNotNull('dataset_key')->firstOrFail();
        $this->assertArrayNotHasKey('J', $project->dataset_payload['rows']['6']);
        $this->assertCount(3, $project->gallery_paths);
        $this->assertCount(4, Partner::whereNotNull('dataset_key')->get());
        $this->assertSame('Nurhayati, Ahmed J. A. Al-Gburi', Publication::where('dataset_key', sha1('Publikasi:6'))->firstOrFail()->external_contributors);
        $this->assertNull(Hki::where('dataset_key', sha1('HKI:6'))->firstOrFail()->external_contributors);
        $this->assertNull(AktivitasDosen::where('dataset_key', sha1('Aktivitas:6'))->firstOrFail()->keterangan);
        foreach (array_merge([$news->thumbnail_path, $project->thumbnail_path, $project->dokumen_path], $project->gallery_paths) as $path) {
            $this->assertStringStartsWith('dataset/files/', $path);
            Storage::disk('public')->assertExists($path);
            $this->assertSame(file_get_contents(database_path('seeders/data/assets/' . basename($path))), Storage::disk('public')->get($path));
        }
        $this->get('/news/' . $news->slug)->assertOk()->assertDontSee('Catatan internal rahasia');
        $this->get('/program-user')->assertOk()->assertSee('Rencana Strategis dan Roadmap');
        $this->get('/project-user')->assertOk()->assertSee('Survei Pengukuran Indikator');
        $this->get('/mitra-user')->assertOk()->assertSee('IKAPI Jabar');
    }
}
