<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StatistikProyek;
use App\Models\User;
use App\Support\DatasetFile;
use Database\Seeders\InternationalWasteBankProjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InternationalWasteBankProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_adds_one_project_and_statistic_without_overwriting_manual_changes(): void
    {
        $this->seed(InternationalWasteBankProjectSeeder::class);
        $project = Project::firstOrFail();
        $this->assertSame('Publish', $project->status);
        $this->assertSame(InternationalWasteBankProjectSeeder::IMAGE, $project->thumbnail_path);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('projects', 'video_url'));
        $this->assertSame('internasional', StatistikProyek::firstOrFail()->tipe);
        $project->update(['deskripsi' => 'Deskripsi yang telah dilengkapi pengelola.']);
        $this->seed(InternationalWasteBankProjectSeeder::class);
        $this->assertSame(1, Project::count());
        $this->assertSame(1, StatistikProyek::count());
        $this->assertSame('Deskripsi yang telah dilengkapi pengelola.', $project->fresh()->deskripsi);
        $this->assertSame(0, User::count());
    }

    public function test_public_and_dosen_pages_show_image_description_and_youtube_channel(): void
    {
        $this->seed(InternationalWasteBankProjectSeeder::class);
        Project::create(['judul' => 'Proyek Draft Tersembunyi', 'status' => 'Draft']);
        foreach ([null, 'admin', 'content_creator', 'dosen', 'ketua'] as $role) {
            if ($role !== null) {
                $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
            }
            $this->get('/project-user')->assertOk()
                ->assertSee(InternationalWasteBankProjectSeeder::TITLE)
                ->assertSee(InternationalWasteBankProjectSeeder::IMAGE, false)
                ->assertSee('Deskripsi lengkap')->assertSee('Coimbatore Institute of Technology')
                ->assertSee('https://www.youtube.com/@SmartCity-d5m8h', false)
                ->assertDontSee('Proyek Draft Tersembunyi')->assertDontSee('Tonton dokumentasi video');
        }
        $this->actingAs(User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']))
            ->get('/project-dosen')->assertOk()->assertSee(InternationalWasteBankProjectSeeder::IMAGE, false)->assertDontSee('Tonton dokumentasi video');
        $this->get('/')->assertOk()->assertSee(InternationalWasteBankProjectSeeder::TITLE);
        $this->get('/kontak')->assertOk()->assertSee('https://www.youtube.com/@SmartCity-d5m8h', false);
    }

    public function test_documentation_image_uses_current_domain_on_local_and_hosting(): void
    {
        $path = InternationalWasteBankProjectSeeder::IMAGE;
        $this->assertFileExists(public_path($path));
        $this->assertSame(asset($path), DatasetFile::imageUrl($path));
        URL::forceRootUrl('https://smartcity.example.com');
        URL::forceScheme('https');
        $this->assertSame('https://smartcity.example.com/'.$path, DatasetFile::url($path));
        $this->assertSame('https://smartcity.example.com/'.$path, DatasetFile::imageUrl($path));
    }

    public function test_long_descriptions_are_rendered_in_dialogs_outside_the_card_grid(): void
    {
        $longText = str_repeat('Deskripsi penelitian dan pengembangan sistem kota cerdas. ', 50);
        $project = Project::create(['judul' => 'Proyek Dengan Deskripsi Panjang', 'deskripsi' => $longText, 'status' => 'Publish']);
        Project::create(['judul' => 'Proyek Ringkas', 'deskripsi' => 'Deskripsi pendek.', 'status' => 'Publish']);
        $html = $this->get('/project-user')->assertOk()->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $dialog = $dom->getElementById('project-description-'.$project->id);
        $this->assertNotNull($dialog);
        $this->assertStringContainsString(trim($longText), $dialog->textContent);
        $this->assertSame(0, $xpath->query('ancestor::*[contains(concat(" ", normalize-space(@class), " "), " proj-list__grid ")]', $dialog)->length);
        $this->assertSame(0, $xpath->query('ancestor::*[contains(concat(" ", normalize-space(@class), " "), " proj-card ")]', $dialog)->length);
        $buttons = $xpath->query('//button[@data-bs-target="#project-description-'.$project->id.'"]');
        $this->assertSame(1, $buttons->length);
        $this->assertSame(1, $xpath->query('.//div[contains(@class, "modal-dialog-scrollable")]', $dialog)->length);
        $this->assertSame(1, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " proj-card ")]//h3[normalize-space()="Proyek Ringkas"]')->length);
    }

    public function test_admin_can_edit_long_project_title_without_a_video_field(): void
    {
        $this->seed(InternationalWasteBankProjectSeeder::class);
        $project = Project::firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']));
        $this->get('/admin/projects/'.$project->id.'/edit')->assertOk()->assertDontSee('name="video_url"', false);
        $this->put('/admin/projects/'.$project->id, [
            'judul' => $project->judul,
            'status' => 'Publish',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(InternationalWasteBankProjectSeeder::TITLE, $project->fresh()->judul);
        $this->assertSame(InternationalWasteBankProjectSeeder::IMAGE, $project->fresh()->thumbnail_path);
    }
}
