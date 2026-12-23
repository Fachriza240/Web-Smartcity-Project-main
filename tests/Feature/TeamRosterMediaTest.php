<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Services\SmartCityDatasetImporter;
use App\Support\DatasetFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamRosterMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tim_kosong_dan_profil_kosong_tidak_menampilkan_data_dummy(): void
    {
        $this->get('/team-user')->assertOk()->assertSee('Data belum tersedia')
            ->assertDontSee('Tempor Incididunt')->assertDontSee('Labore Et Dolore')->assertDontSee('Lorem Ipsum');
        $this->get('/biografi-user')->assertOk()->assertSee('Profil belum tersedia')->assertDontSee('Lorem Ipsum');
    }

    public function test_foto_drive_dipaketkan_tanpa_menimpa_foto_upload_manual(): void
    {
        Storage::fake('public');
        $url = 'https://drive.google.com/file/d/16by4RYK9MWnaaWCvZGWDSW186QTHlPvo/view?usp=sharing';
        $manifest = json_decode(file_get_contents(database_path('seeders/data/dataset_files.json')), true);
        $team = Team::create(['nama'=>'Jannah Kurniawati', 'tipe'=>'Intern', 'status'=>'Publish', 'urutan'=>1, 'foto_path'=>$url]);
        $team->forceFill(['dataset_key'=>sha1('Tim:9')])->save();
        $data = ['Tim'=>[['_row'=>9, 'A'=>'Jannah Kurniawati', 'B'=>'Intern', 'E'=>$url]]];
        app(SmartCityDatasetImporter::class)->import($data, preserveExisting: true);
        $this->assertSame($manifest[$url], $team->fresh()->foto_path);
        Storage::disk('public')->assertExists($manifest[$url]);
        $this->get('/team-user')->assertOk()->assertSee(asset('storage/'.$manifest[$url]), false)->assertDontSee('drive.google.com');
        $this->assertNull(DatasetFile::imageUrl('https://drive.google.com/drive/folders/unresolved'));
        $this->assertNull(DatasetFile::imageUrl('missing/photo.jpg'));
        $team->update(['foto_path'=>'teams/manual.jpg']);
        app(SmartCityDatasetImporter::class)->import($data, preserveExisting: true);
        $this->assertSame('teams/manual.jpg', $team->fresh()->foto_path);
    }

    public function test_arsip_hanya_menonaktifkan_baris_impor_lama_yang_cocok(): void
    {
        $old = Team::create(['nama'=>'Salam Muhammad Thoriq', 'tipe'=>'Intern', 'status'=>'Publish', 'urutan'=>1]);
        $old->forceFill(['dataset_key'=>sha1('Tim:13')])->save();
        $manual = Team::create(['nama'=>'Salam Muhammad Thoriq', 'tipe'=>'Intern', 'status'=>'Publish', 'urutan'=>2]);
        $migration = require database_path('migrations/2026_12_23_000001_archive_superseded_imported_team_members.php');
        $migration->up();
        $this->assertSame('Draft', $old->fresh()->status);
        $this->assertSame('Publish', $manual->fresh()->status);
        $this->assertSame(2, Team::count());
        $migration->up();
        $this->assertSame(2, Team::count());
    }
}
