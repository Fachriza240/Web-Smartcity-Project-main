<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KontenJudulSajaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dss_menghitung_data_tersedia_meski_kolom_lain_kosong(): void
    {
        $user = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        $publication = \App\Models\Publication::create([
            'judul' => 'Publikasi belum lengkap',
            'user_id' => $user->id,
            'submission_type' => 'member',
            'kategori' => 'Jurnal',
            'smart_city_pillars' => ['smart_environment'],
            'sdgs' => [13],
            'status' => 'Publish',
        ]);
        \App\Models\Hki::create([
            'judul_sertifikat' => 'HKI belum lengkap',
            'user_id' => $user->id,
            'submission_type' => 'member',
            'jenis_sertifikat' => 'Hak Cipta',
            'status' => 'Publish',
        ]);
        \App\Models\AktivitasDosen::create([
            'judul' => 'Aktivitas belum lengkap',
            'user_id' => $user->id,
            'jenis' => 'penelitian',
            'skala' => 'nasional',
            'peran' => null,
            'smart_city_pillars' => ['smart_people'],
            'status' => 'Publish',
        ]);
        $service = app(\App\Services\KompetensiService::class);
        $data = $service->kumpulkanData($user);
        $this->assertCount(1, $data['publikasi']);
        $this->assertCount(1, $data['hki']);
        $this->assertCount(1, $data['aktivitas']);
        $hasil = $service->analisis($user);
        $this->assertGreaterThan(0, $hasil['rincian']['C1']['publikasi']);
        $this->assertGreaterThan(0, $hasil['poin']['C3']);
        $this->assertSame(0.0, $hasil['rincian']['C1']['penelitian']);
        $this->assertSame(2, $hasil['kompetensi']['dokumen_cocok']);
        $this->assertSame([13], $hasil['kompetensi']['sdgs']);
        $publication->update(['tahun' => \App\Models\AktivitasDosen::tahunMulai() - 1]);
        $this->assertCount(0, $service->kumpulkanData($user)['publikasi']);
    }

    public function test_admin_dan_dosen_dapat_menyimpan_judul_saja(): void
    {
        Notification::fake();
        foreach (['admin', 'dosen'] as $role) {
            $user = User::factory()->create(['role' => $role, 'registration_status' => 'approved']);
            $this->actingAs($user);
            $prefix = $role === 'admin' ? '/admin' : '/dosen';
            foreach ([
                ['publications', 'publikasi', 'publications', 'judul'],
                ['hki', 'hki', 'hkis', 'judul_sertifikat'],
                ['aktivitas-dosen', 'aktivitas', 'aktivitas_dosen', 'judul'],
            ] as [$admin, $dosen, $table, $field]) {
                $url = $prefix . '/' . ($role === 'admin' ? $admin : $dosen);
                $judul = "Judul uji {$role} {$table}";
                $this->post($url, [$field => $judul])->assertSessionHasNoErrors()->assertRedirect();
                $this->assertDatabaseHas($table, [$field => $judul]);
                $this->get($url)->assertOk();
                $record = \Illuminate\Support\Facades\DB::table($table)->where($field, $judul)->first();
                $this->get($url . '/' . $record->id . '/edit')->assertOk()
                    ->assertSee('Hanya judul yang wajib diisi');
                $this->put($url . '/' . $record->id, [$field => $judul . ' diperbarui'])
                    ->assertSessionHasNoErrors()->assertRedirect();
                $this->post($url, [])->assertSessionHasErrors($field);
            }
            $analysis = app(\App\Services\KompetensiService::class)->analisis($user);
            $this->assertSame(0, $analysis['kompetensi']['dokumen_cocok']);
        }
    }
}
