<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\DssHasil;
use App\Models\Hki;
use App\Models\News;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Models\StatistikProyek;
use App\Models\Team;
use App\Models\User;
use App\Services\DssHitungService;
use App\Support\KetuaData;
use Database\Seeders\DssKriteriaSeeder;
use Database\Seeders\KetuaSmartCitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KetuaReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    private function ketua(): User
    {
        $this->seed(KetuaSmartCitySeeder::class);
        return User::where('email', 'coesmartcityoffice@gmail.com')->firstOrFail();
    }

    public function test_akun_ketua_memakai_password_staf_dan_login_tanpa_konfirmasi_email(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role'=>'admin', 'email'=>'smartcity1945@gmail.com', 'password'=>'AdminBaru123!!', 'registration_status'=>'approved']);
        $ketua = $this->ketua();
        $this->assertTrue(Hash::check('Aa123456!!', $ketua->password));
        $this->assertNotSame($admin->password, $ketua->password);
        $this->seed(KetuaSmartCitySeeder::class);
        $this->assertSame(1, User::where('role', 'ketua')->count());
        $this->post('/login', ['email'=>$ketua->email, 'password'=>'Aa123456!!', 'remember'=>'1'])->assertRedirect('/ketua/dashboard');
        $this->assertAuthenticatedAs($ketua);
        $this->get('/ketua/dashboard')->assertOk()->assertSee('Dashboard Ketua Smart City')->assertSee('Ganti mode gelap atau terang');
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_ketua_melihat_semua_input_grafik_dan_dss_tanpa_mengubah_data(): void
    {
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        Program::create(['judul'=>'Program belum lengkap', 'status'=>'Draft']);
        Project::create(['judul'=>'Proyek belum lengkap', 'status'=>'Draft']);
        Publication::create(['judul'=>'Publikasi riset', 'user_id'=>$dosen->id, 'submission_type'=>'member', 'kategori'=>'Jurnal', 'sdgs'=>[4], 'smart_city_pillars'=>['smart_people'], 'external_contributors'=>'Mahasiswa Eksternal']);
        Hki::create(['judul_sertifikat'=>'HKI riset', 'submission_type'=>'member', 'user_id'=>$dosen->id, 'jenis_sertifikat'=>'Hak Cipta']);
        AktivitasDosen::create(['judul'=>'Riset kota', 'user_id'=>$dosen->id, 'jenis'=>'penelitian', 'skala'=>'nasional', 'peran'=>'ketua', 'status'=>'Publish']);
        Team::create(['nama'=>'Staf Baru', 'status'=>'Draft']);
        Partner::create(['nama'=>'Mitra Baru', 'status'=>'Draft']);
        News::create(['judul'=>'Berita Baru', 'status'=>'Draft']);
        StatistikProyek::create(['nama'=>'Proyek Nasional', 'tipe'=>'nasional']);
        $this->seed(DssKriteriaSeeder::class);
        \App\Models\DssAhp::create([
            'matriks'=>['kriteria'=>['C1', 'C2', 'C3', 'C4', 'C5'], 'nilai'=>array_fill(0, 5, array_fill(0, 5, 1))],
            'bobot'=>array_fill_keys(['C1', 'C2', 'C3', 'C4', 'C5'], 0.2),
            'lambda_max'=>5, 'ci'=>0, 'cr'=>0, 'konsisten'=>true, 'aktif'=>true,
            'dibuat_oleh'=>$dosen->id, 'catatan'=>'Matriks konsisten untuk pengujian',
        ]);
        app(DssHitungService::class)->hitungSemua();
        $before = DssHasil::first()->getAttributes();
        $ketua = $this->ketua();
        $this->actingAs($ketua)->get('/ketua/dashboard')->assertOk()->assertSee('ketuaSdg')->assertSee('ketuaPilar')->assertDontSee('Tambah Cepat')->assertDontSee('Kelola</a>', false);
        foreach (KetuaData::definitions() as $entity => $info) {
            $record = KetuaData::query($entity)->firstOrFail();
            $this->get(route('ketua.data', $entity))->assertOk()->assertDontSee('/edit')->assertDontSee('/create');
            $this->get(route('ketua.detail', [$entity, $record->id]))->assertOk()->assertDontSee('name="password"', false);
        }
        $this->get('/ketua/data/program?q=tidak-ditemukan')->assertOk()->assertSee('Belum ada data yang sesuai');
        $this->get('/ketua/data/publikasi/' . Publication::first()->id)->assertOk()->assertSee('Mahasiswa Eksternal');
        $this->get('/ketua/dss')->assertOk()->assertSee('Peringkat Dosen')->assertSee('SDG terkait')->assertSee('Matriks perbandingan aktif')->assertSee('1,0000')->assertDontSee('Hitung Ulang')->assertDontSee('Simpan');
        $this->get('/ketua/dss/' . $dosen->id)->assertOk()->assertSee($dosen->fullname);
        $this->get('/ketua/akun')->assertOk()->assertSee($ketua->email)->assertSee('name="password"', false)->assertDontSee('name="email"', false);
        $this->get('/ketua/data/users')->assertNotFound();
        $this->get('/ketua/data/dosen/' . $ketua->id)->assertNotFound();
        $this->assertSame($before, DssHasil::first()->getAttributes());
        $this->assertSame(1, app(DssHitungService::class)->dosenYangDinilai()->count());
    }

    public function test_ketua_ditolak_dari_seluruh_jalur_crud_dan_panel_peran_lain(): void
    {
        $ketua = $this->ketua();
        $this->actingAs($ketua);
        foreach (['/beranda-admin', '/beranda-creator', '/admin/akun', '/admin/programs', '/creator/news', '/admin/publications/create', '/admin/hki/1/edit', '/admin/dss/bobot', '/admin/dss/hasil', '/profil-dosen', '/dosen/aktivitas/create'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['programs', 'projects', 'news', 'publications', 'hki', 'aktivitas-dosen', 'teams', 'partners', 'statistik-proyek'] as $resource) {
            $this->post('/admin/' . $resource, [])->assertForbidden();
            $this->put('/admin/' . $resource . '/1', [])->assertForbidden();
            $this->delete('/admin/' . $resource . '/1')->assertForbidden();
        }
        foreach (['/admin/dss/hasil/hitung', '/admin/dss/bobot/hitung', '/admin/dss/bobot/simpan', '/admin/dss/bobot/reset', '/admin/validasi-registrasi/1/approve', '/admin/validasi-registrasi/1/reject', '/dosen/publikasi', '/dosen/hki', '/dosen/aktivitas'] as $url) {
            $this->post($url, [])->assertForbidden();
        }
        $this->put('/profil-dosen', [])->assertForbidden();
        $this->put('/admin/akun/password', [])->assertForbidden();
        $this->get('/')->assertOk();
        $this->assertSame(0, Publication::count());
        $this->assertSame(0, Program::count());
    }

    public function test_ketua_dapat_mengganti_password_sendiri(): void
    {
        $ketua = $this->ketua();
        $ketua->forceFill(['password'=>'Lama12345!'])->save();
        $this->actingAs($ketua)->from('/ketua/akun');
        $this->put('/ketua/akun/password', ['current_password'=>'Salah12345!', 'password'=>'Baru12345!', 'password_confirmation'=>'Baru12345!'])->assertRedirect('/ketua/akun')->assertSessionHasErrorsIn('akunPassword', 'current_password');
        $this->put('/ketua/akun/password', ['current_password'=>'Lama12345!', 'password'=>'Baru12345!', 'password_confirmation'=>'Beda12345!'])->assertSessionHasErrorsIn('akunPassword', 'password');
        $this->put('/ketua/akun/password', ['current_password'=>'Lama12345!', 'password'=>'Lama12345!', 'password_confirmation'=>'Lama12345!'])->assertSessionHasErrorsIn('akunPassword', 'password');
        $this->assertTrue(Hash::check('Lama12345!', $ketua->fresh()->password));
        $this->put('/ketua/akun/password', ['current_password'=>'Lama12345!', 'password'=>'Baru12345!', 'password_confirmation'=>'Baru12345!', 'role'=>'admin', 'email'=>'lain@example.com'])->assertRedirect('/ketua/akun')->assertSessionHas('success');
        $segar = $ketua->fresh();
        $this->assertTrue(Hash::check('Baru12345!', $segar->password));
        $this->assertSame('ketua', $segar->role);
        $this->assertSame($ketua->email, $segar->email);
    }

    public function test_jalur_ganti_password_ketua_ditolak_untuk_peran_lain(): void
    {
        $isi = ['current_password'=>'Lama12345!', 'password'=>'Baru12345!', 'password_confirmation'=>'Baru12345!'];
        $this->put('/ketua/akun/password', $isi)->assertRedirect(route('login'));
        foreach (['admin', 'dosen', 'content_creator'] as $role) {
            $user = User::factory()->create(['role'=>$role, 'password'=>'Lama12345!', 'registration_status'=>'approved']);
            $this->actingAs($user)->put('/ketua/akun/password', $isi)->assertForbidden();
            $this->assertTrue(Hash::check('Lama12345!', $user->fresh()->password));
        }
    }

    public function test_peran_lain_tidak_dapat_membuka_panel_ketua_dan_tidak_bisa_mendaftar_sebagai_ketua(): void
    {
        $this->get('/ketua/dashboard')->assertRedirect(route('login'));
        foreach (['admin', 'dosen', 'content_creator'] as $role) {
            $user = User::factory()->create(['role'=>$role, 'registration_status'=>'approved']);
            $this->actingAs($user)->get('/ketua/dashboard')->assertForbidden();
        }
        $pending = User::factory()->create(['role'=>'ketua', 'registration_status'=>'pending']);
        $this->actingAs($pending)->get('/ketua/dashboard')->assertForbidden();
        auth()->logout();
        $this->post('/registrasi', ['fullname'=>'Ketua Palsu', 'email'=>'palsu@example.com', 'password'=>'Password123!!', 'password_confirmation'=>'Password123!!', 'role'=>'ketua'])->assertSessionHasErrors('role');
    }
}