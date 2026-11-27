<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\DssHasil;
use App\Models\Hki;
use App\Models\Publication;
use App\Models\User;
use App\Services\ContentNotifier;
use App\Services\DssHitungService;
use App\Services\HkiNotifier;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDosenAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_hapus_anggota_menyimpan_nama_pada_semua_karya_dan_detail(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['fullname'=>'Dosen Utama', 'role'=>'dosen', 'registration_status'=>'approved']);
        $member = User::factory()->create(['fullname'=>'Dosen Riwayat', 'role'=>'dosen', 'registration_status'=>'approved']);
        $data = ['user_id'=>$owner->id, 'smartcity_contributors'=>[$member->id], 'external_contributors'=>'Mahasiswa Satu'];
        $publication = Publication::create($data + ['judul'=>'Publikasi Bersama', 'submission_type'=>'member']);
        $hki = Hki::create($data + ['judul_sertifikat'=>'HKI Bersama', 'submission_type'=>'member']);
        $activity = AktivitasDosen::create($data + ['judul'=>'Aktivitas Bersama', 'jenis'=>'penelitian', 'status'=>'Publish']);
        $publication->forceFill(['dataset_payload'=>['source'=>'tetap tersimpan']])->save();

        $this->actingAs($admin)->delete('/admin/dosen-accounts/' . $member->id)->assertRedirect();
        foreach ([$publication, $hki, $activity] as $record) {
            $record->refresh();
            $this->assertSame($owner->id, $record->user_id);
            $this->assertNotContains($member->id, $record->smartcity_contributors);
            $this->assertSame('Dosen Riwayat', $record->dataset_payload['previous_contributors'][$member->id]['fullname']);
            $this->assertSame('Mahasiswa Satu', $record->external_contributors);
            $this->assertSame(['Dosen Utama', 'Dosen Riwayat'], $record->participantNames()->all());
            $this->assertSame([$owner->id], $record->participantDosen()->pluck('id')->all());
            $html = view('components.content-member-names', ['record'=>$record, 'dosens'=>User::where('role', 'dosen')->get()])->render();
            $this->assertStringContainsString('Dosen Riwayat', $html);
        }
        $this->assertSame('tetap tersimpan', $publication->dataset_payload['source']);
        foreach ([['components.content-contributors', 'record', $publication], ['components.hki-detail', 'hki', $hki], ['components.activity-detail', 'aktivitas', $activity]] as [$view, $key, $record]) {
            $this->assertStringContainsString('Dosen Riwayat', view($view, [$key=>$record])->render());
        }

        $this->delete('/admin/dosen-accounts/' . $owner->id)->assertRedirect();
        foreach ([$publication, $hki, $activity] as $record) {
            $record->refresh();
            $this->assertCount(2, $record->dataset_payload['previous_contributors']);
            $this->assertEqualsCanonicalizing(['Dosen Utama', 'Dosen Riwayat'], $record->participantNames()->all());
            $this->assertCount(0, $record->participantDosen()->get());
        }
    }

    private function admin(): User
    {
        return User::factory()->create(['role'=>'admin', 'registration_status'=>'approved']);
    }

    public function test_admin_crud_profil_dan_akun_tanpa_mengubah_password_kosong(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/dosen-accounts/create')->assertOk()->assertSee('Tambah Akun Dosen');
        $this->post('/admin/dosen-accounts', ['fullname'=>'Dosen Tanpa Email'])->assertSessionHasNoErrors()->assertRedirect();
        $dosen = User::where('fullname', 'Dosen Tanpa Email')->firstOrFail();
        $this->assertNull($dosen->email);
        $this->assertSame('dosen', $dosen->role);
        $this->assertSame('approved', $dosen->registration_status);
        $url = '/admin/dosen-accounts/' . $dosen->id;
        $this->put($url, ['fullname'=>'Dosen Tanpa Email', 'email'=>'baru@example.com'])->assertSessionHasErrors('password');
        $this->put($url, ['fullname'=>'Dosen Baru', 'email'=>'baru@example.com', 'password'=>'Awal123456!!', 'password_confirmation'=>'Awal123456!!', 'jfa'=>'Lektor', 'role'=>'admin'])->assertSessionHasNoErrors()->assertRedirect();
        $dosen->refresh();
        $this->assertTrue(Hash::check('Awal123456!!', $dosen->password));
        $this->assertSame('dosen', $dosen->role);
        $this->assertSame('Lektor', $dosen->jfa);
        $hash = $dosen->password;
        $this->put($url, ['fullname'=>'Dosen Diperbarui', 'password'=>'', 'password_confirmation'=>''])->assertSessionHasNoErrors()->assertRedirect();
        $dosen->refresh();
        $this->assertSame($hash, $dosen->password);
        $this->assertSame('baru@example.com', $dosen->email);
        $this->get('/admin/dosen-accounts')->assertOk()->assertSee('Dosen Diperbarui');
        $this->get($url)->assertOk()->assertSee('Lektor')->assertDontSee($hash);
        $this->get($url . '/edit')->assertOk()->assertSee('baru@example.com');
        $this->actingAs(User::factory()->create(['role'=>'ketua', 'registration_status'=>'approved']))->get(route('ketua.data', 'dosen'))->assertOk()->assertSee('baru@example.com')->assertDontSee('/edit');
    }

    public function test_validasi_email_nip_password_dan_pembatasan_role(): void
    {
        $admin = $this->admin();
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved', 'email'=>'Existing@Example.com', 'nip'=>'12345678']);
        $this->actingAs($admin)->post('/admin/dosen-accounts', ['fullname'=>'Dosen Baru', 'email'=>'existing@example.com', 'password'=>'Password123!!', 'password_confirmation'=>'Password123!!'])->assertSessionHasErrors('email');
        $this->post('/admin/dosen-accounts', ['fullname'=>'Dosen Baru', 'nip'=>'12345678'])->assertSessionHasErrors('nip');
        $this->post('/admin/dosen-accounts', ['fullname'=>'Dosen Baru', 'email'=>'login@example.com'])->assertSessionHasErrors('password');
        $this->post('/admin/dosen-accounts', ['fullname'=>'Dosen Baru', 'email'=>'login@example.com', 'password'=>'Password123!!', 'password_confirmation'=>'berbeda'])->assertSessionHasErrors('password');
        $this->delete('/admin/dosen-accounts/' . $admin->id)->assertNotFound();
        $this->assertModelExists($admin);
        foreach (['dosen', 'content_creator', 'ketua'] as $role) {
            $user = User::factory()->create(['role'=>$role, 'registration_status'=>'approved']);
            $prefix = $role === 'content_creator' ? '/creator' : '/admin';
            $this->actingAs($user)->get($prefix . '/dosen-accounts')->assertForbidden();
            $this->post($prefix . '/dosen-accounts', ['fullname'=>'Akun Palsu'])->assertForbidden();
            $this->put($prefix . '/dosen-accounts/' . $dosen->id, ['fullname'=>'Nama Palsu'])->assertForbidden();
            $this->delete($prefix . '/dosen-accounts/' . $dosen->id)->assertForbidden();
        }
        $this->assertModelExists($dosen);
    }

    public function test_perubahan_email_dan_password_membatalkan_token_lama(): void
    {
        $admin = $this->admin();
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved', 'email'=>'lama@example.com', 'password'=>'Lama123456!!']);
        $dosen->forceFill(['remember_token'=>'token-lama', 'skip_login_confirmation'=>true])->save();
        DB::table('password_reset_tokens')->insert(['email'=>'lama@example.com', 'token'=>'token-reset-lama', 'created_at'=>now()]);
        $hash = $dosen->password;
        $this->actingAs($admin)->put('/admin/dosen-accounts/' . $dosen->id, ['fullname'=>$dosen->fullname, 'email'=>'baru@example.com'])->assertSessionHasNoErrors()->assertRedirect();
        $dosen->refresh();
        $this->assertSame($hash, $dosen->password);
        $this->assertNotSame('token-lama', $dosen->remember_token);
        $this->assertTrue($dosen->skip_login_confirmation);
        $this->assertDatabaseMissing('password_reset_tokens', ['email'=>'lama@example.com']);
        $this->put('/admin/dosen-accounts/' . $dosen->id, ['fullname'=>$dosen->fullname, 'password'=>'Baru123456!!', 'password_confirmation'=>'Baru123456!!'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(Hash::check('Baru123456!!', $dosen->fresh()->password));
    }

    public function test_hapus_akun_tetap_menyimpan_karya_dan_anggota_lain(): void
    {
        $admin = $this->admin();
        $dosen = User::factory()->create(['fullname'=>'Dosen Lama', 'role'=>'dosen', 'registration_status'=>'approved']);
        $other = User::factory()->create(['fullname'=>'Dosen Lain', 'role'=>'dosen', 'registration_status'=>'approved']);
        $publication = Publication::create(['judul'=>'Publikasi Bersama', 'submission_type'=>'member', 'user_id'=>$dosen->id, 'kategori'=>'Jurnal', 'smartcity_contributors'=>[$dosen->id, $other->id], 'pdf_path'=>'dataset/files/contoh.pdf']);
        $hki = Hki::create(['judul_sertifikat'=>'HKI Bersama', 'submission_type'=>'member', 'user_id'=>$dosen->id, 'jenis_sertifikat'=>'Hak Cipta', 'smartcity_contributors'=>[$dosen->id, $other->id]]);
        $activity = AktivitasDosen::create(['judul'=>'Aktivitas Bersama', 'user_id'=>$dosen->id, 'jenis'=>'penelitian', 'peran'=>'ketua', 'skala'=>'nasional', 'status'=>'Publish', 'smartcity_contributors'=>[$dosen->id, $other->id]]);
        foreach ([$publication, $activity] as $record) { app(ContentNotifier::class)->sync($record, $admin); }
        app(HkiNotifier::class)->sync($hki, $admin);
        $this->seed(DssKriteriaSeeder::class);
        app(DssHitungService::class)->hitungSemua();
        $this->actingAs($admin)->delete('/admin/dosen-accounts/' . $dosen->id)->assertRedirect();
        $this->assertModelMissing($dosen);
        foreach ([$publication, $hki, $activity] as $record) {
            $record->refresh();
            $this->assertModelExists($record);
            $this->assertNull($record->user_id);
            $this->assertSame([$other->id], $record->smartcity_contributors);
            $this->assertSame('Dosen Lama', $record->dataset_payload['previous_owner']['fullname']);
        }
        $this->assertSame('Dosen Lama', $publication->fresh()->recommender_name);
        $this->assertSame('Dosen Lama', $activity->fresh()->owner_name);
        $this->assertTrue(Publication::forDosen($other)->whereKey($publication->id)->exists());
        $this->assertTrue(AktivitasDosen::milik($other)->whereKey($activity->id)->exists());
        $this->assertSame(3, $other->notifications()->count());
        $this->assertFalse(DssHasil::where('user_id', $dosen->id)->exists());
        $this->get('/admin/aktivitas-dosen/' . $activity->id)->assertOk()->assertSee('Dosen Lama');
    }
}
