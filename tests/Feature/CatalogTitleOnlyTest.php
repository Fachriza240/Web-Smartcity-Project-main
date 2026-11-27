<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\News;
use App\Models\Program;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTitleOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengelola_dapat_membuat_mengedit_dan_menampilkan_konten_dengan_judul_saja(): void
    {
        foreach (['admin', 'content_creator'] as $role) {
            $user = User::factory()->create(['role' => $role, 'registration_status' => 'approved']);
            $this->actingAs($user);
            $prefix = $role === 'admin' ? '/admin/' : '/creator/';
            $cases = [
                ['news', News::class, 'judul', 'Berita Baru'],
                ['programs', Program::class, 'judul', 'Program Baru'],
                ['projects', Project::class, 'judul', 'Proyek Baru'],
                ['partners', Partner::class, 'nama', 'Mitra Baru'],
            ];
            if ($role === 'admin') {
                $cases[] = ['teams', Team::class, 'nama', 'Anggota Baru'];
            }
            foreach ($cases as [$uri, $model, $field, $title]) {
                $this->get($prefix . $uri . '/create')->assertOk();
                $this->post($prefix . $uri, [$field => $title])->assertSessionHasNoErrors()->assertRedirect($prefix . $uri);
                $record = $model::latest('id')->firstOrFail();
                $this->assertSame($title, $record->$field);
                $this->assertSame('Draft', $record->status);
                if ($uri === 'news') {
                    $this->assertNull($record->konten);
                    $this->assertNull($record->thumbnail_path);
                    $this->get(route('news.show', $record))->assertNotFound();
                }
                if ($uri === 'teams') {
                    $this->assertNull($record->jabatan);
                    $this->assertNull($record->foto_path);
                    $this->assertSame('Staff', $record->tipe);
                } elseif (in_array($uri, ['programs', 'projects'], true)) {
                    $this->assertNull($record->deskripsi);
                    $this->assertNull($record->thumbnail_path);
                }
                $this->put($prefix . $uri . '/' . $record->id, [$field => $title . ' Diperbarui', 'status' => 'Publish'])->assertSessionHasNoErrors()->assertRedirect();
                $this->put($prefix . $uri . '/' . $record->id, [$field => $title . ' Final', 'status' => '', 'urutan' => ''])->assertSessionHasNoErrors()->assertRedirect();
                $record->refresh();
                $this->assertSame('Publish', $record->status);
                if ($uri === 'news') {
                    $this->assertNotNull($record->published_at);
                    $this->get(route('news.show', $record))->assertOk()->assertSee($title . ' Final');
                }
                $this->assertSame($title . ' Final', $record->$field);
                $this->get($prefix . $uri)->assertOk();
                $this->get($prefix . $uri . '/' . $record->id . '/edit')->assertOk();
            }
        }
        foreach (['/', '/news-user', '/program-user', '/project-user', '/mitra-user', '/team-user', '/cari?q=Final'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_kolom_utama_tetap_wajib_dan_isian_opsional_tetap_divalidasi(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']));
        $prefix = '/admin/';
        foreach (['news' => 'judul', 'programs' => 'judul', 'projects' => 'judul', 'partners' => 'nama', 'teams' => 'nama'] as $uri => $field) {
            $this->post($prefix . $uri, [])->assertSessionHasErrors($field);
            $this->post($prefix . $uri, [$field => 'Data Valid', 'status' => 'Tidak valid'])->assertSessionHasErrors('status');
        }
        $this->post('/admin/news', ['judul' => 'Berita Valid', 'konten' => 'singkat'])->assertSessionHasErrors('konten');
        $this->post('/admin/programs', ['judul' => 'Program Valid', 'deskripsi' => 'singkat'])->assertSessionHasErrors('deskripsi');
        $this->post('/admin/teams', ['nama' => 'Anggota Valid', 'email' => 'bukan-email'])->assertSessionHasErrors('email');
        $creator = User::factory()->create(['role' => 'content_creator', 'registration_status' => 'approved']);
        $this->actingAs($creator)->post('/creator/teams', ['nama' => 'Anggota Valid'])->assertForbidden();
    }
}
