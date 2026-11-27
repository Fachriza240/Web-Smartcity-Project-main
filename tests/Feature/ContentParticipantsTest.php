<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\Publication;
use App\Models\User;
use App\Notifications\ContentAddedNotification;
use App\Services\KompetensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_peran_anggota_aktivitas_tidak_mengikuti_peran_dosen_utama(): void
    {
        $owner = $this->lecturer('Dosen Utama');
        $member = $this->lecturer('Dosen Anggota');
        $service = app(KompetensiService::class);

        foreach (['penelitian' => ['C1', 'nasional', null], 'abdimas' => ['C2', 'nasional', null], 'produk' => ['C3', null, 'aplikasi']] as $jenis => [$kode, $skala, $sub]) {
            $activity = AktivitasDosen::create([
                'judul' => 'Kegiatan bersama ' . $jenis, 'jenis' => $jenis,
                'user_id' => $owner->id, 'smartcity_contributors' => [$owner->id, $member->id],
                'peran' => 'ketua', 'skala' => $skala, 'sub_jenis' => $sub,
                'tahun' => now()->year, 'status' => 'Publish',
            ]);
            $base = (float) config('dss.rubrik.' . $jenis . '.' . ($skala ?? $sub));
            $this->assertSame('ketua', $service->kumpulkanData($owner)['aktivitas'][0]['peran']);
            $this->assertSame('anggota', $service->kumpulkanData($member)['aktivitas'][0]['peran']);
            $this->assertSame($base, $service->analisis($owner)['poin'][$kode]);
            $this->assertSame(round($base * 0.6, 4), $service->analisis($member)['poin'][$kode]);

            $activity->update(['peran' => 'anggota']);
            $this->assertSame(round($base * 0.6, 4), $service->analisis($owner)['poin'][$kode]);
            $activity->update(['peran' => null]);
            $this->assertSame(0.0, $service->analisis($owner)['poin'][$kode]);
            $this->assertSame(round($base * 0.6, 4), $service->analisis($member)['poin'][$kode]);

            $activity->update(['user_id' => null, 'smartcity_contributors' => [$member->id], 'peran' => 'ketua']);
            $this->assertSame(round($base * 0.6, 4), $service->analisis($member)['poin'][$kode]);
            $activity->delete();
        }
    }

    private function lecturer(string $name): User
    {
        return User::factory()->create(['fullname' => $name, 'role' => 'dosen', 'registration_status' => 'approved']);
    }

    public function test_admin_dan_dosen_dapat_menambah_anggota_notifikasi_dss_dan_mencabut_anggota(): void
    {
        foreach (['admin', 'dosen'] as $role) {
            $actor = $role === 'admin' ? User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']) : $this->lecturer('Dosen Penginput');
            $owner = $role === 'admin' ? $this->lecturer('Dosen Pengusul') : $actor;
            $member = $this->lecturer('Dosen Anggota');
            foreach ([['publikasi', Publication::class], ['aktivitas', AktivitasDosen::class]] as [$kind, $model]) {
                $url = $role === 'admin' ? ($kind === 'publikasi' ? '/admin/publications' : '/admin/aktivitas-dosen') : '/dosen/' . $kind;
                $payload = [
                    'judul' => ucfirst($kind) . ' bersama ' . $role,
                    'participants_present' => '1', 'smartcity_contributors' => [$member->id],
                    'external_contributors' => 'Dosen Luar, Mahasiswa Satu',
                    'user_id' => $owner->id, 'submission_type' => 'member', 'status' => 'Publish',
                    'kategori' => 'Jurnal', 'tahun' => now()->year,
                    'jenis' => 'penelitian', 'skala' => 'nasional', 'peran' => 'ketua',
                    'smart_city_pillars' => ['smart_people'], 'sdgs' => [4],
                ];
                $this->actingAs($actor)->get($url . '/create')->assertOk()->assertSee('external_contributors')->assertSee('smartcity_contributors[]', false);
                $this->post($url, $payload)->assertSessionHasNoErrors()->assertRedirect();
                $record = $model::latest('id')->firstOrFail();
                $notification = $member->notifications()->where('type', ContentAddedNotification::class)->where('data->jenis', $kind)->where('data->content_id', $record->id)->firstOrFail();
                $this->assertSame($payload['judul'], $notification->data['judul']);
                $notification->markAsRead();
                $this->assertTrue($kind === 'publikasi' ? Publication::forDosen($member)->whereKey($record->id)->exists() : AktivitasDosen::milik($member)->whereKey($record->id)->exists());
                $collected = app(KompetensiService::class)->kumpulkanData($member);
                $this->assertTrue(collect($collected[$kind])->contains('judul', $payload['judul']));
                $target = $kind === 'publikasi' ? route('publications.show', $record) : route('dosen.aktivitas.show', $record);
                $this->actingAs($member)->get('/dosen/' . $kind)->assertOk()->assertSee($payload['judul']);
                $this->get($target)->assertOk()->assertSee('Dosen Anggota')->assertSee('Mahasiswa Satu');
                $this->get(route('dosen.notifications.index'))->assertOk()->assertSee($kind === 'publikasi' ? 'penulis publikasi' : 'anggota aktivitas');
                $this->get(route('dosen.notifications.read', $notification->id))->assertRedirect($target);
                $memberUrl = '/dosen/' . $kind . '/' . $record->id;
                $this->put($memberUrl, $payload)->assertForbidden();
                $this->delete($memberUrl)->assertForbidden();
                $payload['judul'] .= ' Diperbarui';
                $this->actingAs($actor)->put($url . '/' . $record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
                $this->assertNotNull($notification->fresh()->read_at);
                $this->assertSame($payload['judul'], $notification->fresh()->data['judul']);
                $this->assertSame(1, $member->notifications()->where('data->jenis', $kind)->where('data->content_id', $record->id)->count());
                unset($payload['smartcity_contributors']);
                $this->put($url . '/' . $record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
                $this->assertFalse($kind === 'publikasi' ? Publication::forDosen($member)->whereKey($record->id)->exists() : AktivitasDosen::milik($member)->whereKey($record->id)->exists());
                $this->assertSame(0, $member->notifications()->where('data->jenis', $kind)->where('data->content_id', $record->id)->count());
                $this->delete($url . '/' . $record->id)->assertRedirect();
                $this->assertModelMissing($record);
            }
        }
    }

    public function test_penambahan_anggota_baru_tidak_mengirim_notifikasi_ganda_dan_dihapus_bersama_konten(): void
    {
        $actor = $this->lecturer('Dosen Penginput');
        $a = $this->lecturer('Dosen Pertama');
        $b = $this->lecturer('Dosen Kedua');
        foreach (['publikasi' => Publication::class, 'aktivitas' => AktivitasDosen::class] as $kind => $model) {
            $data = ['judul' => ucfirst($kind) . ' penelitian bersama', 'participants_present' => '1', 'smartcity_contributors' => [$a->id]];
            $this->actingAs($actor)->post('/dosen/' . $kind, $data)->assertSessionHasNoErrors()->assertRedirect();
            $record = $model::latest('id')->firstOrFail();
            $data['smartcity_contributors'][] = $b->id;
            $url = '/dosen/' . $kind . '/' . $record->id;
            $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect();
            $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame(1, $a->notifications()->where('data->jenis', $kind)->where('data->content_id', $record->id)->count());
            $this->assertSame(1, $b->notifications()->where('data->jenis', $kind)->where('data->content_id', $record->id)->count());
            $this->assertSame(0, $actor->notifications()->count());
            $this->delete($url)->assertRedirect();
            $this->assertSame(0, $a->notifications()->where('data->jenis', $kind)->where('data->content_id', $record->id)->count());
        }
    }

    public function test_anggota_harus_dosen_disetujui_dan_nama_eksternal_tidak_membuat_akun(): void
    {
        $actor = $this->lecturer('Dosen Penginput');
        $pending = User::factory()->create(['role' => 'dosen', 'registration_status' => 'pending']);
        $creator = User::factory()->create(['role' => 'content_creator', 'registration_status' => 'approved']);
        $before = User::count();
        foreach (['publikasi', 'aktivitas'] as $kind) {
            foreach ([$pending, $creator] as $invalid) {
                $this->actingAs($actor)->post('/dosen/' . $kind, ['judul' => 'Karya kolaborasi dosen', 'smartcity_contributors' => [$invalid->id]])->assertSessionHasErrors('smartcity_contributors.0');
            }
            $this->post('/dosen/' . $kind, ['judul' => 'Karya dengan mahasiswa', 'external_contributors' => 'Mahasiswa Eksternal'])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertSame($before, User::count());
    }
}
