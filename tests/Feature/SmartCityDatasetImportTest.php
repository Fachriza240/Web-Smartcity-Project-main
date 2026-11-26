<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\Publication;
use App\Models\Team;
use App\Models\User;
use App\Services\DssHitungService;
use App\Services\SmartCityDatasetImporter;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SmartCityDatasetImportTest extends TestCase
{
    use RefreshDatabase;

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
        $this->assertSame(40, $counts['Dosen']);
        $this->assertSame(66, $counts['HKI']);
        $this->assertSame(133, $counts['Aktivitas']);
        $this->assertSame(10, $counts['Tim']);
        $this->assertSame(215, Publication::all()->sum(fn ($p) => count($p->dataset_payload['rows'])));
        $this->assertSame(22, User::whereNull('email')->count());
        $this->assertSame($counts, $importer->import($data));
        $this->assertSame(40, User::count());
        $this->assertTrue(Team::whereNull('foto_path')->exists());
        $this->assertTrue(Hki::whereNull('nomor_sertifikat')->exists());
        $this->assertTrue(AktivitasDosen::whereNull('peran')->exists());
        Notification::assertNothingSent();
        $this->seed(DssKriteriaSeeder::class);
        $this->assertSame(40, app(DssHitungService::class)->hitungSemua()['jumlah']);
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
}
