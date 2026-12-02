<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DosenCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DosenCatalogSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_mengajukan_tiga_konten_admin_menyetujui_dan_edit_memerlukan_persetujuan_ulang(): void
    {
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $other = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $admin = User::factory()->create(['role'=>'admin', 'registration_status'=>'approved']);
        foreach (['program'=>'programs', 'proyek'=>'projects', 'mitra'=>'partners'] as $entity => $adminPath) {
            [$model, , , $titleField] = DosenCatalog::definition($entity);
            $url = '/dosen/kelola/' . $entity;
            $payload = [$titleField=>'Pengajuan Dosen', 'status'=>'Publish', 'submitted_by'=>$other->id, 'requires_admin_approval'=>false, 'approved_by'=>$admin->id];
            $this->actingAs($dosen)->get($url . '/create')->assertOk()->assertSee('Simpan Draft / Ajukan ke Admin');
            $this->post($url, $payload)->assertSessionHasNoErrors()->assertRedirect($url);
            $record = $model::latest('id')->firstOrFail();
            $this->assertSame('Draft', $record->status);
            $this->assertSame($dosen->id, $record->submitted_by);
            $this->assertTrue((bool) $record->requires_admin_approval);
            $this->assertNull($record->approved_by);
            $this->assertFalse($model::published()->whereKey($record->id)->exists());
            $this->get($url)->assertOk()->assertSee('Pengajuan Dosen');

            $this->actingAs($other)->get($url)->assertOk()->assertDontSee('Pengajuan Dosen');
            $this->get($url . '/' . $record->id . '/edit')->assertNotFound();
            $this->put($url . '/' . $record->id, $payload)->assertNotFound();
            $this->delete($url . '/' . $record->id)->assertNotFound();

            $this->actingAs($admin)->get('/admin/' . $adminPath)->assertOk()->assertSee('Pengajuan dosen');
            $this->get('/admin/' . $adminPath . '/' . $record->id . '/edit')->assertOk()->assertSee('Pengajuan dosen:');
            $this->put('/admin/' . $adminPath . '/' . $record->id, [$titleField=>'Pengajuan Dosen', 'status'=>'Publish'])->assertSessionHasNoErrors()->assertRedirect();
            $record->refresh();
            $this->assertSame('Publish', $record->status);
            $this->assertSame($admin->id, $record->approved_by);
            $this->assertNotNull($record->approved_at);
            $this->assertTrue($model::published()->whereKey($record->id)->exists());

            $this->actingAs($dosen)->put($url . '/' . $record->id, [$titleField=>'Pengajuan Diperbarui', 'status'=>'Publish'])->assertSessionHasNoErrors()->assertRedirect();
            $record->refresh();
            $this->assertSame('Draft', $record->status);
            $this->assertNull($record->approved_by);
            $this->assertNull($record->approved_at);
            $this->assertFalse($model::published()->whereKey($record->id)->exists());
            $this->delete($url . '/' . $record->id)->assertRedirect();
            $this->assertModelMissing($record);
        }
    }

    public function test_creator_tidak_dapat_menerbitkan_pengajuan_dosen_tetapi_konten_lama_tetap_normal(): void
    {
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $creator = User::factory()->create(['role'=>'content_creator', 'registration_status'=>'approved']);
        foreach (['program'=>'programs', 'proyek'=>'projects', 'mitra'=>'partners'] as $entity => $path) {
            [$model, , , $title] = DosenCatalog::definition($entity);
            $this->actingAs($dosen)->post('/dosen/kelola/' . $entity, [$title=>'Pengajuan Tertunda'])->assertRedirect();
            $record = $model::latest('id')->firstOrFail();
            $this->actingAs($creator)->get('/creator/' . $path . '/' . $record->id . '/edit')->assertOk()->assertDontSee('value="Publish"', false);
            $this->actingAs($creator)->put('/creator/' . $path . '/' . $record->id, [$title=>'Pengajuan Tertunda', 'status'=>'Publish', 'requires_admin_approval'=>false])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame('Draft', $record->fresh()->status);
            $this->assertNull($record->fresh()->approved_by);
            $this->post('/creator/' . $path, [$title=>'Konten Creator', 'status'=>'Publish'])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame('Publish', $model::where($title, 'Konten Creator')->firstOrFail()->status);
        }
    }

    public function test_dosen_tidak_memiliki_menu_atau_akses_crud_tim_meski_pengajuan_lama_miliknya(): void
    {
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $admin = User::factory()->create(['role'=>'admin', 'registration_status'=>'approved']);
        $this->actingAs($admin);
        $team = new \App\Models\Team;
        $team->forceFill(['nama'=>'Tim Pengajuan Lama', 'tipe'=>'Staff', 'status'=>'Publish', 'submitted_by'=>$dosen->id, 'requires_admin_approval'=>true])->save();

        $this->actingAs($dosen)->get('/dosen/kelola/program')->assertOk()->assertDontSee('Tim Saya')->assertDontSee('/dosen/kelola/tim');
        $this->get('/team-dosen')->assertOk()->assertSee('Tim Pengajuan Lama');
        $this->get('/dosen/kelola/tim')->assertNotFound();
        $this->get('/dosen/kelola/tim/create')->assertNotFound();
        $this->post('/dosen/kelola/tim', ['nama'=>'Tim Baru'])->assertNotFound();
        $this->get('/dosen/kelola/tim/' . $team->id . '/edit')->assertNotFound();
        $this->put('/dosen/kelola/tim/' . $team->id, ['nama'=>'Diubah Dosen'])->assertNotFound();
        $this->delete('/dosen/kelola/tim/' . $team->id)->assertNotFound();
        $this->post('/admin/teams', ['nama'=>'Tim Baru'])->assertForbidden();
        $this->put('/admin/teams/' . $team->id, ['nama'=>'Diubah Dosen'])->assertForbidden();
        $this->delete('/admin/teams/' . $team->id)->assertForbidden();
        $this->assertSame(1, \App\Models\Team::count());
        $this->assertSame('Tim Pengajuan Lama', $team->fresh()->nama);

        $this->actingAs($admin)->get('/admin/teams/' . $team->id . '/edit')->assertOk();
        $this->put('/admin/teams/' . $team->id, ['nama'=>'Diperbarui Admin', 'status'=>'Publish'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Diperbarui Admin', $team->fresh()->nama);
        $this->delete('/admin/teams/' . $team->id)->assertRedirect();
        $this->assertModelMissing($team);
    }

    public function test_validasi_unggahan_hak_akses_dan_data_tanpa_pemilik(): void
    {
        Storage::fake('public');
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $this->actingAs($dosen)->post('/dosen/kelola/program', [])->assertSessionHasErrors('judul');
        $this->post('/dosen/kelola/program', ['judul'=>'Program Dosen', 'thumbnail'=>UploadedFile::fake()->image('contoh.jpg')])->assertSessionHasNoErrors()->assertRedirect();
        $record = \App\Models\Program::latest('id')->firstOrFail();
        $path = $record->thumbnail_path;
        Storage::disk('public')->assertExists($path);
        $this->put('/dosen/kelola/program/' . $record->id, ['judul'=>'Program Dosen Baru'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($path, $record->fresh()->thumbnail_path);
        $legacy = \App\Models\Program::create(['judul'=>'Data Admin', 'status'=>'Draft']);
        $this->get('/dosen/kelola/program/' . $legacy->id . '/edit')->assertNotFound();
        $dosen->delete();
        $this->assertModelExists($record);
        $this->assertNull($record->fresh()->submitted_by);
        $creator = User::factory()->create(['role'=>'content_creator', 'registration_status'=>'approved']);
        $this->actingAs($creator)->put('/creator/programs/' . $record->id, ['judul'=>'Pengajuan Tanpa Akun', 'status'=>'Publish'])->assertRedirect();
        $this->assertSame('Draft', $record->fresh()->status);
        foreach (['admin', 'content_creator', 'ketua'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role, 'registration_status'=>'approved']))->get('/dosen/kelola/program')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role'=>'dosen', 'registration_status'=>'pending']))->get('/dosen/kelola/program')->assertRedirect();
    }
}
