<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\User;
use App\Services\KompetensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HkiParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_anggota_berdasarkan_akun_menerima_notifikasi_masuk_dss_dan_dapat_dihapus(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']);
        $owner = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        $member = User::factory()->create(['fullname' => 'Dosen Kedua', 'role' => 'dosen', 'registration_status' => 'approved']);
        $data = [
            'judul_sertifikat' => 'Smart Tbn', 'pencipta' => 'Universitas Telkom', 'jenis_sertifikat' => 'Merek',
            'submission_type' => 'member', 'user_id' => $owner->id, 'participants_present' => '1',
            'smartcity_contributors' => [$member->id], 'external_contributors' => 'Cortexa Muria, Nurhadi, Vivi Monita',
            'sdgs' => [9, 11], 'smart_city_pillars' => ['smart_environment', 'smart_people'],
        ];
        $this->actingAs($admin)->post('/admin/hki', $data)->assertSessionHasNoErrors()->assertRedirect();
        $hki = Hki::firstOrFail();
        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertTrue(Hki::forDosen($member)->whereKey($hki)->exists());
        $this->assertCount(1, app(KompetensiService::class)->kumpulkanData($member)['hki']);
        $this->get(route('admin.hki.show', $hki))->assertOk()->assertSee('Dosen Kedua')->assertSee('Cortexa Muria');
        $this->get(route('hki.show', $hki))->assertOk()->assertSee('Dosen Kedua')->assertSee('Vivi Monita')->assertSee('Smart Environment');
        $this->get(route('admin.hki.edit', $hki))->assertOk()->assertSee('smartcity_contributors[]', false)->assertSee('external_contributors')->assertDontSee('Data tambahan dari spreadsheet');
        $this->actingAs($member)->get('/dosen/hki')->assertOk()->assertSee('Smart Tbn');
        unset($data['smartcity_contributors']);
        $this->actingAs($admin)->put('/admin/hki/' . $hki->id, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse(Hki::forDosen($member)->whereKey($hki)->exists());
        $this->assertSame(0, $member->notifications()->count());
        $this->assertSame(3, User::count());
    }

    public function test_dosen_dapat_memilih_anggota_dan_pengguna_belum_disetujui_ditolak(): void
    {
        $owner = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        $member = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        $pending = User::factory()->create(['role' => 'dosen', 'registration_status' => 'pending']);
        $this->actingAs($owner)->post('/dosen/hki', ['judul_sertifikat' => 'Karya dosen bersama', 'participants_present' => '1', 'smartcity_contributors' => [$member->id]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, $member->notifications()->count());
        $this->assertCount(1, app(KompetensiService::class)->kumpulkanData($member)['hki']);
        $this->post('/dosen/hki', ['judul_sertifikat' => 'Karya anggota pending', 'smartcity_contributors' => [$pending->id]])->assertSessionHasErrors('smartcity_contributors.0');
        $draft = Hki::create(['judul_sertifikat' => 'Karya belum dipublikasi', 'submission_type' => 'non_member', 'status' => 'Draft']);
        $this->get(route('hki.show', $draft))->assertNotFound();
    }

    public function test_bidang_aktivitas_menggunakan_pilar_terpilih_dan_profil_akademik_dapat_diedit(): void
    {
        $activity = new AktivitasDosen(['bidang_smart_city' => 'smart_governance', 'smart_city_pillars' => ['smart_environment', 'smart_people']]);
        $this->assertSame('Smart Environment, Smart People', $activity->label_bidang);
        $activity->smart_city_pillars = [];
        $this->assertSame('-', $activity->label_bidang);
        $user = User::factory()->create(['fullname' => 'Dosen Satu', 'role' => 'dosen', 'registration_status' => 'approved']);
        $this->actingAs($user)->put(route('profil.dosen.update'), [
            'fullname' => 'Dosen Satu', 'email' => $user->email, 'jfa' => 'Lektor',
            'bidang_keahlian' => 'Transportasi cerdas', 'tanggung_jawab' => 'Koordinator riset',
            'mata_kuliah' => 'Sistem Informasi', 'linkedin_url' => 'https://www.linkedin.com/in/dosen-satu',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Lektor', $user->fresh()->jfa);
        $this->actingAs($user->fresh())->get(route('profil.dosen'))->assertOk()->assertSee('Koordinator riset')->assertSee('name="jfa"', false)->assertDontSee('Data tambahan dari spreadsheet');
        $this->get('/biografi-user/' . $user->id)->assertOk()->assertSee('Transportasi cerdas');
    }
}
