<?php

namespace Tests\Feature;

use App\Models\Hki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHkiTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_and_all_roles_only_see_published_hki(): void
    {
        $published = Hki::create(['judul_sertifikat' => 'Inovasi Kota Cerdas Publik', 'jenis_sertifikat' => 'Paten', 'status' => 'Publish']);
        $draft = Hki::create(['judul_sertifikat' => 'Karya Draft Rahasia', 'status' => 'Draft']);
        foreach ([null, 'admin', 'content_creator', 'dosen', 'ketua'] as $role) {
            if ($role !== null) {
                $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
            }
            $response = $this->get(route('hki.index'))->assertOk()
                ->assertSee($published->judul_sertifikat)->assertDontSee($draft->judul_sertifikat)
                ->assertSee(route('hki.show', $published), false);
            $this->assertMatchesRegularExpression('/class="nav-link active"[^>]*href="[^"]*\/hki"[^>]*aria-current="page"/', $response->getContent());
            $this->get(route('hki.show', $published))->assertOk()->assertSee('Kembali ke Daftar HKI');
            $this->get(route('hki.show', $draft))->assertNotFound();
        }
    }

    public function test_search_type_filter_pagination_and_malformed_inputs(): void
    {
        for ($i = 0; $i < 13; $i++) {
            Hki::create(['judul_sertifikat' => 'Sensor Lingkungan '.$i, 'jenis_sertifikat' => 'Paten', 'nomor_sertifikat' => 'ID-SENSOR-'.$i, 'pencipta' => 'Dosen Peneliti', 'status' => 'Publish']);
        }
        Hki::create(['judul_sertifikat' => 'Sensor Draft Rahasia', 'jenis_sertifikat' => 'Paten', 'pencipta' => 'Dosen Peneliti', 'nomor_sertifikat' => 'ID-SENSOR-DRAFT', 'status' => 'Draft']);
        Hki::create(['judul_sertifikat' => 'Buku Panduan Kota', 'jenis_sertifikat' => 'Hak Cipta', 'status' => 'Publish']);
        $this->get('/hki?search=Sensor&jenis=Paten')->assertOk()
            ->assertViewHas('hkis', fn ($items) => $items->total() === 13 && $items->count() === 12)
            ->assertDontSee('Sensor Draft Rahasia')->assertDontSee('Buku Panduan Kota')
            ->assertSee('search=Sensor&amp;jenis=Paten&amp;page=2', false);
        $this->get('/hki?search=Sensor&jenis=Paten&page=2')->assertOk()
            ->assertViewHas('hkis', fn ($items) => $items->count() === 1);
        foreach (['Dosen Peneliti', 'ID-SENSOR'] as $term) {
            $this->get('/hki?'.http_build_query(['search' => $term]))->assertOk()
                ->assertViewHas('hkis', fn ($items) => $items->total() === 13);
        }
        $this->get('/hki?search[]=test&jenis[]=Paten')->assertOk();
        $this->get('/hki?jenis=tidak-valid')->assertOk()->assertViewHas('jenis', '');
        $this->get('/hki?search=tidak-ditemukan')->assertOk()->assertSee('Belum ada HKI yang ditampilkan');
    }

    public function test_empty_list_long_text_and_public_read_only_access(): void
    {
        $this->get('/hki')->assertOk()->assertSee('Belum ada HKI yang ditampilkan');
        $longTitle = str_repeat('InovasiSmartCity', 20);
        $item = Hki::create(['judul_sertifikat' => $longTitle, 'nomor_sertifikat' => str_repeat('1234567890', 15), 'pencipta' => str_repeat('Peneliti Smart City ', 20), 'status' => 'Publish']);
        $this->get('/hki')->assertOk()->assertSee($longTitle);
        $this->get(route('hki.show', $item))->assertOk()->assertSee($longTitle);
        $this->get('/hki/999999')->assertNotFound();
        $this->get('/hki/create')->assertNotFound();
        $this->post('/hki', ['judul_sertifikat' => 'Tanpa Izin'])->assertStatus(405);
    }
}
