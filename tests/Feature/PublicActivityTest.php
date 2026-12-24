<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_publik_dan_semua_role_hanya_melihat_aktivitas_publish(): void
    {
        $owner = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $member = User::factory()->create(['fullname'=>'Dosen Anggota Publik', 'role'=>'dosen', 'registration_status'=>'approved']);
        $published = AktivitasDosen::create(['judul'=>'Kegiatan Publik Smart City', 'user_id'=>$owner->id, 'jenis'=>'penelitian', 'tahun'=>now()->year, 'status'=>'Publish', 'smartcity_contributors'=>[$member->id], 'external_contributors'=>'Mahasiswa Publik', 'sdgs'=>[4], 'smart_city_pillars'=>['smart_people']]);
        $published->forceFill(['dataset_payload'=>['rows'=>[['Q'=>'Catatan internal yang tidak boleh tampil']]]])->save();
        $draft = AktivitasDosen::create(['judul'=>'Draft Tidak Boleh Tampil', 'user_id'=>$owner->id, 'status'=>'Draft']);
        foreach ([null, 'admin', 'dosen', 'content_creator', 'ketua'] as $role) {
            if ($role !== null) {
                $this->actingAs(User::factory()->create(['role'=>$role, 'registration_status'=>'approved']));
            }
            $this->get('/aktivitas')->assertOk()->assertSee('Kegiatan Publik Smart City')
                ->assertSee('Dosen Smart City yang terlibat')->assertSee('Dosen Anggota Publik')
                ->assertSee('Dosen non-Smart City / mahasiswa yang terlibat')->assertSee('Mahasiswa Publik')
                ->assertDontSee('Draft Tidak Boleh Tampil')->assertDontSee('Catatan internal yang tidak boleh tampil');
            $this->get('/aktivitas/' . $published->id)->assertOk()->assertSee('Dosen Anggota Publik')->assertSee('Mahasiswa Publik')->assertDontSee('Catatan internal yang tidak boleh tampil');
            $this->get('/aktivitas/' . $draft->id)->assertNotFound();
        }
    }

    public function test_filter_paginasi_data_kosong_dan_isian_tidak_lengkap(): void
    {
        $this->get('/aktivitas')->assertOk()->assertSee('Belum ada aktivitas yang ditampilkan');
        $minimal = AktivitasDosen::create(['judul'=>'Aktivitas hanya judul', 'status'=>'Publish']);
        $this->get('/aktivitas/' . $minimal->id)->assertOk()->assertSee('Aktivitas hanya judul');
        for ($i=0; $i<13; $i++) {
            AktivitasDosen::create(['judul'=>'Penelitian Lingkungan ' . $i, 'jenis'=>'penelitian', 'tahun'=>2025, 'status'=>'Publish']);
        }
        AktivitasDosen::create(['judul'=>'Pengabdian Masyarakat', 'jenis'=>'abdimas', 'tahun'=>2026, 'status'=>'Publish']);
        $this->get('/aktivitas?search=Lingkungan&jenis=penelitian&tahun=2025')->assertOk()
            ->assertViewHas('activities', fn ($items) => $items->total() === 13 && $items->count() === 12)
            ->assertDontSee('Pengabdian Masyarakat');
        $this->get('/aktivitas?search=Lingkungan&jenis=penelitian&tahun=2025&page=2')->assertOk()
            ->assertViewHas('activities', fn ($items) => $items->count() === 1);
        $this->get('/aktivitas?jenis=tidak-valid&tahun=99999&search[]=test')->assertOk();
        $this->get('/aktivitas/999999')->assertNotFound();
        $this->get('/aktivitas/bukan-angka')->assertNotFound();
    }

    public function test_akses_baca_publik_tidak_memberikan_hak_crud(): void
    {
        $owner = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $activity = AktivitasDosen::create(['judul'=>'Aktivitas Dosen Pemilik', 'status'=>'Publish', 'user_id'=>$owner->id]);
        $this->post('/aktivitas', ['judul'=>'Aktivitas Tanpa Izin'])->assertStatus(405);
        foreach (['content_creator', 'ketua', 'dosen'] as $role) {
            $actor = User::factory()->create(['role'=>$role, 'registration_status'=>'approved']);
            $this->actingAs($actor)->get('/aktivitas/' . $activity->id)->assertOk();
            $this->put('/admin/aktivitas-dosen/' . $activity->id, ['judul'=>'Perubahan Tanpa Izin'])->assertForbidden();
            $this->delete('/admin/aktivitas-dosen/' . $activity->id)->assertForbidden();
        }
        $this->assertSame('Aktivitas Dosen Pemilik', $activity->fresh()->judul);
        $this->actingAs($owner)->get('/dosen/aktivitas/' . $activity->id . '/edit')->assertOk();
        $this->actingAs(User::factory()->create(['role'=>'admin', 'registration_status'=>'approved']))->get('/admin/aktivitas-dosen/' . $activity->id . '/edit')->assertOk();
    }
}
