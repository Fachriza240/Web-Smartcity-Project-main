<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchFeatureAuditTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return array_map(fn ($role) => [$role], ['guest', 'admin', 'content_creator', 'dosen', 'ketua']);
    }

    #[DataProvider('roles')]
    public function test_search_results_link_to_published_content_for_every_role(string $role): void
    {
        if ($role !== 'guest') {
            $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
        }
        $program = Program::create(['judul' => 'Audit Program Terbit', 'status' => 'Publish']);
        Program::create(['judul' => 'Audit Program Rahasia', 'status' => 'Draft']);
        $publication = Publication::create(['judul' => 'Karya Peneliti', 'penulis' => 'Audit Penulis', 'status' => 'Publish']);
        $this->get('/cari?q=Audit')->assertOk()
            ->assertSee($program->judul)
            ->assertDontSee('Audit Program Rahasia')
            ->assertSee(route('publications.show', $publication), false)
            ->assertSee('/program-user#program-'.$program->id, false);
        $this->get('/program-user')->assertOk()->assertSee('id="program-'.$program->id.'"', false);
        $this->get(route('publications.show', $publication))->assertOk();
        $this->get('/cari?q=TidakAdaHasilAudit')->assertOk()->assertDontSee($program->judul);
    }

    public function test_search_handles_empty_short_and_non_string_keywords(): void
    {
        foreach (['/cari', '/cari?q=a', '/cari?q[]=Audit'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
