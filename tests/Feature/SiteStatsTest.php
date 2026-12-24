<?php

namespace Tests\Feature;

use App\Models\StatistikProyek;
use App\Services\SiteStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_counter_includes_projects_and_featured_products(): void
    {
        StatistikProyek::create(['tipe' => 'nasional', 'nama' => 'Proyek Nasional Uji']);
        StatistikProyek::create(['tipe' => 'produk', 'nama' => 'Produk Inti Uji']);
        StatistikProyek::create(['tipe' => 'produk', 'nama' => 'Produk Waspada Uji']);

        $this->assertSame(3, SiteStats::proyek());
        $this->assertSame(3, SiteStats::ringkasan()['proyek']);
        $this->assertSame(3, SiteStats::daftarProyek()->flatten(1)->count());
        $this->get('/')->assertOk()
            ->assertSee('Jumlah Proyek &amp; Produk', false)
            ->assertSee('data-target="3"', false)
            ->assertSee('Proyek Nasional Uji')
            ->assertSee('Produk Inti Uji')
            ->assertSee('Produk Waspada Uji');

        $international = StatistikProyek::create(['tipe' => 'internasional', 'nama' => 'Proyek Internasional Uji']);
        $this->assertSame(4, SiteStats::proyek());
        $international->delete();
        $this->assertSame(3, SiteStats::proyek());
    }

    public function test_empty_statistics_show_zero(): void
    {
        $this->assertSame(0, SiteStats::proyek());
        $this->get('/')->assertOk()->assertSee('Jumlah Proyek &amp; Produk', false);
    }
}
